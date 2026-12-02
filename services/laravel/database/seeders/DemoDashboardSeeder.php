<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $workspace = 'ng-prod';
        if (DB::table('service_orders')->where('notes', 'Demo dashboard record')->exists()) {
            return;
        }
        $customer = $this->operator($workspace, 'Demo Customer', ['Customer'], 'demo-customer-token');
        $pilot = $this->operator($workspace, 'Chinedu Pilot', ['Pilot'], 'demo-pilot-token');
        $driver = $this->operator($workspace, 'Amaka Mobility Partner', ['Mobility Partner'], 'demo-driver-token');
        $service = $this->operator($workspace, 'Gara Service Desk', ['Service Partner'], 'demo-service-token');

        $this->order($customer, $pilot, 'Swift', 'delivery', 'Requested', 'Lekki Phase 1', 'Victoria Island', 3200, $now);
        $this->order($customer, $pilot, 'Economy Delivery', 'delivery', 'Completed', 'Ikeja GRA', 'Yaba', 1850, $now->copy()->subHours(3), true);
        $this->order($customer, $driver, 'Economy Ride', 'ride', 'In progress', 'Wuse II', 'Maitama', 2200, $now->copy()->subMinutes(25));
        $this->order($service, $driver, 'VIP', 'ride', 'Accepted', 'Ikoyi', 'Lagos Island', 7600, $now->copy()->subMinutes(10));
    }

    private function operator(string $workspace, string $name, array $roles, string $token): int
    {
        $hash = hash('sha256', $token);
        $existing = DB::table('operators')->where('token_hash', $hash)->value('id');
        if ($existing) return (int) $existing;
        return (int) DB::table('operators')->insertGetId([
            'workspace' => $workspace, 'token_hash' => $hash, 'roles' => json_encode($roles),
            'name' => $name, 'referral_code' => strtoupper(substr(Str::slug($name, ''), 0, 10)),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function order(int $customer, int $assignee, string $category, string $type, string $status, string $pickup, string $destination, int $amount, $created, bool $exception = false): void
    {
        $id = (string) Str::uuid();
        $now = now();
        DB::table('service_orders')->insert([
            'id' => $id, 'order_code' => 'DEMO-'.strtoupper(Str::random(8)), 'workspace' => 'ng-prod',
            'order_type' => $type, 'channel' => 'self', 'category' => $category, 'status' => $status,
            'creator_id' => $customer, 'assignee_id' => $assignee, 'schedule_minutes' => 0,
            'notes' => 'Demo dashboard record', 'created_at' => $created, 'updated_at' => $now,
        ]);
        DB::table('order_stops')->insert([
            ['order_id' => $id, 'sequence' => 1, 'stop_type' => 'pickup', 'address' => $pickup, 'lat' => 6.45, 'lon' => 3.42],
            ['order_id' => $id, 'sequence' => 2, 'stop_type' => 'destination', 'address' => $destination, 'lat' => 6.50, 'lon' => 3.38],
        ]);
        $quote = (string) Str::uuid();
        DB::table('pricing_quotes')->insert([
            'id' => $quote, 'order_id' => $id, 'workspace' => 'ng-prod', 'creator_id' => $customer,
            'category' => $category, 'distance_km' => 12, 'fare' => $amount, 'base_fare' => (int) ($amount * .4),
            'distance_fare' => (int) ($amount * .6), 'commission' => (int) ($amount * .15), 'partner_earnings' => (int) ($amount * .85),
            'grace_minutes' => 5, 'waiting_rate' => 100, 'wait_limit' => 30, 'expires_at' => $now->copy()->addDay(),
            'payload' => json_encode(['fare' => $amount]), 'created_at' => $created,
        ]);
        DB::table('charge_snapshots')->insert([
            'id' => (string) Str::uuid(), 'order_id' => $id, 'quote_id' => $quote, 'base_fare' => (int) ($amount * .4),
            'distance_fare' => (int) ($amount * .6), 'total_charge' => $amount, 'partner_credit' => (int) ($amount * .85),
            'platform_commission' => (int) ($amount * .15), 'currency' => 'NGN', 'created_at' => $created,
        ]);
        DB::table('payment_transactions')->insert([
            'id' => (string) Str::uuid(), 'order_id' => $id, 'operator_id' => $customer, 'provider' => 'paystack',
            'reference' => 'demo-'.Str::lower(Str::random(12)), 'amount' => $amount, 'currency' => 'NGN',
            'status' => $status === 'Completed' ? 'captured' : 'authorized', 'metadata' => json_encode(['demo' => true]),
            'created_at' => $created, 'updated_at' => $now,
        ]);
        if ($type === 'delivery') {
            $package = (string) Str::uuid();
            DB::table('packages')->insert([
                'id' => $package, 'order_id' => $id, 'tracking_code' => 'GRA-'.strtoupper(Str::random(8)),
                'barcode_value' => 'DEMO'.random_int(100000, 999999), 'speed_tier' => $category, 'handling' => 'Handy',
                'pickup_otp_hash' => hash('sha256', '123456'), 'recipient_otp_hash' => hash('sha256', '654321'),
                'pickup_otp_preview' => '123456', 'recipient_otp_preview' => '654321',
                'status' => $status === 'Completed' ? 'delivered' : 'created', 'created_at' => $created, 'updated_at' => $now,
            ]);
            if ($exception) DB::table('delivery_exceptions')->insert([
                'order_id' => $id, 'package_id' => $package, 'pilot_id' => $assignee, 'reason_code' => 'recipient_unavailable',
                'notes' => 'Demo exception for dashboard review', 'return_initiated' => false, 'created_at' => $created,
            ]);
        }
    }
}
