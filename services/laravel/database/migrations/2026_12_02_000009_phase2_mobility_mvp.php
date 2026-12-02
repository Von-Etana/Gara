<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_presence', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->unique();
            $t->string('role', 32);
            $t->boolean('is_online')->default(false)->index();
            $t->decimal('lat', 10, 6)->nullable();
            $t->decimal('lon', 10, 6)->nullable();
            $t->float('heading')->nullable();
            $t->float('accuracy')->nullable();
            $t->string('city', 60)->default('Lagos');
            $t->timestamp('updated_at');
        });

        Schema::create('order_location_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->unsignedBigInteger('operator_id')->index();
            $t->decimal('lat', 10, 6);
            $t->decimal('lon', 10, 6);
            $t->float('heading')->nullable();
            $t->float('speed_mps')->nullable();
            $t->float('accuracy')->nullable();
            $t->timestamp('recorded_at');
            $t->timestamp('created_at');
        });

        Schema::create('dispatch_offers', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id')->index();
            $t->unsignedBigInteger('partner_id')->index();
            $t->unsignedInteger('attempt')->default(1);
            $t->string('status', 24)->index(); // pending | accepted | declined | expired | manual
            $t->decimal('distance_km', 8, 2)->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('responded_at')->nullable();
            $t->timestamp('created_at');
        });

        Schema::create('payment_transactions', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id')->nullable()->index();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('provider', 24); // paystack | flutterwave | wallet | cash
            $t->string('reference', 80)->unique();
            $t->integer('amount');
            $t->string('currency', 8)->default('NGN');
            $t->string('status', 24)->index(); // initialized | authorized | captured | failed | refunded
            $t->string('authorization_url', 240)->nullable();
            $t->json('metadata')->nullable();
            $t->timestamp('webhook_verified_at')->nullable();
            $t->timestamps();
        });

        Schema::create('wallet_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->unique();
            $t->integer('balance')->default(0);
            $t->string('currency', 8)->default('NGN');
            $t->timestamp('updated_at');
        });

        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wallet_id')->index();
            $t->uuid('order_id')->nullable()->index();
            $t->string('direction', 10); // credit | debit
            $t->integer('amount');
            $t->string('reason', 120);
            $t->string('reference', 80)->unique();
            $t->timestamp('created_at');
        });

        Schema::create('order_ratings', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->unsignedBigInteger('rater_id')->index();
            $t->unsignedBigInteger('ratee_id')->nullable()->index();
            $t->unsignedTinyInteger('score');
            $t->string('comment', 240)->nullable();
            $t->timestamp('created_at');
            $t->unique(['order_id', 'rater_id']);
        });

        Schema::create('sos_alerts', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->nullable()->index();
            $t->unsignedBigInteger('operator_id')->index();
            $t->decimal('lat', 10, 6)->nullable();
            $t->decimal('lon', 10, 6)->nullable();
            $t->string('message', 240);
            $t->string('status', 24)->default('open'); // open | resolved
            $t->string('resolved_by', 80)->nullable();
            $t->timestamps();
        });

        Schema::create('device_push_tokens', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('platform', 32);
            $t->string('token', 240)->unique();
            $t->timestamp('updated_at');
        });

        Schema::create('notification_outbox', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->index();
            $t->uuid('order_id')->nullable()->index();
            $t->string('event_type', 60);
            $t->string('title', 120);
            $t->string('body', 240);
            $t->json('payload')->nullable();
            $t->string('channel', 24)->default('fcm');
            $t->string('status', 24)->default('queued');
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'notification_outbox',
            'device_push_tokens',
            'sos_alerts',
            'order_ratings',
            'wallet_transactions',
            'wallet_accounts',
            'payment_transactions',
            'dispatch_offers',
            'order_location_events',
            'partner_presence',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
