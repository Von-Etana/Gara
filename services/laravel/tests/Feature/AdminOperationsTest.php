<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): void
    {
        config(['gara.admin_name' => 'reviewer', 'gara.admin_hash' => password_hash('test-only-password', PASSWORD_DEFAULT)]);
        $this->withServerVariables(['PHP_AUTH_USER' => 'reviewer', 'PHP_AUTH_PW' => 'test-only-password']);
    }

    public function test_dashboard_and_future_dated_tariff(): void
    {
        config(['gara.admin_name' => 'reviewer', 'gara.admin_hash' => password_hash('test-only-password', PASSWORD_DEFAULT)]);
        $this->get('/')->assertUnauthorized();
        $this->admin();
        $this->get('/')
            ->assertOk()
            ->assertSee('Pricing and activity')
            ->assertSee('Nigeria Operations Console')
            ->assertSee('Verified Fleet')
            ->assertSee('Category Volume & Revenue')
            ->assertSee('Recent Rides & Parcel Dispatches')
            ->assertSee('Top Partners');
        $values = ['category' => 'VIP', 'base' => 4500, 'per_km' => 180, 'per_kg' => 0, 'per_litre' => 0, 'handling' => 0, 'commission' => 10, 'grace' => 3, 'waiting' => 50, 'effective_at' => now()->addDays(1)->format('Y-m-d H:i:s'), 'reason' => 'Future tariff'];
        $this->post('/tariffs', $values)->assertRedirect('/');
        $this->assertDatabaseHas('tariffs', ['actor' => 'reviewer', 'reason' => 'Future tariff']);
        $token = $this->postJson('/api/preview')->json('token');
        $this->withToken($token);
        $booking = ['category' => 'VIP', 'pickup' => 'Ikoyi', 'destination' => 'Oniru', 'passengers' => 1, 'bags' => 0, 'shared' => false, 'handling' => 'Handy'];
        $this->postJson('/api/quote', $booking)->assertOk()->assertJsonPath('quote.base', 2000);
        $this->travel(2)->days();
        $this->postJson('/api/quote', $booking)->assertOk()->assertJsonPath('quote.base', 4500);
    }

    public function test_vehicle_documents_and_manual_verification(): void
    {
        Storage::fake('local');
        $token = $this->postJson('/api/preview')->json('token');
        $this->withToken($token)->withHeader('X-Gara-Role', 'Mobility Partner');
        $this->post('/api/vehicles', [
            'make' => 'Toyota', 'model' => 'Camry', 'year' => 2025, 'registration' => 'SAMPLE', 'seats' => 4, 'bags' => 2, 'condition' => 'Clean interior; inspection recorded.',
            'photo' => UploadedFile::fake()->create('photo.jpg', 20, 'image/jpeg'),
            'registration_file' => UploadedFile::fake()->create('document.pdf', 15, 'application/pdf'),
            'insurance' => UploadedFile::fake()->create('insurance.pdf', 10, 'application/pdf'),
        ])->assertOk();
        $vehicle = DB::table('vehicles')->where('registration', 'SAMPLE')->first();
        $this->assertSame('VIP', $vehicle->category);
        $this->assertSame('Pending review', $vehicle->status);
        $this->admin();
        $this->post('/vehicles/'.$vehicle->id, ['decision' => 'Approved'])->assertRedirect('/');
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'reviewer' => 'reviewer', 'status' => 'Approved']);
    }
}
