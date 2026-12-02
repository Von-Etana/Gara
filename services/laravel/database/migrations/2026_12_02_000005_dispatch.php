<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispatch_policies', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('flexi_limit');
            $t->unsignedInteger('max_kg');
            $t->unsignedInteger('max_litres');
            $t->unsignedInteger('max_side_cm');
            $t->unsignedInteger('shared_seats');
            $t->unsignedInteger('wait_limit');
            $t->unsignedInteger('service_percent');
            $t->string('actor');
            $t->string('reason');
            $t->timestamp('created_at');
        });
        DB::table('dispatch_policies')->insert(['flexi_limit' => 5, 'max_kg' => 12, 'max_litres' => 45, 'max_side_cm' => 50, 'shared_seats' => 4, 'wait_limit' => 30, 'service_percent' => 3, 'actor' => 'Installation', 'reason' => 'Local preview limits', 'created_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('dispatch_policies');
    }
};
