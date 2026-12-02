<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase3DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(string $phone = '08090001111', string $name = 'Amina'): array
    {
        $otp = $this->postJson('/api/v1/auth/otp/request', [
            'channel' => 'phone',
            'identifier' => $phone,
        ])->assertOk()->json();

        return $this->postJson('/api/v1/auth/otp/verify', [
            'channel' => 'phone',
            'identifier' => $phone,
            'code' => $otp['dev_code'],
            'name' => $name,
        ])->assertOk()->json();
    }

    private function createPilot(string $name = 'Musa Pilot', string $workspace = 'ng-prod'): array
    {
        $token = 'pilot-'.uniqid().'-token-12345';
        $id = DB::table('operators')->insertGetId([
            'workspace' => $workspace,
            'name' => $name,
            'roles' => json_encode(['Pilot']),
            'referral_code' => strtoupper(substr(md5($token), 0, 10)),
            'token_hash' => hash('sha256', $token),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['id' => $id, 'token' => $token];
    }

    private function createAndConfirmDelivery(array $customer, string $category, string $keyPrefix, array $extra = []): string
    {
        $quote = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => "{$keyPrefix}-q"])
            ->postJson('/api/v1/orders/quotes', array_merge([
                'category' => $category,
                'pickup' => 'Wuse II, Abuja',
                'destination' => 'Maitama, Abuja',
                'handling' => 'Handy',
                'weight' => 1,
                'length' => 15,
                'width' => 10,
                'height' => 10,
            ], $extra))
            ->assertCreated()
            ->json();

        $orderId = $quote['id'];

        $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => "{$keyPrefix}-c"])
            ->postJson("/api/v1/orders/{$orderId}/confirm", [])
            ->assertOk();

        return $orderId;
    }

    public function test_delivery_package_privacy_and_otp_barcode_proof_flow(): void
    {
        $customer = $this->createCustomer('08090002222', 'Zainab');
        $pilot = $this->createPilot('Tunde Pilot', $customer['account']['workspace']);
        $orderId = $this->createAndConfirmDelivery($customer, 'Swift', 'p3-swift', [
            'handling' => 'Fragile',
            'weight' => 2,
            'length' => 25,
            'width' => 20,
            'height' => 15,
        ]);

        // Creator sees tracking code, barcode, and handover OTPs
        $creatorPkg = $this->withToken($customer['access_token'])
            ->withHeaders(['X-Gara-Role' => 'Customer', 'Idempotency-Key' => 'p3-pkg-c'])
            ->getJson("/api/v1/orders/{$orderId}/package")
            ->assertOk()
            ->json('package');

        $this->assertStringStartsWith('GAR-PKG-', $creatorPkg['tracking_code']);
        $this->assertStringStartsWith('GARA-BC-', $creatorPkg['barcode_value']);
        $this->assertNotEmpty($creatorPkg['pickup_otp']);
        $this->assertNotEmpty($creatorPkg['recipient_otp']);

        // Unassigned Pilot is denied package details
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-pkg-unassigned'])
            ->getJson("/api/v1/orders/{$orderId}/package")
            ->assertForbidden();

        // Pilot accepts & arrives for pickup
        foreach ([['Accepted', 't1'], ['Arrived', 't2'], ['In progress', 't3']] as [$next, $k]) {
            $this->withToken($pilot['token'])
                ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => "p3-{$k}"])
                ->postJson("/api/v1/orders/{$orderId}/transitions", ['to' => $next])
                ->assertOk();
        }

        // Assigned Pilot sees barcode & tracking, but OTPs remain redacted
        $pilotPkg = $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-pkg-p'])
            ->getJson("/api/v1/orders/{$orderId}/package")
            ->assertOk()
            ->json('package');

        $this->assertNull($pilotPkg['pickup_otp']);
        $this->assertNull($pilotPkg['recipient_otp']);
        $this->assertSame($creatorPkg['barcode_value'], $pilotPkg['barcode_value']);

        // Wrong pickup OTP fails
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-proof-bad'])
            ->postJson("/api/v1/orders/{$orderId}/package/proof", [
                'stage' => 'pickup',
                'otp_code' => '0000',
            ])
            ->assertStatus(422);

        // Valid pickup OTP + barcode passes
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-proof-pickup'])
            ->postJson("/api/v1/orders/{$orderId}/package/proof", [
                'stage' => 'pickup',
                'otp_code' => $creatorPkg['pickup_otp'],
                'barcode_scanned' => $creatorPkg['barcode_value'],
                'condition_note' => 'Sealed box intact',
            ])
            ->assertOk()
            ->assertJsonPath('package_status', 'picked_up');

        // Pilot reaches destination & verifies delivery OTP
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-t4'])
            ->postJson("/api/v1/orders/{$orderId}/transitions", ['to' => 'At destination'])
            ->assertOk();

        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-proof-delivery'])
            ->postJson("/api/v1/orders/{$orderId}/package/proof", [
                'stage' => 'delivery',
                'otp_code' => $creatorPkg['recipient_otp'],
                'recipient_name' => 'Ibrahim Bello',
                'signature_text' => 'I. Bello',
            ])
            ->assertOk()
            ->assertJsonPath('package_status', 'delivered');
    }

    public function test_flexi_batching_enforces_ten_package_and_weight_limits(): void
    {
        DB::table('dispatch_policies')->update([
            'flexi_limit' => 10,
            'max_kg' => 25,
            'max_litres' => 100,
        ]);

        $customer = $this->createCustomer('08090003333', 'Sade');
        $pilot = $this->createPilot('Sani Flexi Pilot', $customer['account']['workspace']);

        for ($i = 1; $i <= 10; $i++) {
            $orderId = $this->createAndConfirmDelivery($customer, 'Flexi', "p3-flexi-{$i}");
            $this->withToken($pilot['token'])
                ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => "p3-flexi-acc-{$i}"])
                ->postJson("/api/v1/orders/{$orderId}/transitions", ['to' => 'Accepted'])
                ->assertOk();

            $res = $this->withToken($pilot['token'])
                ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => "p3-flexi-bat-{$i}"])
                ->postJson("/api/v1/orders/{$orderId}/package/batch", [])
                ->assertOk()
                ->json();

            $this->assertSame($i, $res['package']['batch_sequence']);
        }

        // 11th Flexi order hits max 10 limit
        $overflowId = $this->createAndConfirmDelivery($customer, 'Flexi', 'p3-flexi-11');
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-flexi-acc-11'])
            ->postJson("/api/v1/orders/{$overflowId}/transitions", ['to' => 'Accepted'])
            ->assertOk();

        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-flexi-bat-11'])
            ->postJson("/api/v1/orders/{$overflowId}/package/batch", [])
            ->assertStatus(409);

        // Separate Pilot hitting weight limit (max_kg = 4)
        DB::table('dispatch_policies')->update(['max_kg' => 4]);
        $pilot2 = $this->createPilot('Weight Limit Pilot', $customer['account']['workspace']);

        $w1 = $this->createAndConfirmDelivery($customer, 'Flexi', 'p3-wt-1', ['weight' => 3]);
        $w2 = $this->createAndConfirmDelivery($customer, 'Flexi', 'p3-wt-2', ['weight' => 2]);

        foreach ([$w1, $w2] as $idx => $id) {
            $this->withToken($pilot2['token'])
                ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => "p3-wt-acc-{$idx}"])
                ->postJson("/api/v1/orders/{$id}/transitions", ['to' => 'Accepted'])
                ->assertOk();
        }

        $this->withToken($pilot2['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-wt-bat-1'])
            ->postJson("/api/v1/orders/{$w1}/package/batch", [])
            ->assertOk();

        $this->withToken($pilot2['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-wt-bat-2'])
            ->postJson("/api/v1/orders/{$w2}/package/batch", [])
            ->assertStatus(409);
    }

    public function test_swift_manifest_priority_and_failed_delivery_return_workflow(): void
    {
        $customer = $this->createCustomer('08090004444', 'Emeka');
        $pilot = $this->createPilot('Kelechi Pilot', $customer['account']['workspace']);

        $flexiId = $this->createAndConfirmDelivery($customer, 'Flexi', 'p3-man-flexi');
        $swiftId = $this->createAndConfirmDelivery($customer, 'Swift', 'p3-man-swift');

        foreach ([$flexiId, $swiftId] as $idx => $id) {
            $this->withToken($pilot['token'])
                ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => "p3-man-acc-{$idx}"])
                ->postJson("/api/v1/orders/{$id}/transitions", ['to' => 'Accepted'])
                ->assertOk();
        }

        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-man-batch'])
            ->postJson("/api/v1/orders/{$flexiId}/package/batch", [])
            ->assertOk();

        $manifest = $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-man-get'])
            ->getJson('/api/v1/deliveries/manifest')
            ->assertOk()
            ->json();

        // Swift appears ahead of Flexi batch items
        $this->assertSame('Swift', $manifest['items'][0]['category']);
        $this->assertSame('Flexi', $manifest['items'][1]['category']);
        $this->assertSame(1, $manifest['batch']['package_count']);

        // Report failed delivery + initiate return
        $this->withToken($pilot['token'])
            ->withHeaders(['X-Gara-Role' => 'Pilot', 'Idempotency-Key' => 'p3-exc-1'])
            ->postJson("/api/v1/orders/{$flexiId}/package/exception", [
                'reason_code' => 'recipient_unavailable',
                'notes' => 'Recipient phone unreachable at gate',
                'initiate_return' => true,
            ])
            ->assertOk()
            ->assertJsonPath('package_status', 'return_initiated');

        $this->assertDatabaseHas('notification_outbox', [
            'order_id' => $flexiId,
            'event_type' => 'ReturnInitiated',
        ]);
    }
}
