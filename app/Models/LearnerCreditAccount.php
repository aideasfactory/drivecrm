<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearnerCreditAccount extends Model
{
    protected $fillable = [
        'student_id',
        'available_pence',
        'reserved_pence',
    ];

    /**
     * @var array<string, int>
     */
    protected $attributes = [
        'available_pence' => 0,
        'reserved_pence' => 0,
    ];

    protected function casts(): array
    {
        return [
            'available_pence' => 'integer',
            'reserved_pence' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function lots(): HasMany
    {
        return $this->hasMany(LearnerCreditLot::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LearnerCreditEntry::class);
    }
}
