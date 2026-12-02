<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operators', function (Blueprint $t) {
            $t->id();
            $t->string('workspace')->index();
            $t->string('token_hash')->unique();
            $t->json('roles');
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('tariffs', function (Blueprint $t) {
            $t->id();
            $t->string('category');
            $t->integer('base');
            $t->integer('per_km');
            $t->integer('commission');
            $t->integer('grace');
            $t->integer('waiting');
            $t->timestamp('effective_at');
            $t->string('actor');
            $t->string('reason');
        });
        foreach (['Flexi' => 700, 'Economy Delivery' => 1200, 'Swift' => 2200, 'Economy Ride' => 1100, 'VIP' => 2000, 'First Class' => 3500] as $category => $base) {
            DB::table('tariffs')->insert(compact('category', 'base') + ['per_km' => 125, 'commission' => 15, 'grace' => 5, 'waiting' => 0, 'effective_at' => today()->startOfDay(), 'actor' => 'Installation', 'reason' => 'Illustrative local tariff']);
        }
        Schema::create('gara_jobs', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('workspace')->index();
            $t->unsignedBigInteger('creator');
            $t->unsignedBigInteger('assignee')->nullable();
            $t->string('role');
            $t->string('status');
            $t->json('details');
            $t->json('quote');
            $t->timestamps();
        });
        Schema::create('job_events', function (Blueprint $t) {
            $t->id();
            $t->uuid('job_id')->index();
            $t->unsignedBigInteger('actor');
            $t->string('status');
            $t->string('note')->nullable();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['job_events', 'gara_jobs', 'tariffs', 'operators'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
