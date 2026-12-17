<?php

declare(strict_types=1);

namespace App\Actions\Instructor;

use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorStatus;
use App\Models\Calendar;
use App\Models\Instructor;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator as LengthAwarePaginatorContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class GetInstructorListAction
{
    public const PER_PAGE = 20;

    /**
     * @var list<string>
     */
    public const SORT_DIRECTIONS = ['asc', 'desc'];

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

        $rows = $this->withRowData(
            Instructor::query()->where('status', '!=', InstructorStatus::Archived->value),
            $today,
            $currentTime,
        )
            ->get()
            ->map(fn (Instructor $instructor): array => $this->formatRow(
                $instructor,
                $lowAvailability,
                $weeklySlots[$instructor->id] ?? $noSlots,
                $slotAvailability[$instructor->id] ?? $emptySlotAvailability,
            ));

        return $this->applyFilters($rows, $filters)->values();
    }

    /**
     * Paginated instructors list for the admin Instructors page.
     *
     * Pushes all non-slot filters into SQL and loads relations/slot metrics
     * only for the instructors on the current page. When a slot-metric filter
     * (`low_availability`, `needs_leads`) or slot-metric sort (`sort_slots`,
     * `sort_availability`) is active, evaluates lightweight candidate IDs first
     * and hydrates only the current page's rows.
     *
     * @param  array{
     *     search?: ?string,
     *     setup?: ?string,
     *     onboarding_email?: ?string,
     *     signed_up?: ?string,
     *     stripe?: ?string,
     *     availability?: ?string,
     *     low_availability?: ?string,
     *     needs_leads?: ?string,
     *     availability_status?: ?string,
     *     sort_slots?: ?string,
     *     sort_availability?: ?string
     * }  $filters
     * @return LengthAwarePaginatorContract<int, array<string, mixed>>
     */
    public function paginate(array $filters = [], int $perPage = self::PER_PAGE): LengthAwarePaginatorContract
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');
        $lowAvailability = ($this->getLowAvailabilitySettings)();
        $emptySlotAvailability = GetInstructorSlotAvailabilityAction::emptyMetrics();
        $noSlots = array_fill(0, $lowAvailability['weeks'], 0);

        $baseQuery = $this->filteredBaseQuery($filters, $today, $currentTime);

        $lowAvailabilityFilter = $this->expectedFlag($filters['low_availability'] ?? null, self::LOW_AVAILABILITY, self::NOT_LOW_AVAILABILITY);
        $needsLeadsFilter = $this->expectedFlag($filters['needs_leads'] ?? null, self::NEEDS_LEADS, self::DOES_NOT_NEED_LEADS);
        $sortAvailability = in_array($filters['sort_availability'] ?? null, self::SORT_DIRECTIONS, true)
            ? (string) $filters['sort_availability']
            : null;
        $sortSlots = $sortAvailability === null && in_array($filters['sort_slots'] ?? null, self::SORT_DIRECTIONS, true)
            ? (string) $filters['sort_slots']
            : null;

        $needsSlotFilteringOrSorting = $lowAvailabilityFilter !== null
            || $needsLeadsFilter !== null
            || $sortAvailability !== null
            || $sortSlots !== null;

        if (! $needsSlotFilteringOrSorting) {
            /** @var LengthAwarePaginator<int, Instructor> $paginator */
            $paginator = $this->withRowData($baseQuery, $today, $currentTime)
                ->orderBy('instructors.id')
                ->paginate($perPage)
                ->withQueryString();

            $pageIds = $paginator->getCollection()->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
            $weeklySlots = ($this->getWeeklyAvailableSlots)($lowAvailability['weeks'], $pageIds);
            $slotAvailability = ($this->getInstructorSlotAvailability)(null, $pageIds);

            $paginator->setCollection(
                $paginator->getCollection()->map(fn (Instructor $instructor): array => $this->formatRow(
                    $instructor,
                    $lowAvailability,
                    $weeklySlots[$instructor->id] ?? $noSlots,
                    $slotAvailability[$instructor->id] ?? $emptySlotAvailability,
                )),
            );

            return $paginator;
        }

        $candidates = $baseQuery
            ->orderBy('instructors.id')
            ->get([
                'instructors.id',
                'instructors.status',
                'instructors.availability_status',
                'instructors.stripe_account_id',
                'instructors.onboarding_complete',
                'instructors.charges_enabled',
            ]);

        $candidateIds = $candidates->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();

        $weeklySlots = ($lowAvailabilityFilter !== null || $sortSlots !== null)
            ? ($this->getWeeklyAvailableSlots)($lowAvailability['weeks'], $candidateIds)
            : null;

        $slotAvailability = ($needsLeadsFilter !== null || $sortAvailability !== null)
            ? ($this->getInstructorSlotAvailability)(null, $candidateIds)
            : null;

        $scored = $candidates
            ->filter(function (Instructor $instructor) use (
                $lowAvailabilityFilter,
                $needsLeadsFilter,
                $lowAvailability,
                $weeklySlots,
                $slotAvailability,
                $noSlots,
                $emptySlotAvailability,
            ): bool {
                $isActive = $instructor->status === InstructorStatus::Active->value;

                if ($lowAvailabilityFilter !== null) {
                    $slotsByWeek = $weeklySlots[$instructor->id] ?? $noSlots;
                    $isLow = $isActive
                        && ! $instructor->isMarkedFull()
                        && $instructor->isStripeConnected()
                        && min($slotsByWeek) < $lowAvailability['min_slots_per_week'];

                    if ($isLow !== $lowAvailabilityFilter) {
                        return false;
                    }
                }

                if ($needsLeadsFilter !== null) {
                    $availability = $slotAvailability[$instructor->id] ?? $emptySlotAvailability;
                    $needsLeads = $isActive && ! $instructor->isMarkedFull() && $availability['needs_leads'];

                    if ($needsLeads !== $needsLeadsFilter) {
                        return false;
                    }
                }

                return true;
            })
            ->values();

        if ($sortAvailability !== null) {
            $direction = $sortAvailability === 'asc' ? 1 : -1;

            $scored = $scored->sort(function (Instructor $a, Instructor $b) use (
                $sortAvailability,
                $direction,
                $slotAvailability,
                $emptySlotAvailability,
            ): int {
                $aAvail = $slotAvailability[$a->id] ?? $emptySlotAvailability;
                $bAvail = $slotAvailability[$b->id] ?? $emptySlotAvailability;

                if ($sortAvailability === 'desc') {
                    $aNeedsLeads = $a->status === InstructorStatus::Active->value && ! $a->isMarkedFull() && $aAvail['needs_leads'];
                    $bNeedsLeads = $b->status === InstructorStatus::Active->value && ! $b->isMarkedFull() && $bAvail['needs_leads'];

                    if ($aNeedsLeads !== $bNeedsLeads) {
                        return $aNeedsLeads ? -1 : 1;
                    }
                }

                $rateDiff = ($aAvail['availability_rate'] <=> $bAvail['availability_rate']) * $direction;
                if ($rateDiff !== 0) {
                    return $rateDiff;
                }

                $openDiff = ($aAvail['open_slots'] <=> $bAvail['open_slots']) * $direction;
                if ($openDiff !== 0) {
                    return $openDiff;
                }

                return $a->id <=> $b->id;
            })->values();
        } elseif ($sortSlots !== null) {
            $direction = $sortSlots === 'asc' ? 1 : -1;

            $scored = $scored->sort(function (Instructor $a, Instructor $b) use (
                $direction,
                $weeklySlots,
                $noSlots,
            ): int {
                $aTotal = array_sum($weeklySlots[$a->id] ?? $noSlots);
                $bTotal = array_sum($weeklySlots[$b->id] ?? $noSlots);

                $slotsDiff = ($aTotal <=> $bTotal) * $direction;
                if ($slotsDiff !== 0) {
                    return $slotsDiff;
                }

                return $a->id <=> $b->id;
            })->values();
        }

        $page = LengthAwarePaginator::resolveCurrentPage();
        $total = $scored->count();
        $pageIds = $scored->forPage($page, $perPage)->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();

        $rows = collect();

        if ($pageIds !== []) {
            $hydrated = $this->withRowData(
                Instructor::query()->whereIn('instructors.id', $pageIds),
                $today,
                $currentTime,
            )
                ->get()
                ->keyBy('id');

            $pageWeeklySlots = $weeklySlots ?? ($this->getWeeklyAvailableSlots)($lowAvailability['weeks'], $pageIds);
            $pageSlotAvailability = $slotAvailability ?? ($this->getInstructorSlotAvailability)(null, $pageIds);

            $rows = collect($pageIds)
                ->map(function (int $id) use (
                    $hydrated,
                    $lowAvailability,
                    $pageWeeklySlots,
                    $pageSlotAvailability,
                    $noSlots,
                    $emptySlotAvailability,
                ): ?array {
                    $instructor = $hydrated->get($id);

                    if (! $instructor instanceof Instructor) {
                        return null;
                    }

                    return $this->formatRow(
                        $instructor,
                        $lowAvailability,
                        $pageWeeklySlots[$instructor->id] ?? $noSlots,
                        $pageSlotAvailability[$instructor->id] ?? $emptySlotAvailability,
                    );
                })
                ->filter()
                ->values();
        }

        return (new LengthAwarePaginator(
            $rows,
            $total,
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()],
        ))->withQueryString();
    }

    /**
     * @param  Builder<Instructor>  $query
     * @return Builder<Instructor>
     */
    private function withRowData(Builder $query, string $today, string $currentTime): Builder
    {
        return $query
            ->with(['user', 'user.accountDeletionRequests' => fn ($requests) => $requests->pending()])
            ->withCount('students')
            ->withExists(['calendars as has_future_availability' => $this->futureAvailabilityConstraint($today, $currentTime)]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Instructor>
     */
    private function filteredBaseQuery(array $filters, string $today, string $currentTime): Builder
    {
        $query = Instructor::query()
            ->where('instructors.status', '!=', InstructorStatus::Archived->value);

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $like = '%'.addcslashes($search, '%_\\').'%';

            $query->whereHas('user', fn (Builder $user) => $user->where(fn (Builder $inner) => $inner
                ->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)));
        }

        $onboardingEmail = $this->expectedFlag($filters['onboarding_email'] ?? null, self::ONBOARDING_EMAIL_SENT, self::ONBOARDING_EMAIL_NOT_SENT);
        if ($onboardingEmail !== null) {
            $query->whereHas('user', fn (Builder $user) => $user->where('welcome_email_pending', ! $onboardingEmail));
        }

        $signedUp = $this->expectedFlag($filters['signed_up'] ?? null, self::SIGNED_UP, self::NOT_SIGNED_UP);
        if ($signedUp !== null) {
            $query->whereHas('user', fn (Builder $user) => $user->where('password_change_required', ! $signedUp));
        }

        $stripe = $this->expectedFlag($filters['stripe'] ?? null, self::STRIPE_CONNECTED, self::STRIPE_NOT_CONNECTED);
        if ($stripe === true) {
            $this->applyStripeConnected($query);
        } elseif ($stripe === false) {
            $this->applyStripeNotConnected($query);
        }

        $futureAvailability = $this->futureAvailabilityConstraint($today, $currentTime);

        $availability = $this->expectedFlag($filters['availability'] ?? null, self::AVAILABILITY_ADDED, self::AVAILABILITY_NOT_ADDED);
        if ($availability === true) {
            $query->whereHas('calendars', $futureAvailability);
        } elseif ($availability === false) {
            $query->whereDoesntHave('calendars', $futureAvailability);
        }

        $setup = $this->expectedFlag($filters['setup'] ?? null, self::SETUP_COMPLETE, self::SETUP_INCOMPLETE);
        if ($setup === true) {
            $query->whereHas('user', fn (Builder $user) => $user->where('welcome_email_pending', false));
            $this->applyStripeConnected($query);
            $query->whereHas('calendars', $futureAvailability);
        } elseif ($setup === false) {
            $query->where(function (Builder $incomplete) use ($futureAvailability): void {
                $incomplete
                    ->whereHas('user', fn (Builder $user) => $user->where('welcome_email_pending', true))
                    ->orWhereNull('instructors.stripe_account_id')
                    ->orWhere('instructors.onboarding_complete', false)
                    ->orWhere('instructors.charges_enabled', false)
                    ->orWhereDoesntHave('calendars', $futureAvailability);
            });
        }

        $availabilityStatus = $filters['availability_status'] ?? null;
        if ($availabilityStatus === InstructorAvailabilityStatus::Full->value) {
            $query->where('instructors.availability_status', InstructorAvailabilityStatus::Full->value);
        } elseif ($availabilityStatus === InstructorAvailabilityStatus::Available->value) {
            $query->where(fn (Builder $inner) => $inner
                ->where('instructors.availability_status', InstructorAvailabilityStatus::Available->value)
                ->orWhereNull('instructors.availability_status'));
        }

        return $query;
    }

    /**
     * @param  Builder<Instructor>  $query
     */
    private function applyStripeConnected(Builder $query): void
    {
        $query->whereNotNull('instructors.stripe_account_id')
            ->where('instructors.onboarding_complete', true)
            ->where('instructors.charges_enabled', true);
    }

    /**
     * @param  Builder<Instructor>  $query
     */
    private function applyStripeNotConnected(Builder $query): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->whereNull('instructors.stripe_account_id')
            ->orWhere('instructors.onboarding_complete', false)
            ->orWhere('instructors.charges_enabled', false));
    }

    /**
     * @return \Closure(Builder<Calendar>): void
     */
    private function futureAvailabilityConstraint(string $today, string $currentTime): \Closure
    {
        return fn (Builder $calendars) => $calendars
            ->whereDate('date', '>=', $today)
            ->whereHas('items', fn (Builder $items) => $items
                ->emptyAvailability()
                ->where(fn (Builder $query) => $query
                    ->whereDate('calendars.date', '>', $today)
                    ->orWhere('calendar_items.start_time', '>', $currentTime)));
    }

    /**
     * @param  array{weeks: int, min_slots_per_week: int}  $lowAvailability
     * @param  list<int>  $slotsByWeek
     * @param  array{
     *     open_slots: int,
     *     booked_slots: int,
     *     total_slots: int,
     *     availability_rate: float,
     *     open_slots_next_2_weeks: int,
     *     needs_leads: bool
     * }  $availability
     * @return array<string, mixed>
     */
    private function formatRow(
        Instructor $instructor,
        array $lowAvailability,
        array $slotsByWeek,
        array $availability,
    ): array {
        $stripeConnected = $instructor->isStripeConnected();
        $onboardingEmailSent = ! $instructor->user->welcome_email_pending;
        $availabilityAdded = (bool) $instructor->has_future_availability;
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
