<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorStatus;
use App\Models\Instructor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GetInstructorListAction
{
    public const ONBOARDING_EMAIL_SENT = 'sent';

    public const ONBOARDING_EMAIL_NOT_SENT = 'not_sent';

    public const SIGNED_UP = 'signed_up';

    public const NOT_SIGNED_UP = 'not_signed_up';

    public const STRIPE_CONNECTED = 'connected';

    public const STRIPE_NOT_CONNECTED = 'not_connected';

    public const AVAILABILITY_ADDED = 'added';

    public const AVAILABILITY_NOT_ADDED = 'not_added';

    /** All three setup steps done. */
    public const SETUP_COMPLETE = 'complete';

    /** At least one setup step missing — the instructors to chase. */
    public const SETUP_INCOMPLETE = 'incomplete';

    public const LOW_AVAILABILITY = 'low';

    public const NOT_LOW_AVAILABILITY = 'not_low';

    public const NEEDS_LEADS = 'yes';

    public const DOES_NOT_NEED_LEADS = 'no';

    public function __construct(
        protected GetLowAvailabilitySettingsAction $getLowAvailabilitySettings,
        protected GetWeeklyAvailableSlotsAction $getWeeklyAvailableSlots,
        protected GetInstructorSlotAvailabilityAction $getInstructorSlotAvailability,
    ) {}

    /**
     * Build the instructors list rows with their setup status, optionally
     * narrowed by search and setup filters. Every filter must match. The
     * `setup` filter is the overall one: `incomplete` = missing any step.
     * Archived (deleted) instructors are never listed; ones scheduled for
     * deletion are, with `pending_deletion_on` set.
     *
     * Setup status mirrors the instructor page:
     * - Onboarding email sent: the user's `welcome_email_pending` flag is off.
     * - Signed up: User::hasCompletedSignUp() (set their own password). Shown
     *   alongside the steps but not part of `setup_complete`.
     * - Stripe connected: Instructor::isStripeConnected().
     * - Availability added: at least one open "Available" diary slot
     *   (CalendarItem::emptyAvailability) that starts in the future.
     *
     * Low availability (GetLowAvailabilitySettingsAction): an active,
     * Stripe-connected instructor with fewer than the minimum slots added
     * (open or booked) in any one of the next N weeks (GetWeeklyAvailableSlotsAction).
     *
     * @param  array{search?: ?string, setup?: ?string, onboarding_email?: ?string, signed_up?: ?string, stripe?: ?string, availability?: ?string, low_availability?: ?string, needs_leads?: ?string}  $filters
     * @return Collection<int, array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     connection_status: string,
     *     onboarding_email_sent: bool,
     *     onboarding_email_last_sent_at: ?string,
     *     signed_up: bool,
     *     stripe_connected: bool,
     *     availability_added: bool,
     *     setup_complete: bool,
     *     available_slots_by_week: list<int>,
     *     total_available_slots: int,
     *     low_availability: bool,
     *     open_slots_4_weeks: int,
     *     booked_slots_4_weeks: int,
     *     total_slots_4_weeks: int,
     *     open_slots_2_weeks: int,
     *     availability_rate: float,
     *     needs_leads: bool,
     *     pupils_count: int,
     *     last_sync: string
     * }>
     */
    public function __invoke(array $filters = []): Collection
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $lowAvailability = ($this->getLowAvailabilitySettings)();
        $weeklySlots = ($this->getWeeklyAvailableSlots)($lowAvailability['weeks']);
        $slotAvailability = ($this->getInstructorSlotAvailability)();
        $emptySlotAvailability = GetInstructorSlotAvailabilityAction::emptyMetrics();
        $noSlots = array_fill(0, $lowAvailability['weeks'], 0);

        $rows = Instructor::query()
            ->where('status', '!=', InstructorStatus::Archived->value)
            ->with(['user', 'user.accountDeletionRequests' => fn ($requests) => $requests->pending()])
            ->withCount('students')
            ->withExists(['calendars as has_future_availability' => fn (Builder $calendars) => $calendars
                ->whereDate('date', '>=', $today)
                ->whereHas('items', fn (Builder $items) => $items
                    ->emptyAvailability()
                    ->where(fn (Builder $query) => $query
                        ->whereDate('calendars.date', '>', $today)
                        ->orWhere('calendar_items.start_time', '>', $currentTime))),
            ])
            ->get()
            ->map(function (Instructor $instructor) use ($lowAvailability, $weeklySlots, $slotAvailability, $emptySlotAvailability, $noSlots): array {
                $stripeConnected = $instructor->isStripeConnected();
                $onboardingEmailSent = ! $instructor->user->welcome_email_pending;
                $availabilityAdded = (bool) $instructor->has_future_availability;
                $slotsByWeek = $weeklySlots[$instructor->id] ?? $noSlots;
                $availability = $slotAvailability[$instructor->id] ?? $emptySlotAvailability;
                $isActive = $instructor->status === InstructorStatus::Active->value;

                return [
                    'id' => $instructor->id,
                    'name' => $instructor->user->name,
                    'email' => $instructor->user->email,
                    'phone' => $instructor->phone,
                    'connection_status' => $stripeConnected ? 'connected' : 'not_connected',
                    'onboarding_email_sent' => $onboardingEmailSent,
                    'onboarding_email_last_sent_at' => $instructor->user->welcome_email_last_sent_at?->toIso8601String(),
                    'signed_up' => $instructor->user->hasCompletedSignUp(),
                    'stripe_connected' => $stripeConnected,
                    'availability_added' => $availabilityAdded,
                    'setup_complete' => $onboardingEmailSent && $stripeConnected && $availabilityAdded,
                    'available_slots_by_week' => $slotsByWeek,
                    'total_available_slots' => array_sum($slotsByWeek),
                    'low_availability' => $isActive
                        && ! $instructor->isMarkedFull()
                        && $stripeConnected
                        && min($slotsByWeek) < $lowAvailability['min_slots_per_week'],
                    'open_slots_4_weeks' => $availability['open_slots'],
                    'booked_slots_4_weeks' => $availability['booked_slots'],
                    'total_slots_4_weeks' => $availability['total_slots'],
                    'open_slots_2_weeks' => $availability['open_slots_next_2_weeks'],
                    'availability_rate' => $availability['availability_rate'],
                    'needs_leads' => $isActive && ! $instructor->isMarkedFull() && $availability['needs_leads'],
                    'availability_status' => ($instructor->availability_status ?? InstructorAvailabilityStatus::Available)->value,
                    'availability_status_reason' => $instructor->availability_status_reason?->value,
                    'availability_status_reason_label' => $instructor->availabilityReasonLabel(),
                    'availability_status_notes' => $instructor->availability_status_notes,
                    'availability_status_changed_at' => $instructor->availability_status_changed_at?->toIso8601String(),
                    'pupils_count' => (int) $instructor->students_count,
                    'last_sync' => $instructor->updated_at->diffForHumans(),
                    'pending_deletion_on' => $instructor->user->accountDeletionRequests->first()?->scheduled_for?->toDateString(),
                ];
            });

        return $this->applyFilters($rows, $filters)->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array{search?: ?string, setup?: ?string, onboarding_email?: ?string, signed_up?: ?string, stripe?: ?string, availability?: ?string, low_availability?: ?string, needs_leads?: ?string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function applyFilters(Collection $rows, array $filters): Collection
    {
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')));

        if ($search !== '') {
            $rows = $rows->filter(fn (array $row): bool => str_contains(mb_strtolower($row['name']), $search)
                || str_contains(mb_strtolower($row['email']), $search));
        }

        $statusFilters = [
            'setup_complete' => $this->expectedFlag($filters['setup'] ?? null, self::SETUP_COMPLETE, self::SETUP_INCOMPLETE),
            'onboarding_email_sent' => $this->expectedFlag($filters['onboarding_email'] ?? null, self::ONBOARDING_EMAIL_SENT, self::ONBOARDING_EMAIL_NOT_SENT),
            'signed_up' => $this->expectedFlag($filters['signed_up'] ?? null, self::SIGNED_UP, self::NOT_SIGNED_UP),
            'stripe_connected' => $this->expectedFlag($filters['stripe'] ?? null, self::STRIPE_CONNECTED, self::STRIPE_NOT_CONNECTED),
            'availability_added' => $this->expectedFlag($filters['availability'] ?? null, self::AVAILABILITY_ADDED, self::AVAILABILITY_NOT_ADDED),
            'low_availability' => $this->expectedFlag($filters['low_availability'] ?? null, self::LOW_AVAILABILITY, self::NOT_LOW_AVAILABILITY),
            'needs_leads' => $this->expectedFlag($filters['needs_leads'] ?? null, self::NEEDS_LEADS, self::DOES_NOT_NEED_LEADS),
        ];

        foreach ($statusFilters as $field => $expected) {
            if ($expected !== null) {
                $rows = $rows->filter(fn (array $row): bool => $row[$field] === $expected);
            }
        }

        $availabilityStatus = $filters['availability_status'] ?? null;
        if (in_array($availabilityStatus, InstructorAvailabilityStatus::values(), true)) {
            $rows = $rows->filter(fn (array $row): bool => $row['availability_status'] === $availabilityStatus);
        }

        return $rows;
    }

    private function expectedFlag(?string $value, string $yes, string $no): ?bool
    {
        return match ($value) {
            $yes => true,
            $no => false,
            default => null,
        };
    }
}
