<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ProductionFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_auth_session_rotation_and_revocation(): void
    {
        $otp = $this->postJson('/api/v1/auth/otp/request', [
            'channel' => 'phone',
            'identifier' => '08031234567',
        ])->assertOk()->json();

        $this->assertArrayHasKey('dev_code', $otp);

        // Wrong code increments attempts
        $this->postJson('/api/v1/auth/otp/verify', [
            'channel' => 'phone',
            'identifier' => '08031234567',
            'code' => '000000',
        ])->assertUnprocessable();

        // Correct code issues access + refresh tokens
        $session = $this->postJson('/api/v1/auth/otp/verify', [
            'channel' => 'phone',
            'identifier' => '+2348031234567',
            'code' => $otp['dev_code'],
            'name' => 'Amina Bello',
            'device_name' => 'Pixel 9',
        ])->assertOk()->json();

        $access = $session['access_token'];
        $refresh = $session['refresh_token'];

        $this->withToken($access)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('name', 'Amina Bello')
            ->assertJsonPath('roles.0', 'Customer');

        // Refresh rotates both access and refresh tokens
        $rotated = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refresh,
        ])->assertOk()->json();

        $this->assertNotSame($access, $rotated['access_token']);
        $this->assertNotSame($refresh, $rotated['refresh_token']);

        // Old refresh token is rejected after rotation
        $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $refresh,
        ])->assertUnauthorized();

        // Revoking the session immediately invalidates the new access token
        $this->withToken($rotated['access_token'])
            ->postJson('/api/v1/auth/sessions/'.$rotated['session_id'].'/revoke')
            ->assertOk();

        $this->withToken($rotated['access_token'])
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_v1_order_lifecycle_idempotency_snapshots_and_ledger(): void
    {
        $customerRes = $this->postJson('/api/v1/auth/otp/request', [
            'channel' => 'email',
            'identifier' => 'ada@gara.ng',
        ])->assertOk()->json();
        $customer = $this->postJson('/api/v1/auth/otp/verify', [
            'channel' => 'email',
            'identifier' => 'ada@gara.ng',
            'code' => $customerRes['dev_code'],
            'name' => 'Ada',
        ])->assertOk()->json();

        $payload = [
            'category' => 'Swift',
            'pickup' => 'Wuse II, Abuja',
            'destination' => 'Maitama, Abuja',
            'pickup_coords' => ['lat' => 9.0765, 'lon' => 7.4760],
            'destination_coords' => ['lat' => 9.0882, 'lon' => 7.4934],
            'passengers' => 1,
            'bags' => 0,
            'shared' => false,
            'handling' => 'Handy',
            'schedule' => 45,
            'scheduled_at' => 'Today · 3:00 PM',
        ];

        $first = $this->withToken($customer['access_token'])
            ->withHeader('X-Gara-Role', 'Customer')
            ->withHeader('Idempotency-Key', 'quote-key-001')
            ->postJson('/api/v1/orders/quotes', $payload)
            ->assertCreated();

        $quoteId = $first->json('id');

        // Replaying with same Idempotency-Key returns identical response without duplicate quote
        $replay = $this->withToken($customer['access_token'])
            ->withHeader('X-Gara-Role', 'Customer')
            ->withHeader('Idempotency-Key', 'quote-key-001')
            ->postJson('/api/v1/orders/quotes', $payload)
            ->assertCreated()
            ->assertHeader('X-Idempotency-Replay', 'true');

        $this->assertSame($quoteId, $replay->json('id'));
        $this->assertDatabaseCount('pricing_quotes', 1);

        // Reusing Idempotency-Key with different payload returns 409 conflict
        $this->withToken($customer['access_token'])
            ->withHeader('X-Gara-Role', 'Customer')
            ->withHeader('Idempotency-Key', 'quote-key-001')
            ->postJson('/api/v1/orders/quotes', ['category' => 'Economy Delivery'] + $payload)
            ->assertConflict()
            ->assertJsonPath('code', 'ERR_IDEMPOTENCY_CONFLICT');

        // Confirm order creates service_orders, order_stops, order_participants, and charge_snapshots
        $confirmed = $this->withToken($customer['access_token'])
            ->withHeader('X-Gara-Role', 'Customer')
            ->withHeader('Idempotency-Key', 'confirm-key-001')
            ->postJson('/api/v1/orders/'.$quoteId.'/confirm', [])
            ->assertOk();

        $confirmed->assertJsonPath('data.status', 'Requested');
        $this->assertDatabaseHas('service_orders', [
            'id' => $quoteId,
            'order_type' => 'delivery',
            'status' => 'Requested',
            'scheduled_at' => 'Today · 3:00 PM',
        ]);
        $this->assertDatabaseCount('order_stops', 2);
        $this->assertDatabaseHas('charge_snapshots', ['order_id' => $quoteId, 'currency' => 'NGN']);

        // Pilot completes the order in ng-prod workspace and settles ledger_entries
        $pilotToken = 'pilot-test-token-123456';
        DB::table('operators')->insert([
            'workspace' => 'ng-prod',
            'name' => 'Tunde Pilot',
            'roles' => json_encode(['Pilot']),
            'referral_code' => 'PILOTNG01',
            'token_hash' => hash('sha256', $pilotToken),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['Accepted', 'Arrived', 'In progress', 'Completed'] as $action) {
            $body = ['action' => $action, 'note' => 'Verified checkpoint'];
            if ($action === 'Arrived') {
                $body += ['lat' => 9.0765, 'lon' => 7.4760, 'accuracy' => 10];
            }
            $res = $this->withToken($pilotToken)
                ->withHeaders([
                    'X-Gara-Role' => 'Pilot',
                    'Idempotency-Key' => 'transition-'.$action,
                ])
                ->postJson('/api/v1/orders/'.$quoteId.'/transitions', $body);
            $this->assertSame(200, $res->status(), "Action {$action} failed: ".$res->getContent());
        }

        $order = $this->withToken($customer['access_token'])
            ->withHeader('X-Gara-Role', 'Customer')
            ->getJson('/api/v1/orders/'.$quoteId)
            ->assertOk()
            ->json('data');

        $this->assertSame('Completed', $order['status']);
        $this->assertNotEmpty($order['ledger_entries']);

        // Verify double-entry debits equal credits
        $debits = collect($order['ledger_entries'])->where('direction', 'debit')->sum('amount');
        $credits = collect($order['ledger_entries'])->where('direction', 'credit')->sum('amount');
        $this->assertSame($debits, $credits);
    }

    public function test_admin_audit_logs_and_signed_document_route(): void
    {
        config(['gara.admin_name' => 'reviewer', 'gara.admin_hash' => password_hash('test-only-password', PASSWORD_DEFAULT)]);
        $this->withServerVariables(['PHP_AUTH_USER' => 'reviewer', 'PHP_AUTH_PW' => 'test-only-password']);

        $this->post('/models', [
            'make' => 'Honda',
            'model' => 'Accord',
            'min_year' => 2020,
            'category' => 'VIP',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('admin_audit_logs', [
            'actor' => 'reviewer',
            'action' => 'vehicle_model.added',
            'entity_type' => 'model',
        ]);

        // Unsigned access to signed document route is forbidden
        $this->get('/vehicles/1/photo/signed')->assertForbidden();
        $signedUrl = URL::temporarySignedRoute('vehicles.signed', now()->addMinutes(5), ['id' => 9999, 'type' => 'photo']);
        $this->get($signedUrl)->assertNotFound();
    }
}
