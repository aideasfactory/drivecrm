<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ledger of every change to a learner's credit: claimed, added by hand,
     * set aside, released, spent, restored, removed by a voucher cancellation
     * or refund. Records who or what made it, the amount, the reason and the
     * balance afterwards.
     */
    public function up(): void
    {
        Schema::create('learner_credit_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_credit_account_id')->constrained('learner_credit_accounts');
            $table->string('type', 30)->index();
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('available_after_pence');
            $table->unsignedInteger('reserved_after_pence');
            $table->foreignId('gift_voucher_id')->nullable()->constrained('gift_vouchers')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_source', 20);
            $table->string('reason', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['learner_credit_account_id', 'created_at'], 'learner_credit_entries_account_created_index');
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_credit_entries');
    }
};
