<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A paid gift voucher. Created once per Stripe Checkout session: the
     * unique purchase id and session id make creation idempotent however many
     * times Stripe (or the success page) confirms the payment.
     */
    public function up(): void
    {
        Schema::create('gift_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('gift_voucher_purchase_id')->unique()->constrained('gift_voucher_purchases');
            $table->char('code', 8)->unique();
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('remaining_pence');
            $table->unsignedInteger('refunded_pence')->default(0);
            $table->string('status', 20)->default('unclaimed')->index();
            $table->string('stripe_checkout_session_id')->unique();
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->foreignId('claimed_by_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestamp('voucher_emailed_at')->nullable();
            $table->timestamp('receipt_emailed_at')->nullable();
            $table->timestamp('purchased_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_vouchers');
    }
};
