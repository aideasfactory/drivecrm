<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A gift voucher checkout attempt from the public voucher page. No voucher
     * (or code) exists until Stripe confirms the payment.
     */
    public function up(): void
    {
        Schema::create('gift_voucher_purchases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('amount_pence');
            $table->string('stripe_price_id');
            $table->string('buyer_name', 120);
            $table->string('buyer_email');
            $table->boolean('send_as_gift')->default(false);
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_email')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_voucher_purchases');
    }
};
