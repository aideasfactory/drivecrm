<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstructorAvailabilityStatusLog extends Model
{
    protected $fillable = [
        'instructor_id',
        'previous_status',
        'new_status',
        'reason',
        'notes',
        'changed_by_user_id',
        'changed_at',
        'duration_full_seconds',
    ];

    protected function casts(): array
    {
        return [
            'previous_status' => InstructorAvailabilityStatus::class,
            'new_status' => InstructorAvailabilityStatus::class,
            'reason' => InstructorFullReason::class,
            'changed_at' => 'datetime',
            'duration_full_seconds' => 'integer',
        ];
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
