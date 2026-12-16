<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Credit applied to an order, per lot: set aside (reserved) while the
     * learner pays, then spent on confirmation or released if the payment
     * fails or the hold runs out. `restored_pence` is credit given back after
     * a cancellation with enough notice.
     */
    public function up(): void
    {
        Schema::create('learner_credit_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders');
            $table->foreignId('learner_credit_lot_id')->constrained('learner_credit_lots');
            $table->unsignedInteger('amount_pence');
            $table->unsignedInteger('restored_pence')->default(0);
            $table->string('status', 20)->index();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_credit_allocations');
    }
};
