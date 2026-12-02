<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_reports', function (Blueprint $t) {
            $t->id();
            $t->uuid('job_id');
            $t->unsignedBigInteger('actor');
            $t->string('message');
            $t->string('status')->default('Open');
            $t->string('reply')->nullable();
            $t->string('reviewer')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_reports');
    }
};
