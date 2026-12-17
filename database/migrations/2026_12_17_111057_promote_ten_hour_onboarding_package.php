<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Data only: flag the Drive 10 hour package (5 lessons) shown at onboarding
 * step 3 as promoted, so it is shown first with the "Top Choice" ribbon.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->tenHourPackages()->update(['promoted' => true]);
    }

    public function down(): void
    {
        $this->tenHourPackages()->update(['promoted' => false]);
    }

    private function tenHourPackages(): Builder
    {
        return DB::table('packages')
            ->whereNull('instructor_id')
            ->where('active', true)
            ->where('visible_to_pupils', true)
            ->where('lessons_count', 5);
    }
};
