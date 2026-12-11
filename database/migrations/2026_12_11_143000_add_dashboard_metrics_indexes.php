<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add covering date indexes for the dashboard date-range metrics queries
     * so longer custom ranges stay fast without full-table scans.
     */
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->index('created_at', 'enquiries_created_at_index');
        });

        Schema::table('lesson_payments', function (Blueprint $table): void {
            $table->index(['status', 'paid_at'], 'lesson_payments_status_paid_at_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['payment_mode', 'created_at'], 'orders_payment_mode_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropIndex('enquiries_created_at_index');
        });

        Schema::table('lesson_payments', function (Blueprint $table): void {
            $table->dropIndex('lesson_payments_status_paid_at_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_payment_mode_created_at_index');
        });
    }
};
