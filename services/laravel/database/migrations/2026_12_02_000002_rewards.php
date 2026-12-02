<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operators', function (Blueprint $t) {
            $t->string('referral_code')->nullable()->unique();
            $t->unsignedBigInteger('referred_by')->nullable();
        });
        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->integer('target');
            $t->integer('reward');
            $t->timestamp('starts');
            $t->timestamp('ends');
            $t->string('actor');
            $t->timestamp('created_at');
        });
        Schema::create('referral_progress', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('campaign');
            $t->unsignedBigInteger('referrer');
            $t->unsignedBigInteger('participant');
            $t->uuid('job');
            $t->timestamp('created_at');
            $t->unique(['campaign', 'participant', 'job']);
        });
        Schema::create('reward_ledger', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('campaign');
            $t->unsignedBigInteger('referrer');
            $t->unsignedBigInteger('participant');
            $t->integer('amount');
            $t->timestamp('created_at');
            $t->unique(['campaign', 'participant']);
        });
    }

    public function down(): void
    {
        foreach (['reward_ledger', 'referral_progress', 'campaigns'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('operators', function (Blueprint $t) {
            $t->dropColumn(['referred_by', 'referral_code']);
        });
    }
};
