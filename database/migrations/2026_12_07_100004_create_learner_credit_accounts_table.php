<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One credit balance per learner. `available_pence` can be spent;
     * `reserved_pence` is set aside for checkouts awaiting payment. The row is
     * locked for every change so credit can never be spent twice.
     */
    public function up(): void
    {
        Schema::create('learner_credit_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->unique()->constrained('students');
            $table->unsignedInteger('available_pence')->default(0);
            $table->unsignedInteger('reserved_pence')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_credit_accounts');
    }
};
