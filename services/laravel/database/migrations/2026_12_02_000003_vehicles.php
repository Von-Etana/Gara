<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('models', function (Blueprint $t) {
            $t->id();
            $t->string('make');
            $t->string('model');
            $t->integer('min_year');
            $t->string('category');
            $t->string('actor');
            $t->timestamp('created_at');
        });
        foreach ([['Toyota', 'Corolla', 2012, 'Economy Ride'], ['Toyota', 'Camry', 2017, 'VIP'], ['Mercedes-Benz', 'S-Class', 2022, 'First Class']] as [$make,$model,$year,$category]) {
            DB::table('models')->insert(compact('make', 'model', 'category') + ['min_year' => $year, 'actor' => 'Installation', 'created_at' => now()]);
        }
        Schema::create('vehicles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('make');
            $t->string('model');
            $t->integer('year');
            $t->string('registration');
            $t->integer('seats');
            $t->integer('bags');
            $t->string('condition');
            $t->string('category');
            $t->string('status');
            $t->json('files');
            $t->string('reviewer')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('models');
    }
};
