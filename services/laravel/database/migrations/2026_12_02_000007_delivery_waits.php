<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wait_receipts', function (Blueprint $t) {
            $t->id();
            $t->uuid('job_id');
            $t->string('stage');
            $t->unsignedInteger('seconds');
            $t->unsignedInteger('fee');
            $t->unsignedInteger('credit');
            $t->string('reason')->nullable();
            $t->timestamp('created_at');
            $t->unique(['job_id', 'stage']);
        });
        Schema::table('tariffs', function (Blueprint $t) {
            $t->integer('per_kg')->default(0);
            $t->integer('per_litre')->default(0);
            $t->integer('handling')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wait_receipts');
        Schema::table('tariffs', fn (Blueprint $t) => $t->dropColumn(['per_kg', 'per_litre', 'handling']));
    }
};
