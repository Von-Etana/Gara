<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_batches', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('batch_code', 24)->unique();
            $t->unsignedBigInteger('pilot_id')->index();
            $t->string('workspace')->index();
            $t->string('status', 24)->default('open'); // open | in_progress | completed
            $t->unsignedTinyInteger('max_packages')->default(10);
            $t->decimal('total_weight_kg', 8, 2)->default(0);
            $t->decimal('total_litres', 8, 2)->default(0);
            $t->timestamps();
        });

        Schema::create('packages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('order_id')->unique();
            $t->string('tracking_code', 24)->unique();
            $t->string('barcode_value', 40)->unique();
            $t->string('speed_tier', 32); // Flexi | Economy Delivery | Swift
            $t->string('handling', 24)->default('Handy');
            $t->decimal('weight_kg', 8, 2)->default(1);
            $t->unsignedInteger('length_cm')->default(20);
            $t->unsignedInteger('width_cm')->default(15);
            $t->unsignedInteger('height_cm')->default(10);
            $t->decimal('litres', 8, 2)->default(3);
            $t->unsignedInteger('declared_value')->default(0);
            $t->string('pickup_otp_hash', 64);
            $t->string('recipient_otp_hash', 64);
            $t->string('pickup_otp_preview', 8)->nullable();
            $t->string('recipient_otp_preview', 8)->nullable();
            $t->uuid('batch_id')->nullable()->index();
            $t->unsignedTinyInteger('batch_sequence')->nullable();
            $t->string('status', 32)->default('created')->index();
            $t->timestamps();
        });

        Schema::create('delivery_proofs', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->uuid('package_id')->index();
            $t->unsignedBigInteger('pilot_id')->index();
            $t->string('stage', 24); // pickup | delivery | return
            $t->boolean('otp_verified')->default(false);
            $t->string('barcode_scanned', 64)->nullable();
            $t->string('recipient_name', 120)->nullable();
            $t->string('condition_note', 240)->nullable();
            $t->string('photo_path', 240)->nullable();
            $t->string('signature_text', 120)->nullable();
            $t->timestamp('recorded_at');
        });

        Schema::create('delivery_exceptions', function (Blueprint $t) {
            $t->id();
            $t->uuid('order_id')->index();
            $t->uuid('package_id')->index();
            $t->unsignedBigInteger('pilot_id')->index();
            $t->string('reason_code', 40); // recipient_unavailable | wrong_address | damaged | refused | security_hold
            $t->string('notes', 240);
            $t->timestamp('redelivery_at')->nullable();
            $t->boolean('return_initiated')->default(false);
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach ([
            'delivery_exceptions',
            'delivery_proofs',
            'packages',
            'delivery_batches',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
