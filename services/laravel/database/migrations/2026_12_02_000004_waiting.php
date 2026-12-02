<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gara_jobs', function (Blueprint $t) {
            $t->timestamp('arrived_at')->nullable();
            $t->timestamp('wait_start')->nullable();
            $t->integer('wait_seconds')->default(0);
            $t->integer('wait_fee')->default(0);
            $t->integer('wait_credit')->default(0);
            $t->string('wait_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('gara_jobs', fn (Blueprint $t) => $t->dropColumn(['arrived_at', 'wait_start', 'wait_seconds', 'wait_fee', 'wait_credit', 'wait_reason']));
    }
};
