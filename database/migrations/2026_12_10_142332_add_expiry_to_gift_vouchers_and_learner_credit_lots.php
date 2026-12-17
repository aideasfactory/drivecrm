<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gift vouchers and learner credit expire 12 months after purchase
     * (claimed credit keeps its voucher's end date; credit added by hand gets
     * 12 months from the day it was added). A null `expires_at` means the
     * credit never expires (only rows created before this migration).
     */
    public function up(): void
    {
        Schema::table('gift_vouchers', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('purchased_at')->index();
            $table->timestamp('expired_at')->nullable()->after('expires_at');
            $table->unsignedInteger('expired_pence')->default(0)->after('refunded_pence');
        });

        Schema::table('learner_credit_lots', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->after('reason');
            $table->index(['learner_credit_account_id', 'expires_at'], 'learner_credit_lots_account_expires_index');
        });
    }

    public function down(): void
    {
        Schema::table('learner_credit_lots', function (Blueprint $table) {
            $table->dropIndex('learner_credit_lots_account_expires_index');
            $table->dropColumn('expires_at');
        });

        Schema::table('gift_vouchers', function (Blueprint $table) {
            $table->dropIndex(['expires_at']);
            $table->dropColumn(['expires_at', 'expired_at', 'expired_pence']);
        });
    }
};
