<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retain full audit history of every change between Available and Full,
     * including reason, optional notes, actor, timestamp, and duration marked Full.
     */
    public function up(): void
    {
        Schema::create('instructor_availability_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instructor_id')->constrained('instructors')->cascadeOnDelete();
            $table->string('previous_status', 20);
            $table->string('new_status', 20);
            $table->string('reason', 50)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at')->index();
            $table->unsignedBigInteger('duration_full_seconds')->nullable();
            $table->timestamps();

            $table->index(['instructor_id', 'changed_at'], 'iasl_instructor_changed_at_idx');
            $table->index(['new_status', 'changed_at'], 'iasl_new_status_changed_at_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('instructor_availability_status_logs');
    }
};
