<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_identities', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('channel', 16); // phone | email
            $t->string('identifier', 160)->unique();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('otp_challenges', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 16);
            $t->string('identifier', 160)->index();
            $t->string('code_hash');
            $t->string('purpose', 24)->default('login');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('consumed_at')->nullable();
            $t->timestamp('created_at');
        });

        Schema::create('user_sessions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('device_name', 120)->default('Unknown device');
            $t->string('platform', 40)->default('mobile');
            $t->string('access_token_hash')->unique();
            $t->string('refresh_token_hash')->unique();
            $t->timestamp('access_expires_at');
            $t->timestamp('refresh_expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('created_at');
        });

        Schema::create('service_orders', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('order_code', 24)->unique();
            $t->string('workspace')->index();
            $t->string('order_type', 24); // ride | delivery
            $t->string('channel', 32)->default('self'); // self | service_partner
            $t->string('category', 40);
            $t->string('status', 32)->index();
            $t->unsignedBigInteger('creator_id')->index();
            $t->unsignedBigInteger('assignee_id')->nullable()->index();
            $t->unsignedInteger('schedule_minutes')->default(0);
            $t->string('scheduled_at', 60)->nullable();
            $t->string('customer_ref', 80)->nullable();
            $t->string('notes', 240)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamps();
        });

        Schema::create('order_participants', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('role', 32);
            $t->timestamp('joined_at');
            $t->unique(['order_id', 'operator_id', 'role']);
        });

        Schema::create('order_stops', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->unsignedTinyInteger('sequence');
            $t->string('stop_type', 24); // pickup | stop | destination
            $t->string('address', 160);
            $t->decimal('lat', 10, 6)->nullable();
            $t->decimal('lon', 10, 6)->nullable();
            $t->timestamp('arrived_at')->nullable();
        });

        Schema::create('order_status_history', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('from_status', 32)->nullable();
            $t->string('to_status', 32);
            $t->string('note', 240)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamp('created_at');
        });

        Schema::create('pricing_quotes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id')->nullable()->index();
            $t->string('workspace')->index();
            $t->unsignedBigInteger('creator_id')->index();
            $t->string('category', 40);
            $t->decimal('distance_km', 8, 2);
            $t->integer('fare');
            $t->integer('base_fare');
            $t->integer('distance_fare');
            $t->integer('size_fee')->default(0);
            $t->integer('handling_fee')->default(0);
            $t->integer('commission');
            $t->integer('partner_earnings');
            $t->integer('service_credit')->default(0);
            $t->integer('grace_minutes');
            $t->integer('waiting_rate');
            $t->integer('wait_limit');
            $t->unsignedBigInteger('tariff_id')->nullable();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->json('payload');
            $t->timestamp('created_at');
        });

        Schema::create('charge_snapshots', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id')->unique();
            $t->uuid('quote_id')->index();
            $t->integer('base_fare');
            $t->integer('distance_fare');
            $t->integer('waiting_fee')->default(0);
            $t->integer('handling_fee')->default(0);
            $t->integer('package_surcharge')->default(0);
            $t->integer('peak_pricing')->default(0);
            $t->integer('discounts')->default(0);
            $t->integer('taxes')->default(0);
            $t->integer('total_charge');
            $t->integer('partner_credit');
            $t->integer('platform_commission');
            $t->integer('service_credit')->default(0);
            $t->string('currency', 8)->default('NGN');
            $t->timestamp('created_at');
        });

        Schema::create('ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->string('account_type', 40); // customer_receivable | partner_payable | platform_revenue | service_partner_payable
            $t->unsignedBigInteger('account_id')->nullable()->index();
            $t->string('direction', 10); // debit | credit
            $t->string('component', 32); // base | distance | waiting | handling | surcharge | commission | payout | service_credit
            $t->integer('amount');
            $t->string('currency', 8)->default('NGN');
            $t->string('reference', 80);
            $t->timestamp('created_at');
        });

        Schema::create('idempotency_keys', function (Blueprint $t) {
            $t->id();
            $t->string('scope', 80);
            $t->string('key_hash', 64);
            $t->string('method', 12);
            $t->string('path', 160);
            $t->string('request_hash', 64);
            $t->unsignedSmallInteger('status_code');
            $t->json('response_body');
            $t->timestamp('created_at');
            $t->unique(['scope', 'key_hash', 'method', 'path']);
        });

        Schema::create('admin_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->string('actor', 80);
            $t->string('action', 60);
            $t->string('entity_type', 60);
            $t->string('entity_id', 64);
            $t->json('previous_value')->nullable();
            $t->json('new_value')->nullable();
            $t->string('reason', 240)->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'admin_audit_logs',
            'idempotency_keys',
            'ledger_entries',
            'charge_snapshots',
            'pricing_quotes',
            'order_status_history',
            'order_stops',
            'order_participants',
            'service_orders',
            'user_sessions',
            'otp_challenges',
            'auth_identities',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
