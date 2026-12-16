<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where a learner's credit came from: a claimed voucher or credit added by
     * hand. Spending draws from the oldest lot first, so each voucher's
     * remaining value is always known.
     */
    public function up(): void
    {
        Schema::create('learner_credit_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learner_credit_account_id')->constrained('learner_credit_accounts');
            $table->string('source', 20);
            $table->foreignId('gift_voucher_id')->nullable()->unique()->constrained('gift_vouchers');
            $table->unsignedInteger('original_pence');
            $table->unsignedInteger('remaining_pence');
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamps();

            $table->index(['learner_credit_account_id', 'remaining_pence'], 'learner_credit_lots_account_remaining_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_credit_lots');
    }
};
