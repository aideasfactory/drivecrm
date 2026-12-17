<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gift credit applied to a pay-in-full order. The order's price is
     * unchanged; Stripe charges `total_price_pence - credit_applied_pence`.
     * Existing orders default to 0 (no credit).
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('credit_applied_pence')->default(0)->after('discount_pence');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('credit_applied_pence');
        });
    }
};
