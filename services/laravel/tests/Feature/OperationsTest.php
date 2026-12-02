<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private function enter()
    {
        return $this->postJson('/api/preview')->assertOk()->json('token');
    }

    private function booking($token)
    {
        return $this->withToken($token)->withHeader('X-Gara-Role', 'Customer')->postJson('/api/quote', ['category' => 'Swift', 'pickup' => 'Ikoyi', 'destination' => 'Oniru', 'passengers' => 1, 'bags' => 0, 'shared' => false, 'handling' => 'Handy']);
    }

    public function test_delivery_lifecycle_snapshots_and_isolation(): void
    {
        $token = $this->enter();
        $other = $this->enter();
        $offer = $this->booking($token)->assertOk()->json();
        $url = '/api/jobs/'.$offer['id'];
        $this->postJson($url, ['action' => 'Requested'])->assertOk();
        $this->withToken($other)->withHeader('X-Gara-Role', 'Pilot')->postJson($url, ['action' => 'Accepted'])->assertNotFound();
        $this->withToken($token)->withHeader('X-Gara-Role', 'Mobility Partner')->postJson($url, ['action' => 'Accepted'])->assertForbidden();
        $this->withHeader('X-Gara-Role', 'Pilot');
        foreach (['Accepted', 'Arrived', 'In progress', 'Completed'] as $action) {
            $this->postJson($url, compact('action') + ['note' => 'Handover confirmed'])->assertOk();
        }
        $this->postJson($url, ['action' => 'Completed', 'note' => 'retry'])->assertConflict();
        DB::table('tariffs')->update(['base' => 99999]);
        $this->getJson('/api/workspace')->assertJsonPath('jobs.0.quote.fare', $offer['quote']['fare']);
        $this->assertDatabaseCount('job_events', 5);
    }

    public function test_role_and_booking_validation(): void
    {
        $token = $this->enter();
        $this->booking($token)->assertOk();
        DB::table('operators')->update(['roles' => '["Customer"]']);
        $this->withHeader('X-Gara-Role', 'Pilot')->getJson('/api/workspace')->assertForbidden();
        $this->withHeader('X-Gara-Role', 'Customer')->postJson('/api/quote', ['passengers' => 5])->assertUnprocessable()->assertJsonValidationErrors('passengers');
    }

    public function test_nigeria_wide_custom_addresses_and_schedule(): void
    {
        $token = $this->enter();
        $quote = $this->withToken($token)->withHeader('X-Gara-Role', 'Customer')->postJson('/api/quote', [
            'category' => 'Economy Ride',
            'pickup' => '14 Aminu Kano Crescent, Wuse II, Abuja',
            'destination' => 'Transcorp Hilton, Maitama, Abuja',
            'pickup_coords' => ['lat' => 9.0765, 'lon' => 7.4760],
            'destination_coords' => ['lat' => 9.0882, 'lon' => 7.4934],
            'schedule' => 145,
            'scheduled_at' => 'Today · 2:30 PM',
            'passengers' => 2,
            'bags' => 1,
            'shared' => false,
            'handling' => 'Handy',
        ])->assertOk()->json();
        $this->assertGreaterThan(0, $quote['quote']['fare']);
        $this->postJson('/api/jobs/'.$quote['id'], ['action' => 'Requested'])->assertOk();
        $this->getJson('/api/workspace')->assertJsonPath('jobs.0.details.scheduled_at', 'Today · 2:30 PM');
    }
}
