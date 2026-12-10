<?php

namespace App\Models;

use App\Actions\Shared\LogActivityAction;
use App\Enums\BusinessType;
use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Enums\ItsaEnrolmentStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Storage;

class Instructor extends Model
{
    use HasFactory;

    /**
     * Number of steps in the mobile app onboarding slider.
     */
    public const APP_ONBOARDING_TOTAL_STEPS = 5;

    protected $fillable = [
        'user_id',
        'stripe_account_id',
        'onboarding_complete',
        'charges_enabled',
        'payouts_enabled',
        'app_onboarding_step',
        'app_onboarding_completed_at',
        'bio',
        'phone',
        'rating',
        'transmission_type',
        'status',
        'availability_status',
        'availability_status_reason',
        'availability_status_notes',
        'availability_status_changed_at',
        'pdi_status',
        'priority',
        'price_uplift_pence',
        'address',
        'postcode',
        'latitude',
        'longitude',
        'meta',
        'pin',
        'profile_picture_path',
        'business_type',
        'vat_registered',
        'vrn',
        'utr',
        'nino',
        'companies_house_number',
        'tax_profile_completed_at',
        'mtd_itsa_status',
        'mtd_itsa_status_checked_at',
    ];

    protected $hidden = [
        'calendar_feed_token',
    ];

    protected function casts(): array
    {
        return [
            'onboarding_complete' => 'boolean',
            'charges_enabled' => 'boolean',
            'payouts_enabled' => 'boolean',
            'app_onboarding_step' => 'integer',
            'app_onboarding_completed_at' => 'datetime',
            'priority' => 'boolean',
            'price_uplift_pence' => 'integer',
            'meta' => 'array',
            'business_type' => BusinessType::class,
            'vat_registered' => 'boolean',
            'nino' => 'encrypted',
            'tax_profile_completed_at' => 'datetime',
            'mtd_itsa_status' => ItsaEnrolmentStatus::class,
            'mtd_itsa_status_checked_at' => 'datetime',
            'merged_at' => 'datetime',
            'availability_status' => InstructorAvailabilityStatus::class,
            'availability_status_reason' => InstructorFullReason::class,
            'availability_status_changed_at' => 'datetime',
        ];
    }

    protected $appends = [
        'name',
        'first_name',
        'last_name',
        'avatar',
    ];

    protected static function booted(): void
    {
        static::creating(function (Instructor $instructor) {
            if (blank($instructor->pin)) {
                $instructor->pin = static::generateUniquePin();
            }
        });
    }

    /**
     * Generate a 6-digit numeric PIN not used by any instructor.
     * The unique index on instructors.pin is the backstop for concurrent creates.
     */
    public static function generateUniquePin(): string
    {
        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::query()->where('pin', $pin)->exists());

        return $pin;
    }

    /**
     * Get the user that owns this instructor profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The instructor account this retired profile was merged into.
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(Instructor::class, 'merged_into_instructor_id');
    }

    /**
     * The owner who merged this retired profile into another account.
     */
    public function mergedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merged_by_user_id');
    }

    /**
     * Get instructor's locations (postcode sectors).
     */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class);
    }

    /**
     * Get bespoke packages created by this instructor.
     */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    /**
     * Get instructor's calendars.
     */
    public function calendars(): HasMany
    {
        return $this->hasMany(Calendar::class);
    }

    /**
     * Get students assigned to this instructor.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Get orders assigned to this instructor.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get payouts received by this instructor.
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /**
     * Get lessons assigned to this instructor.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Get emergency contacts for this instructor.
     */
    public function contacts(): MorphMany
    {
        return $this->morphMany(Contact::class, 'contactable');
    }

    /**
     * Get notes for this instructor.
     */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'noteable');
    }

    /**
     * Get finance records for this instructor.
     */
    public function finances(): HasMany
    {
        return $this->hasMany(InstructorFinance::class);
    }

    /**
     * Get mileage log entries for this instructor.
     */
    public function mileageLogs(): HasMany
    {
        return $this->hasMany(MileageLog::class);
    }

    /**
     * Get vehicles owned by this instructor (active + disposed).
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * Year-end ZIP archives generated for this instructor.
     */
    public function yearEndArchives(): HasMany
    {
        return $this->hasMany(YearEndArchive::class);
    }

    /**
     * Get activity logs for this instructor.
     */
    public function activityLogs(): MorphMany
    {
        return $this->morphMany(ActivityLog::class, 'loggable');
    }

    /**
     * Get Full/Available status change history for this instructor.
     */
    public function availabilityStatusLogs(): HasMany
    {
        return $this->hasMany(InstructorAvailabilityStatusLog::class);
    }

    /**
     * Get this instructor's progress-tracker framework categories.
     */
    public function progressCategories(): HasMany
    {
        return $this->hasMany(ProgressCategory::class);
    }

    /**
     * Helper method to log activity.
     */
    public function logActivity(string $message, string $category, ?array $metadata = null, ?string $displayMessage = null): void
    {
        app(LogActivityAction::class)($this, $message, $category, $metadata, $displayMessage);
    }

    /**
     * Check if instructor has completed onboarding.
     */
    public function hasCompletedOnboarding(): bool
    {
        return $this->onboarding_complete && $this->stripe_account_id !== null;
    }

    /**
     * Check if the instructor's Stripe account is fully connected — the same
     * rule the instructor page header uses for its "Stripe Connected" badge.
     */
    public function isStripeConnected(): bool
    {
        return $this->stripe_account_id !== null
            && (bool) $this->onboarding_complete
            && (bool) $this->charges_enabled;
    }

    /**
     * Check if instructor has completed the mobile app onboarding slider.
     */
    public function hasCompletedAppOnboarding(): bool
    {
        return $this->app_onboarding_completed_at !== null;
    }

    /**
     * Check if instructor can receive platform transfers (lesson payouts).
     *
     * payouts_enabled correlates with Stripe's 'transfers' capability.
     * Without it, platform transfers to the connected account will be rejected.
     */
    public function canReceiveTransfers(): bool
    {
        return $this->payouts_enabled && $this->stripe_account_id !== null;
    }

    /**
     * Scope query to only include active instructors.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope query to instructors accepting new learners (not marked Full).
     */
    public function scopeAvailableForNewLearners($query)
    {
        return $query->where('availability_status', InstructorAvailabilityStatus::Available->value);
    }

    /**
     * Scope query to instructors marked as Full (temporarily deactivated for new learners).
     */
    public function scopeMarkedFull($query)
    {
        return $query->where('availability_status', InstructorAvailabilityStatus::Full->value);
    }

    /**
     * Whether this instructor is marked as Full (not accepting new learners from DRIVE).
     */
    public function isMarkedFull(): bool
    {
        return $this->availability_status === InstructorAvailabilityStatus::Full;
    }

    /**
     * Whether this instructor is accepting new learners from DRIVE.
     */
    public function isAvailableForNewLearners(): bool
    {
        return ! $this->isMarkedFull();
    }

    /**
     * Human-readable reason label when marked as Full.
     */
    public function availabilityReasonLabel(): ?string
    {
        if (! $this->isMarkedFull()) {
            return null;
        }

        return $this->availability_status_reason?->label() ?? InstructorFullReason::Full->label();
    }

    /**
     * Scope query to only include priority instructors.
     */
    public function scopePriority($query)
    {
        return $query->where('priority', true);
    }

    /**
     * Get instructor's first name.
     */
    protected function firstName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user->name ? explode(' ', $this->user->name)[0] : null,
        );
    }

    /**
     * Get instructor's last name.
     */
    protected function lastName(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user->name ? (explode(' ', $this->user->name)[1] ?? null) : null,
        );
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->user->name ? trim(explode(' ', $this->user->name)[0].' '.(explode(' ', $this->user->name)[1] ?? '')) : null,
        );
    }

    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->profile_picture_path) {
                    return Storage::disk('s3')->url($this->profile_picture_path);
                }

                return null;
            },
        );
    }

    /**
     * Get the profile picture URL (public S3 URL or null).
     */
    protected function profilePictureUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->profile_picture_path) {
                    return Storage::disk('s3')->url($this->profile_picture_path);
                }

                return null;
            },
        );
    }

    /**
     * Get instructor's experience from meta data.
     */
    protected function experience(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['experience'] ?? null
        );
    }

    /**
     * Get instructor's pass rate from meta data.
     */
    protected function passRate(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['pass_rate'] ?? null
        );
    }

    /**
     * Get instructor's total students from meta data.
     */
    protected function totalStudents(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['total_students'] ?? null
        );
    }

    /**
     * Get instructor's specialties from meta data.
     */
    protected function specialties(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['specialties'] ?? []
        );
    }

    /**
     * Get instructor's qualifications from meta data.
     */
    protected function qualifications(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['qualifications'] ?? []
        );
    }

    /**
     * Get instructor's languages from meta data.
     */
    protected function languages(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['languages'] ?? []
        );
    }

    /**
     * Get instructor's reviews count from meta data.
     */
    protected function reviews(): Attribute
    {
        return Attribute::make(
            get: fn () => data_get($this->meta, 'reviews')
        );
    }

    /**
     * Check if instructor is a top pick.
     */
    protected function isTopPick(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['is_top_pick'] ?? false
        );
    }

    /**
     * Get instructor's special offer from meta data.
     */
    protected function specialOffer(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['special_offer'] ?? null
        );
    }

    /**
     * Get instructor's transmissions from meta data.
     */
    protected function transmissions(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->meta['transmissions'] ?? []
        );
    }
}
