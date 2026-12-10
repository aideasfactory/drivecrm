<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit trail for each voucher: purchase, emails and resends, claim,
     * cancellation and refunds (who or what, when, how much and why).
     */
    public function up(): void
    {
        Schema::create('gift_voucher_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_voucher_id')->constrained('gift_vouchers')->cascadeOnDelete();
            $table->string('type', 40)->index();
            $table->unsignedInteger('amount_pence')->nullable();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_source', 20);
            $table->string('reason', 500)->nullable();
            $table->string('stripe_reference')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['gift_voucher_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_voucher_events');
    }
};
