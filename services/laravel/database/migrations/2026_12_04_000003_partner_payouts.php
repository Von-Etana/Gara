<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partner_payout_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->unique();
            $t->string('bank_name', 100);
            $t->string('account_name', 120);
            $t->text('account_number_encrypted');
            $t->timestamps();
        });

        Schema::create('partner_withdrawal_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('operator_id')->index();
            $t->string('role', 32);
            $t->unsignedInteger('amount');
            $t->string('currency', 8)->default('NGN');
            $t->string('status', 24)->default('Pending review')->index();
            $t->string('bank_name', 100);
            $t->string('account_name', 120);
            $t->string('account_number_last4', 4);
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 240)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_withdrawal_requests');
        Schema::dropIfExists('partner_payout_accounts');
    }
};
