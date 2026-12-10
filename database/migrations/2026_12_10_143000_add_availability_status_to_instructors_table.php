<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add instructor-controlled Full/Available status columns to instructors.
     * Existing and new instructors default to 'available' (accepting new learners).
     */
    public function up(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            $table->string('availability_status', 20)->default('available')->after('status')->index();
            $table->string('availability_status_reason', 50)->nullable()->after('availability_status');
            $table->string('availability_status_notes', 500)->nullable()->after('availability_status_reason');
            $table->timestamp('availability_status_changed_at')->nullable()->after('availability_status_notes');
        });
    }

    public function down(): void
    {
        Schema::table('instructors', function (Blueprint $table) {
            $table->dropIndex(['availability_status']);
            $table->dropColumn([
                'availability_status',
                'availability_status_reason',
                'availability_status_notes',
                'availability_status_changed_at',
            ]);
        });
    }
};
