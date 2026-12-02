<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DispatchTest extends TestCase
{
    use RefreshDatabase;

    private function enter()
    {
        $token = $this->postJson('/api/preview')->assertOk()->json('token');
        $this->withToken($token);
    }

    private function quote(string $category, array $details = [])
    {
        $this->withHeader('X-Gara-Role', 'Customer');

        return $this->postJson('/api/quote', $details + ['category' => $category, 'pickup' => 'Ikoyi', 'destination' => 'Oniru', 'passengers' => 1, 'bags' => 0, 'shared' => false, 'handling' => 'Handy']);
    }

    private function requestJob(string $category, array $details = []): string
    {
        $path = '/api/jobs/'.$this->quote($category, $details)->assertOk()->json('id');
        $this->postJson($path, ['action' => 'Requested'])->assertOk();

        return $path;
    }

    public function test_package_prices_capacity_and_flexi_workload(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $this->enter();
        $fares = [];
        foreach (['Flexi', 'Economy Delivery', 'Swift'] as $category) {
            $fares[] = $this->quote($category)->assertOk()->json('quote.fare');
        }
        $this->assertTrue($fares[0] < $fares[1] && $fares[1] < $fares[2]);
        $this->quote('Flexi', ['handling' => 'Fragile'])->assertUnprocessable();
        $this->quote('Economy Delivery', ['weight' => 90])->assertUnprocessable();
        DB::table('dispatch_policies')->update(['flexi_limit' => 1]);
        $first = $this->requestJob('Flexi');
        $this->withHeader('X-Gara-Role', 'Pilot')->postJson($first, ['action' => 'Accepted'])->assertOk();
        $second = $this->requestJob('Flexi');
        $this->withHeader('X-Gara-Role', 'Pilot')->postJson($second, ['action' => 'Accepted'])->assertConflict();
        $this->travelTo(today()->setTime(21, 0));
        $this->quote('Flexi')->assertUnprocessable();
    }

    public function test_shared_seats_private_vip_and_verified_class(): void
    {
        $this->enter();
        $this->quote('VIP', ['shared' => true])->assertUnprocessable();
        $one = $this->requestJob('Economy Ride', ['shared' => true, 'passengers' => 3]);
        $this->withHeader('X-Gara-Role', 'Mobility Partner')->postJson($one, ['action' => 'Accepted'])->assertOk();
        $two = $this->requestJob('Economy Ride', ['shared' => true, 'passengers' => 2]);
        $this->withHeader('X-Gara-Role', 'Mobility Partner')->postJson($two, ['action' => 'Accepted'])->assertConflict();
        $this->withHeader('X-Gara-Role', 'Customer')->postJson($one, ['action' => 'Cancelled'])->assertOk();
        DB::table('vehicles')->where('category', 'First Class')->update(['status' => 'Pending review']);
        $vip = $this->requestJob('First Class');
        $this->withHeader('X-Gara-Role', 'Mobility Partner')->postJson($vip, ['action' => 'Accepted'])->assertConflict();
    }

    public function test_waiting_requires_notification_acknowledgement_and_settles_once(): void
    {
        $this->enter();
        DB::table('tariffs')->update(['waiting' => 100, 'grace' => 5, 'commission' => 20]);
        $path = $this->requestJob('Economy Ride');
        $this->withHeader('X-Gara-Role', 'Mobility Partner');
        foreach (['Accepted', 'Arrived'] as $action) {
            $this->postJson($path, compact('action'))->assertOk();
        }
        $this->assertNull(DB::table('gara_jobs')->value('wait_start'));
        $this->withHeader('X-Gara-Role', 'Customer')->postJson($path, ['action' => 'Acknowledge arrival'])->assertOk();
        $this->postJson($path, ['action' => 'Acknowledge arrival'])->assertConflict();
        DB::table('gara_jobs')->update(['wait_start' => now()->subMinutes(8)]);
        $this->withHeader('X-Gara-Role', 'Mobility Partner')->postJson($path, ['action' => 'In progress'])->assertOk();
        $this->assertDatabaseHas('gara_jobs', ['wait_fee' => 300, 'wait_credit' => 240]);
        $this->postJson($path, ['action' => 'In progress'])->assertConflict();
    }

    public function test_referral_reward_is_earned_on_completion_once(): void
    {
        $this->enter();
        $id = DB::table('operators')->value('id');
        $parent = DB::table('operators')->insertGetId(['workspace' => 'test', 'name' => 'Referrer', 'roles' => '["Pilot"]', 'token_hash' => hash('sha256', 'test'), 'referral_code' => 'TEST']);
        DB::table('operators')->where('id', $id)->update(['referred_by' => $parent]);
        DB::table('campaigns')->insert(['title' => 'Launch', 'target' => 1, 'reward' => 500, 'starts' => now()->subDay(), 'ends' => now()->addDay(), 'actor' => 'Test admin', 'created_at' => now()]);
        $path = $this->requestJob('Swift');
        $this->assertDatabaseCount('reward_ledger', 0);
        $this->withHeader('X-Gara-Role', 'Pilot');
        foreach (['Accepted', 'Arrived', 'In progress', 'Completed'] as $action) {
            $this->postJson($path, ['action' => $action, 'note' => 'Verified handover'])->assertOk();
        }
        $this->postJson($path, ['action' => 'Completed', 'note' => 'Retry'])->assertConflict();
        $this->assertDatabaseHas('reward_ledger',['amount' => 500, 'referrer' => $parent]);
        $this->assertDatabaseCount('referral_progress',1);
    }
}
