<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase2MobilityTest extends TestCase
{
    use RefreshDatabase;

    private function createVerifiedPartner(string $name, float $lat, float $lon, string $category = 'Economy Ride'): array
    {
        $token = 'partner-'.uniqid().'-token-12345';
        $id = DB::table('operators')->insertGetId([
            'workspace' => 'ng-prod',
            'name' => $name,
            'roles' => json_encode(['Mobility Partner']),
            'referral_code' => strtoupper(substr(md5($token), 0, 10)),
            'token_hash' => hash('sha256', $token),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('vehicles')->insert([
            'operator_id' => $id,
            'make' => 'Toyota',
            'model' => 'Corolla',
            'year' => 2022,
            'registration' => 'NG-'.$id,
            'seats' => 4,
            'bags' => 2,
            'condition' => 'Clean',
            'category' => $category,
            'status' => 'Approved',
            'files' => '{}',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($token)
            ->withHeaders(['X-Gara-Role' => 'Mobility Partner', 'Idempotency-Key' => 'pres-'.$id])
            ->postJson('/api/v1/partners/presence', [
                'is_online' => true,
                'lat' => $lat,
                'lon' => $lon,
            ])
            ->assertOk();

        return ['id' => $id, 'token' => $token];
    }

    private function createCustomer(): array
    {
        $otp = $this->postJson('/api/v1/auth/otp/request', [
            'channel' => 'phone',
            'identifier' => '08099990000',
        ])->assertOk()->json();

        return $this->postJson('/api/v1/auth/otp/verify', [
            'channel' => 'phone',
            'identifier' => '08099990000',
            'code' => $otp['dev_code'],
            'name' => 'Chidi',
        ])->assertOk()->json();
    }

    public function test_maps_provider_endpoints(): void
    {
        $this->getJson('/api/v1/maps/autocomplete?q=Abuja')
            ->assertOk()
            ->assertJsonFragment(['city' => 'Abuja']);

        $this->postJson('/api/v1/maps/reverse-geocode', [
            'lat' => 9.0765,
            'lon' => 7.4760,
        ])->assertOk()->assertJsonPath('nearest_hub', 'Wuse II, Abuja');

        $this->postJson('/api/v1/maps/route', [
            'stops' => [
                ['lat' => 9.0765, 'lon' => 7.4760],
                ['lat' => 9.0882, 'lon' => 7.4934],
            ],
        ])->assertOk()->assertJsonStructure(['distance_km', 'duration_min', 'traffic_eta']);
    }

    public function test_dispatch_cascade_location_tracking_wallet_rating_and_sos(): void
    {
        $customer = $this->createCustomer();
        $nearDriver = $this->createVerifiedPartner('Near Driver', 9.0770, 7.4765);
        $farDriver = $this->createVerifiedPartner('Far Driver', 9.0950, 7.5100);

        $quote = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-q1'])
            ->postJson('/api/v1/orders/quotes', [
                'category' => 'Economy Ride',
                'pickup' => 'Wuse II, Abuja',
                'destination' => 'Maitama, Abuja',
                'pickup_coords' => ['lat' => 9.0765, 'lon' => 7.4760],
                'destination_coords' => ['lat' => 9.0882, 'lon' => 7.4934],
                'passengers' => 1,
                'bags' => 0,
                'shared' => false,
                'handling' => 'Handy',
            ])->assertCreated()->json();

        $orderId = $quote['id'];

        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-c1'])
            ->postJson("/api/v1/orders/{$orderId}/confirm", [])
            ->assertOk();

        // Nearest driver gets the first offer
        $offer1 = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-d1'])
            ->postJson("/api/v1/orders/{$orderId}/dispatch", [])
            ->assertOk()
            ->json('offer');

        $this->assertSame($nearDriver['id'], $offer1['partner_id']);

        // Nearest driver declines -> cascades to far driver
        $declined = $this->withToken($nearDriver['token'])
            ->withHeaders(['X-Gara-Role' => 'Mobility Partner', 'Idempotency-Key' => 'p2-resp1'])
            ->postJson("/api/v1/dispatch/offers/{$offer1['id']}/respond", ['decision' => 'decline'])
            ->assertOk()
            ->json();

        $this->assertSame($farDriver['id'], $declined['reassigned_offer']['partner_id']);

        // Far driver accepts
        $this->withToken($farDriver['token'])
            ->withHeaders(['X-Gara-Role' => 'Mobility Partner', 'Idempotency-Key' => 'p2-resp2'])
            ->postJson("/api/v1/dispatch/offers/{$declined['reassigned_offer']['id']}/respond", ['decision' => 'accept'])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');

        // Driver streams live trip location
        $this->withToken($farDriver['token'])
            ->withHeaders(['X-Gara-Role' => 'Mobility Partner', 'Idempotency-Key' => 'p2-loc1'])
            ->postJson("/api/v1/orders/{$orderId}/location", [
                'lat' => 9.0765,
                'lon' => 7.4760,
                'heading' => 90,
                'speed_mps' => 8.5,
                'accuracy' => 10,
            ])->assertOk();
        $this->assertDatabaseCount('order_location_events', 1);

        // Customer triggers SOS and admin resolves it
        $sos = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-sos1'])
            ->postJson("/api/v1/orders/{$orderId}/sos", ['message' => 'Route check'])
            ->assertCreated()
            ->json();

        config(['gara.admin_name' => 'reviewer', 'gara.admin_hash' => password_hash('test-only-password', PASSWORD_DEFAULT)]);
        $this->withServerVariables(['PHP_AUTH_USER' => 'reviewer', 'PHP_AUTH_PW' => 'test-only-password'])
            ->post('/sos/'.$sos['sos_id'])
            ->assertRedirect('/');
        $this->assertDatabaseHas('sos_alerts', ['id' => $sos['sos_id'], 'status' => 'resolved']);

        // Complete ride
        foreach (['Arrived', 'In progress', 'Completed'] as $action) {
            $body = ['action' => $action];
            if ($action === 'Arrived') {
                $body += ['lat' => 9.0765, 'lon' => 7.4760, 'accuracy' => 10];
            }
            $this->withToken($farDriver['token'])
                ->withHeaders(['X-Gara-Role' => 'Mobility Partner', 'Idempotency-Key' => 'p2-t-'.$action])
                ->postJson("/api/v1/orders/{$orderId}/transitions", $body)
                ->assertOk();
        }

        // Top up wallet & pay for order from wallet
        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-topup'])
            ->postJson('/api/v1/wallet/topup', ['amount' => 10000])
            ->assertOk()
            ->assertJsonPath('wallet.balance', 10000);

        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-pay'])
            ->postJson('/api/v1/payments/initialize', ['order_id' => $orderId, 'provider' => 'wallet'])
            ->assertOk()
            ->assertJsonPath('transaction.status', 'captured');

        // Rate completed trip
        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p2-rate'])
            ->postJson("/api/v1/orders/{$orderId}/rate", ['score' => 5, 'comment' => 'Smooth ride'])
            ->assertOk()
            ->assertJsonPath('score', 5);

        // Verify notification outbox captured lifecycle & payment alerts
        $this->withToken($customer['access_token'])
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonFragment(['event_type' => 'OrderCompleted']);
    }

    public function test_paystack_webhook_signature_verification(): void
    {
        config(['services.payments.paystack_secret' => 'sk_test_secret_key']);
        $customer = $this->createCustomer();

        $quote = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'wh-q1'])
            ->postJson('/api/v1/orders/quotes', [
                'category' => 'VIP',
                'pickup' => 'Ikoyi',
                'destination' => 'Victoria Island',
                'passengers' => 1,
                'bags' => 0,
                'shared' => false,
                'handling' => 'Handy',
            ])->assertCreated()->json();

        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'wh-c1'])
            ->postJson("/api/v1/orders/{$quote['id']}/confirm", [])
            ->assertOk();

        $tx = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'wh-p1'])
            ->postJson('/api/v1/payments/initialize', ['order_id' => $quote['id'], 'provider' => 'paystack'])
            ->assertOk()
            ->json('transaction');

        $payload = json_encode(['event' => 'charge.success', 'data' => ['reference' => $tx['reference']]]);
        $sig = hash_hmac('sha512', $payload, 'sk_test_secret_key');

        // Reject invalid signature
        $this->call('POST', '/api/v1/payments/webhook/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => 'bad-sig',
        ], $payload)->assertUnauthorized();

        // Accept valid signature
        $this->call('POST', '/api/v1/payments/webhook/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $sig,
        ], $payload)->assertOk()->assertJsonPath('status', 'captured');
    }
}
