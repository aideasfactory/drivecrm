<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Calendar\MoveLessonAndFutureSiblingsAction;
use App\Actions\Instructor\CountInstructorPupilsByStatusAction;
use App\Actions\Instructor\GetInstructorListAction;
use App\Actions\Instructor\GetLowAvailabilitySettingsAction;
use App\Actions\Instructor\UpdateInstructorAvailabilityStatusAction;
use App\Actions\Shared\AdminResetPasswordAction;
use App\Actions\Shared\Contact\CreateContactAction;
use App\Actions\Shared\Contact\DeleteContactAction;
use App\Actions\Shared\Contact\SetPrimaryContactAction;
use App\Actions\Shared\Contact\UpdateContactAction;
use App\Actions\Shared\LogActivityAction;
use App\Enums\BusinessType;
use App\Enums\InstructorAvailabilityStatus;
use App\Enums\InstructorFullReason;
use App\Enums\InstructorStatus;
use App\Enums\LessonCancellationReason;
use App\Enums\OrderSource;
use App\Enums\PdiStatus;
use App\Enums\RecurrencePattern;
use App\Enums\TransmissionType;
use App\Enums\VehicleMethod;
use App\Exceptions\MissingStripeConnectAccountException;
use App\Http\Controllers\Hmrc\Archive\ArchiveController;
use App\Http\Controllers\Hmrc\Itsa\ItsaController;
use App\Http\Controllers\Hmrc\Vat\VatController;
use App\Http\Controllers\Hmrc\Vehicles\VehicleController;
use App\Http\Requests\AdminResetPasswordRequest;
use App\Http\Requests\BankLessonsRequest;
use App\Http\Requests\ExportInstructorsRequest;
use App\Http\Requests\FillAvailableSlotsRequest;
use App\Http\Requests\FilterInstructorsRequest;
use App\Http\Requests\ImportInstructorsCsvRequest;
use App\Http\Requests\ImportLocationsCsvRequest;
use App\Http\Requests\MarkPayoutPaidRequest;
use App\Http\Requests\StoreCalendarItemRequest;
use App\Http\Requests\StoreInstructorRequest;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\StoreSlotOfferRequest;
use App\Http\Requests\UpdateCalendarItemRequest;
use App\Http\Requests\UpdateInstructorAvailabilityStatusRequest;
use App\Http\Requests\UpdateInstructorPriceUpliftRequest;
use App\Http\Requests\UpdateInstructorRequest;
use App\Http\Requests\UpdateTravelTimeRequest;
use App\Models\CalendarItem;
use App\Models\Contact;
use App\Models\Instructor;
use App\Models\InstructorFinance;
use App\Models\Lesson;
use App\Models\Location;
use App\Models\MileageLog;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payout;
use App\Models\Student;
use App\Models\User;
use App\Services\HmrcService;
use App\Services\InstructorCalendarService;
use App\Services\InstructorService;
use App\Services\OrderService;
use App\Services\PriceUpliftService;
use App\Services\SlotOfferService;
use App\Services\StripeService;
use App\Support\StripeTransferFailure;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InstructorController extends Controller
{
    public function __construct(
        protected InstructorService $instructorService,
        protected OrderService $orderService,
        protected StripeService $stripeService,
        protected HmrcService $hmrc,
        protected MoveLessonAndFutureSiblingsAction $moveLessonAndFutureSiblings,
        protected PriceUpliftService $priceUpliftService,
        protected SlotOfferService $slotOfferService,
        protected GetInstructorListAction $getInstructorList,
        protected InstructorCalendarService $calendarService,
        protected GetLowAvailabilitySettingsAction $getLowAvailabilitySettings,
    ) {}

    /**
     * Display the instructors index page.
     */
    public function index(FilterInstructorsRequest $request): Response
    {
        $filters = $request->filters();
        $instructors = $this->getInstructorList->paginate($filters);

        return Inertia::render('Instructors/Index', [
            'instructors' => $instructors->items(),
            'pagination' => [
                'current_page' => $instructors->currentPage(),
                'last_page' => $instructors->lastPage(),
                'total' => $instructors->total(),
                'from' => $instructors->firstItem(),
                'to' => $instructors->lastItem(),
                'prev_page_url' => $instructors->previousPageUrl(),
                'next_page_url' => $instructors->nextPageUrl(),
            ],
            'filters' => $filters,
            'formOptions' => $this->instructorFormOptions(),
            'lowAvailability' => ($this->getLowAvailabilitySettings)(),
        ]);
    }

    /**
     * Download the instructors list as CSV, applying the same search and
     * setup filters as the list page (owners/admins only).
     */
    public function exportCsv(ExportInstructorsRequest $request): StreamedResponse
    {
        $instructors = ($this->getInstructorList)($request->validated());

        return response()->streamDownload(function () use ($instructors): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Name',
                'Email',
                'Mobile',
                'Availability Status',
                'Full Reason',
                'Onboarding email sent',
                'Signed up',
                'Stripe connected',
                'Availability added',
                'Slots added',
                'Low availability',
                'Availability % (4 wks)',
                'Open slots (4 wks)',
                'Booked slots (4 wks)',
                'Open slots (2 wks)',
                'Needs leads',
            ]);

            foreach ($instructors as $instructor) {
                fputcsv($handle, [
                    $instructor['name'],
                    $instructor['email'],
                    $instructor['phone'] ?? '',
                    $instructor['availability_status'] === InstructorAvailabilityStatus::Full->value ? 'Full' : 'Available',
                    $instructor['availability_status_reason_label'] ?? '',
                    $instructor['onboarding_email_sent'] ? 'Y' : 'N',
                    $instructor['signed_up'] ? 'Y' : 'N',
                    $instructor['stripe_connected'] ? 'Y' : 'N',
                    $instructor['availability_added'] ? 'Y' : 'N',
                    $instructor['total_available_slots'],
                    $instructor['low_availability'] ? 'Y' : 'N',
                    $instructor['availability_rate'],
                    $instructor['open_slots_4_weeks'],
                    $instructor['booked_slots_4_weeks'],
                    $instructor['open_slots_2_weeks'],
                    $instructor['needs_leads'] ? 'Y' : 'N',
                ]);
            }

            fclose($handle);
        }, 'instructors-'.Carbon::now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Structured-select options used by the AddInstructorSheet. Kept in a
     * single helper so `index` and `show` stay in sync.
     *
     * @return array<string, array<int, array{value: string, label: string}>>
     */
    private function instructorFormOptions(): array
    {
        return [
            'status' => InstructorStatus::options(),
            'pdi_status' => PdiStatus::options(),
            'transmission_type' => TransmissionType::options(),
            'availability_full_reasons' => InstructorFullReason::options(),
        ];
    }

    /**
     * Display a specific instructor.
     */
    public function show(Instructor $instructor): Response
    {
        $instructor->load('user', 'locations');

        // Calculate statistics
        $stats = [
            ...(new CountInstructorPupilsByStatusAction)($instructor),
            'open_enquiries' => 0, // TODO: Implement enquiries tracking
        ];

        // Calculate booking hours across a rolling four-week window:
        // current week + next three weeks. Buckets are built up-front, then
        // a single lesson query is dropped into them in PHP — one DB
        // round-trip instead of four.
        $weekBuckets = [];
        for ($offset = 0; $offset < 4; $offset++) {
            $anchor = Carbon::now()->addWeeks($offset);
            $start = $anchor->copy()->startOfWeek();
            $end = $anchor->copy()->endOfWeek();

            $weekBuckets[] = [
                'label' => $offset === 0 ? 'Current Week' : 'Week of '.$start->format('j M'),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'hours' => 0.0,
            ];
        }

        $windowStart = $weekBuckets[0]['start_date'];
        $windowEnd = $weekBuckets[count($weekBuckets) - 1]['end_date'];

        $lessons = Lesson::where('instructor_id', $instructor->id)
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->whereBetween('date', [$windowStart, $windowEnd])
            ->whereNotNull('start_time')
            ->whereNotNull('end_time')
            ->get();

        foreach ($lessons as $lesson) {
            $lessonDate = Carbon::parse($lesson->date)->toDateString();
            $lessonHours = Carbon::parse($lesson->start_time)->diffInMinutes(Carbon::parse($lesson->end_time)) / 60;

            foreach ($weekBuckets as $index => $bucket) {
                if ($lessonDate >= $bucket['start_date'] && $lessonDate <= $bucket['end_date']) {
                    $weekBuckets[$index]['hours'] += $lessonHours;
                    break;
                }
            }
        }

        $bookingHours = [
            'weeks' => array_map(
                fn (array $bucket) => [
                    ...$bucket,
                    'hours' => round($bucket['hours'], 1),
                ],
                $weekBuckets,
            ),
        ];

        // Get locations
        $locations = $this->instructorService->getLocations($instructor);

        $tab = (string) request()->query('tab', 'schedule');
        $service = (string) request()->query('service', '');

        $hmrc = null;
        $hmrcService = null;
        if ($tab === 'hmrc') {
            $hmrc = [
                'environment' => (string) config('hmrc.environment', 'sandbox'),
                'connection' => $this->hmrc->connectionStatusFor($instructor->user),
                'helloWorldResponse' => request()->session()->get('hmrc_hello_world'),
                'taxProfile' => $this->hmrc->getTaxProfile($instructor),
                'applicability' => $this->hmrc->getMtdApplicability($instructor),
                'businessTypes' => array_map(
                    fn (BusinessType $type) => ['value' => $type->value, 'label' => $type->label()],
                    BusinessType::cases(),
                ),
                'methodOptions' => array_map(
                    fn (VehicleMethod $method) => ['value' => $method->value, 'label' => $method->label()],
                    VehicleMethod::cases(),
                ),
            ];

            // When ?service=X is set, load the same data the standalone HMRC
            // page would render — so the HMRC tab can embed the panel inline.
            // For ITSA, ?business=X&period=Y additionally selects the period
            // detail view instead of the index.
            if ($service !== '') {
                $businessId = (string) request()->query('business', '');
                $periodKey = (string) request()->query('period', '');
                $isPeriodView = $service === 'itsa' && $businessId !== '' && $periodKey !== '';

                $hmrcService = [
                    'name' => $service,
                    'view' => $isPeriodView ? 'period' : 'index',
                    'data' => $isPeriodView
                        ? app(ItsaController::class)->periodData(request(), $businessId, $periodKey)
                        : $this->resolveHmrcServiceData($service, request()),
                ];
            }
        }

        // Booking-landing instructors (manual / automatic / both, per env vars
        // BOOKING_INSTRUCTOR_*_ID) show full admin UI even before Stripe is connected so
        // the team can manage their schedule. Payouts and sign-offs still honour the real
        // `onboarding_complete` flag — only the Show-page tabs gate is relaxed.
        $bookingInstructorIds = array_filter(
            array_map('intval', (array) config('booking.instructor_ids', [])),
            fn (int $id) => $id > 0,
        );
        $displayOnboardingComplete = $instructor->onboarding_complete
            || in_array((int) $instructor->id, $bookingInstructorIds, true);

        $pendingDeletion = $this->instructorService->getPendingInstructorDeletion($instructor);

        return Inertia::render('Instructors/Show', [
            'instructor' => [
                'id' => $instructor->id,
                'name' => $instructor->user->name,
                'email' => $instructor->user->email,
                'pin' => $instructor->pin,
                'onboarding_complete' => $displayOnboardingComplete,
                'charges_enabled' => $instructor->charges_enabled,
                'payouts_enabled' => $instructor->payouts_enabled,
                'phone' => $instructor->phone,
                'postcode' => $instructor->postcode,
                'address' => $instructor->address,
                'bio' => $instructor->bio,
                'rating' => $instructor->rating,
                'transmission_type' => $instructor->transmission_type,
                'status' => $instructor->status,
                'availability_status' => ($instructor->availability_status ?? InstructorAvailabilityStatus::Available)->value,
                'availability_status_reason' => $instructor->availability_status_reason?->value,
                'availability_status_reason_label' => $instructor->availabilityReasonLabel(),
                'availability_status_notes' => $instructor->availability_status_notes,
                'availability_status_changed_at' => $instructor->availability_status_changed_at?->toIso8601String(),
                'pdi_status' => $instructor->pdi_status,
                'avatar' => $instructor->avatar,
                'stats' => $stats,
                'booking_hours' => $bookingHours,
                'locations' => $locations,
                'hmrc_connected' => $instructor->user->hmrcToken()->exists(),
                'welcome_email_pending' => (bool) $instructor->user->welcome_email_pending,
                'welcome_email_last_sent_at' => $instructor->user->welcome_email_last_sent_at?->toIso8601String(),
                'signed_up' => $instructor->user->hasCompletedSignUp(),
                'app_onboarding_step' => $instructor->app_onboarding_step,
                'app_onboarding_complete' => $instructor->hasCompletedAppOnboarding(),
                'pending_deletion' => $pendingDeletion ? [
                    'scheduled_for' => $pendingDeletion->scheduled_for->toIso8601String(),
                    'requested_at' => $pendingDeletion->requested_at->toIso8601String(),
                    'staff_requested' => $pendingDeletion->isStaffRequested(),
                ] : null,
                'upcoming_lessons_count' => $this->instructorService->countUpcomingLessons($instructor),
                'calendar_feed' => auth()->id() === $instructor->user_id
                    ? $this->calendarService->calendarFeedLinks($instructor)
                    : $this->calendarService->existingCalendarFeedLinks($instructor),
            ],
            'tab' => $tab,
            'subtab' => request()->query('subtab', 'summary'),
            'student' => request()->query('student') ? (int) request()->query('student') : null,
            'lesson' => request()->query('lesson') ? (int) request()->query('lesson') : null,
            'hmrc' => $hmrc,
            'hmrcService' => $hmrcService,
            'formOptions' => $this->instructorFormOptions(),
        ]);
    }

    /**
     * Delegate to the appropriate HMRC controller's indexData() method so
     * the embedded panel inside the instructor layout receives the exact
     * same payload as the standalone /hmrc/{service} page.
     *
     * Unknown service slugs return null (the panel dispatcher renders
     * nothing — the user falls back to the HMRC overview).
     *
     * @return array<string, mixed>|null
     */
    private function resolveHmrcServiceData(string $service, Request $request): ?array
    {
        return match ($service) {
            'itsa' => app(ItsaController::class)->indexData($request),
            'vat' => app(VatController::class)->indexData($request),
            'vehicles' => app(VehicleController::class)->indexData($request),
            'archive' => app(ArchiveController::class)->indexData($request),
            default => null,
        };
    }

    /**
     * Store a new instructor.
     *
     * The service throws ValidationException for recoverable failures
     * (e.g. an unresolvable postcode) which Laravel converts to a 422 with
     * field errors — Inertia's onError surfaces them to the AddInstructor sheet.
     */
    public function store(StoreInstructorRequest $request): RedirectResponse
    {
        $this->instructorService->createInstructor($request->validated());

        return redirect()->route('instructors.index')
            ->with('success', 'Instructor created successfully. A setup email has been sent.');
    }

    /**
     * Update an existing instructor.
     */
    public function update(UpdateInstructorRequest $request, Instructor $instructor): RedirectResponse
    {
        DB::transaction(function () use ($request, $instructor) {
            // Update user information
            $instructor->user->update([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
            ]);

            $instructor = $this->instructorService->updateProfile($instructor, $request->validated());
        });

        return redirect()->back();
    }

    /**
     * Toggle an instructor between Available and Full (owner or the instructor themselves).
     */
    public function updateAvailabilityStatus(
        UpdateInstructorAvailabilityStatusRequest $request,
        Instructor $instructor,
        UpdateInstructorAvailabilityStatusAction $action,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();
        $newStatus = InstructorAvailabilityStatus::from($validated['availability_status']);
        $reason = isset($validated['reason']) && $validated['reason'] !== ''
            ? InstructorFullReason::from($validated['reason'])
            : null;

        $updated = $action(
            instructor: $instructor,
            newStatus: $newStatus,
            actor: $request->user(),
            reason: $reason,
            notes: $validated['notes'] ?? null,
        );

        $message = $newStatus === InstructorAvailabilityStatus::Full
            ? 'Instructor marked as Full (temporarily deactivated for new learners).'
            : 'Instructor marked as Available for new learners.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'availability_status' => ($updated->availability_status ?? InstructorAvailabilityStatus::Available)->value,
                'availability_status_reason' => $updated->availability_status_reason?->value,
                'availability_status_reason_label' => $updated->availabilityReasonLabel(),
                'availability_status_notes' => $updated->availability_status_notes,
                'availability_status_changed_at' => $updated->availability_status_changed_at?->toIso8601String(),
            ]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Upload or replace an instructor's profile picture (admin action).
     */
    public function updateProfilePicture(Request $request, Instructor $instructor): RedirectResponse
    {
        $request->validate([
            'profile_picture' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->instructorService->updateProfilePicture($instructor, $request->file('profile_picture'));

        return redirect()->back();
    }

    /**
     * Delete an instructor's profile picture (admin action).
     */
    public function deleteProfilePicture(Instructor $instructor): RedirectResponse
    {
        $this->instructorService->deleteProfilePicture($instructor);

        return redirect()->back();
    }

    /**
     * Reset an instructor's password (admin action).
     */
    public function updatePassword(AdminResetPasswordRequest $request, Instructor $instructor): JsonResponse
    {
        (new AdminResetPasswordAction)($instructor->user, $request->validated('password'));

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }

    /**
     * Resend the welcome / password-setup email to an instructor.
     * Used when the original email failed, the setup link expired, or the
     * instructor hasn't signed up yet. 422 once signed up; 429 within the cooldown.
     */
    public function resendWelcomeEmail(Instructor $instructor): JsonResponse
    {
        $sent = $this->instructorService->resendWelcomeEmail($instructor);

        if (! $sent) {
            return response()->json([
                'message' => 'We could not send the welcome email. Please check the logs and try again.',
                'welcome_email_pending' => $instructor->user?->fresh()?->welcome_email_pending ?? true,
            ], 500);
        }

        return response()->json([
            'message' => "Onboarding email resent to {$instructor->user->email}.",
            'welcome_email_pending' => false,
            'welcome_email_last_sent_at' => $instructor->user->fresh()?->welcome_email_last_sent_at?->toIso8601String(),
        ]);
    }

    /**
     * Admin override: push the instructor past the mobile app onboarding slider.
     */
    public function forceCompleteAppOnboarding(Request $request, Instructor $instructor): JsonResponse
    {
        $instructor = $this->instructorService->forceCompleteAppOnboarding($instructor, $request->user());

        return response()->json([
            'message' => 'App onboarding marked as complete.',
            'app_onboarding_step' => $instructor->app_onboarding_step,
            'app_onboarding_complete' => $instructor->hasCompletedAppOnboarding(),
        ]);
    }

    /**
     * Get instructor's packages (both platform and bespoke).
     */
    public function packages(Request $request, Instructor $instructor): JsonResponse
    {
        $packages = $this->instructorService->getPackages($instructor, onlyActive: false);

        return response()->json([
            // Owner-only figure — never expose the uplift to other viewers
            'price_uplift_pence' => $request->user()?->isOwner() === true
                ? $instructor->price_uplift_pence
                : null,
            'packages' => $packages->map(fn (Package $package) => $this->packagePayload($package)),
        ]);
    }

    /**
     * Create a new bespoke package for the instructor.
     */
    public function createPackage(StorePackageRequest $request, Instructor $instructor): JsonResponse
    {
        $package = $this->instructorService->createPackage($instructor, $request->validated());

        return response()->json([
            'package' => $this->packagePayload($package),
        ], 201);
    }

    /**
     * Hide an instructor-owned package without deleting it.
     */
    public function deactivatePackage(Instructor $instructor, Package $package): JsonResponse
    {
        $this->assertPackageBelongsToInstructor($instructor, $package);

        $updated = $this->instructorService->deactivatePackage($package);

        return response()->json([
            'message' => 'Package removed.',
            'package' => $this->packagePayload($updated),
        ]);
    }

    /**
     * Restore a previously hidden instructor-owned package.
     */
    public function reactivatePackage(Instructor $instructor, Package $package): JsonResponse
    {
        $this->assertPackageBelongsToInstructor($instructor, $package);

        $updated = $this->instructorService->reactivatePackage($package);

        return response()->json([
            'message' => 'Package restored.',
            'package' => $this->packagePayload($updated),
        ]);
    }

    /**
     * Get instructor's coverage locations.
     */
    public function locations(Instructor $instructor): JsonResponse
    {
        $locations = $this->instructorService->getLocations($instructor);

        return response()->json([
            'locations' => $locations,
        ]);
    }

    /**
     * Add a new coverage location for the instructor.
     */
    public function storeLocation(StoreLocationRequest $request, Instructor $instructor): JsonResponse
    {
        $location = $this->instructorService->addLocation(
            $instructor,
            $request->input('postcode_sector')
        );

        (new LogActivityAction)($instructor, "Coverage area '{$location->postcode_sector}' added", 'profile', [
            'postcode_sector' => $location->postcode_sector,
        ]);

        return response()->json([
            'location' => [
                'id' => $location->id,
                'postcode_sector' => $location->postcode_sector,
            ],
        ], 201);
    }

    /**
     * Delete a coverage location.
     */
    public function destroyLocation(Instructor $instructor, Location $location): JsonResponse
    {
        // Verify the location belongs to this instructor
        if ($location->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Location not found for this instructor.',
            ], 404);
        }

        $this->instructorService->removeLocation($location);

        return response()->json([
            'message' => 'Location removed successfully.',
        ]);
    }

    /**
     * Set the instructor's per-lesson Drive package price uplift (owner only).
     */
    public function updatePriceUplift(UpdateInstructorPriceUpliftRequest $request, Instructor $instructor): JsonResponse
    {
        $updated = $this->priceUpliftService->updateForInstructor(
            $instructor,
            (int) round((float) $request->validated('price_uplift') * 100),
        );

        return response()->json([
            'message' => 'Price uplift updated.',
            'price_uplift_pence' => $updated->price_uplift_pence,
        ]);
    }

    /**
     * Download the instructor's coverage areas as a CSV file.
     */
    public function exportLocationsCsv(Instructor $instructor): StreamedResponse
    {
        $locations = $this->instructorService->getLocations($instructor);

        return response()->streamDownload(function () use ($locations) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['postcode_sector']);

            foreach ($locations as $location) {
                fputcsv($handle, [$location['postcode_sector']]);
            }

            fclose($handle);
        }, "coverage-areas-instructor-{$instructor->id}.csv", [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Replace the instructor's coverage areas from an uploaded CSV file.
     */
    public function importLocationsCsv(ImportLocationsCsvRequest $request, Instructor $instructor): JsonResponse
    {
        $rows = $this->instructorService->parseCsvFile($request->file('file'));

        if (empty($rows)) {
            return response()->json([
                'message' => 'The CSV file is empty or could not be parsed.',
                'imported' => 0,
                'skipped' => 0,
                'errors' => [],
            ], 422);
        }

        $result = $this->instructorService->replaceLocationsFromCsvRows($instructor, $rows);

        if ($result['imported'] > 0) {
            (new LogActivityAction)($instructor, "Coverage areas replaced via CSV import ({$result['imported']} areas)", 'profile', [
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
            ]);
        }

        return response()->json([
            'message' => "{$result['imported']} coverage area(s) imported successfully.",
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
            'errors' => $result['errors'],
        ]);
    }

    /**
     * Get instructor's calendar with all calendar items for specified date range.
     */
    public function calendar(Instructor $instructor): JsonResponse
    {
        $this->orderService->releaseExpiredHolds();

        // Parse optional date range from query params
        $startDate = request()->query('start_date')
            ? Carbon::parse(request()->query('start_date'))
            : null;

        $endDate = request()->query('end_date')
            ? Carbon::parse(request()->query('end_date'))
            : null;

        $calendar = $this->instructorService->getCalendar($instructor, $startDate, $endDate);

        return response()->json([
            'calendar' => $calendar,
        ]);
    }

    /**
     * Create a new calendar item (time slot) for the instructor.
     */
    public function storeCalendarItem(StoreCalendarItemRequest $request, Instructor $instructor): JsonResponse
    {
        $pattern = RecurrencePattern::tryFrom($request->input('recurrence_pattern', 'none')) ?? RecurrencePattern::None;

        // Handle recurring slots
        if ($pattern !== RecurrencePattern::None) {
            $travelTimeMinutes = $request->integer('travel_time_minutes') ?: null;

            $items = $this->instructorService->addRecurringCalendarItems(
                $instructor,
                $request->input('date'),
                $request->input('start_time'),
                $request->input('end_time'),
                $pattern,
                $request->input('recurrence_end_date'),
                $request->boolean('is_available', true),
                $request->input('notes'),
                $request->input('unavailability_reason'),
                $travelTimeMinutes
            );

            $firstItem = $items->first();
            $firstItem->load('calendar');

            return response()->json([
                'calendar_item' => $this->formatCalendarItem($firstItem),
                'recurring_count' => $items->count(),
            ], 201);
        }

        // Paid driving test: diary entry + pay-in-full order, payment link emailed to the pupil
        if ($request->chargesPupil()) {
            $result = $this->orderService->bookPracticalTest(
                $instructor,
                Student::findOrFail($request->integer('student_id')),
                $request->input('date'),
                $request->input('start_time'),
                $request->input('end_time'),
                $request->input('notes'),
                $request->integer('package_id') ?: null,
                $request->filled('one_off_price_pence') ? $request->integer('one_off_price_pence') : null,
                OrderSource::CRM
            );

            return response()->json([
                'calendar_item' => $this->formatCalendarItem($result['calendar_item']),
                'order_id' => $result['order']->id,
                'payment_link_sent' => true,
            ], 201);
        }

        // Handle single slot
        $travelTimeMinutes = $request->integer('travel_time_minutes') ?: null;
        $isPracticalTest = $request->boolean('is_practical_test');
        $studentId = $request->integer('student_id') ?: null;

        $calendarItem = $this->instructorService->addCalendarItem(
            $instructor,
            $request->input('date'),
            $request->input('start_time'),
            $request->input('end_time'),
            $request->boolean('is_available', true),
            $request->input('notes'),
            $request->input('unavailability_reason'),
            $travelTimeMinutes,
            $isPracticalTest,
            $studentId
        );

        // If travel time was requested, reload the full calendar range so frontend picks up both items
        $response = ['calendar_item' => $this->formatCalendarItem($calendarItem)];

        if ($travelTimeMinutes) {
            $response['has_travel_item'] = true;
        }

        return response()->json($response, 201);
    }

    /**
     * Bulk-fill the instructor's diary with available time slots across a
     * date range, skipping any candidate that clashes with existing items.
     */
    public function fillAvailableSlots(FillAvailableSlotsRequest $request, Instructor $instructor): JsonResponse
    {
        $items = $this->instructorService->fillAvailableCalendarSlots(
            $instructor,
            $request->input('start_date'),
            $request->integer('weeks'),
            array_map('intval', $request->input('days')),
            $request->input('day_start_time'),
            $request->input('day_end_time'),
            $request->integer('travel_time_minutes') ?: null
        );

        return response()->json([
            'created_count' => $items->count(),
            'days_filled' => $items
                ->map(fn ($item) => $item->calendar?->date?->format('Y-m-d'))
                ->filter()
                ->unique()
                ->count(),
        ], 201);
    }

    /**
     * Update a calendar item (time slot) - handles drag-and-drop moves and status changes.
     */
    public function updateCalendarItem(UpdateCalendarItemRequest $request, Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        // Verify the calendar item belongs to this instructor
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        // Bulk-mode: move this lesson AND every future un-signed-off lesson in the same order
        // to the same day-of-week + time, weekly cadence anchored on the new date.
        if ($request->boolean('apply_to_future_in_order')) {
            $result = ($this->moveLessonAndFutureSiblings)(
                $instructor,
                $calendarItem,
                $request->input('date'),
                $request->input('start_time'),
                $request->input('end_time'),
                $request->user(),
            );

            return response()->json([
                'calendar_item' => $this->formatCalendarItem($result['anchor_item']),
                'mode' => 'bulk',
                'moved_count' => $result['moved_count'],
            ]);
        }

        $calendarItem = $this->instructorService->updateCalendarItem(
            $instructor,
            $calendarItem,
            $request->input('date'),
            $request->input('start_time'),
            $request->input('end_time'),
            $request->has('is_available') ? $request->boolean('is_available') : null,
            $request->has('notes') ? $request->input('notes') : null,
            $request->has('unavailability_reason') ? $request->input('unavailability_reason') : null,
            $request->has('travel_time_minutes') ? $request->integer('travel_time_minutes') : null
        );

        return response()->json([
            'calendar_item' => $this->formatCalendarItem($calendarItem),
            'mode' => 'single',
        ]);
    }

    /**
     * Owners: change or remove the travel time after a diary item, including a
     * booked lesson. Accepts the slot or its travel block.
     */
    public function updateTravelTime(UpdateTravelTimeRequest $request, Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        $minutes = $request->integer('travel_time_minutes');

        $this->instructorService->updateTravelTime($calendarItem, $minutes);

        return response()->json([
            'message' => $minutes > 0 ? 'Travel time updated.' : 'Travel time removed.',
        ]);
    }

    /**
     * The reasons that can be picked when cancelling a booked lesson. Scoped
     * under the instructor so instructors and restricted owners can reach it.
     */
    public function cancellationReasons(Instructor $instructor): JsonResponse
    {
        return response()->json([
            'data' => $this->instructorService->getCancellationReasonOptions(),
        ]);
    }

    /**
     * Delete a calendar item (time slot).
     */
    public function destroyCalendarItem(Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        // Verify the calendar item belongs to this instructor
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        $deleteScope = request()->input('scope', request()->query('scope', 'single'));

        try {
            // Booking slot (draft/reserved/booked lesson attached): cancelling
            // requires a reason and offers a "this / this + future in booking" scope.
            if ($calendarItem->lessons()->exists()) {
                if ($calendarItem->lessons->first()?->order?->canBeCancelledBy(request()->user()) === false) {
                    return response()->json(['message' => Order::HEAD_OFFICE_RESCHEDULE_ONLY_MESSAGE], 403);
                }

                $reasonCode = LessonCancellationReason::tryFrom((string) request()->input('reason_code'));
                $details = trim((string) request()->input('reason', ''));

                if (! $reasonCode) {
                    return response()->json([
                        'message' => 'Please choose a reason for cancelling this booking.',
                        'errors' => ['reason_code' => ['Please choose a reason for cancelling this booking.']],
                    ], 422);
                }

                if ($reasonCode->requiresDetails() && $details === '') {
                    return response()->json([
                        'message' => 'Please add details for this cancellation.',
                        'errors' => ['reason' => ['Please add details for this cancellation.']],
                    ], 422);
                }

                if (mb_strlen($details) > 1000) {
                    return response()->json([
                        'message' => 'The details cannot exceed 1000 characters.',
                        'errors' => ['reason' => ['The details cannot exceed 1000 characters.']],
                    ], 422);
                }

                $result = $this->instructorService->cancelBooking(
                    $calendarItem,
                    $reasonCode,
                    $details,
                    $deleteScope === 'future',
                    request()->user(),
                );

                return response()->json([
                    'message' => "{$result['cancelled_count']} lesson(s) cancelled. The student has been notified.",
                    'cancelled_count' => $result['cancelled_count'],
                    'refund_required_count' => $result['refund_required_count'],
                    'payout_count' => $result['payout_count'],
                ]);
            }

            if ($deleteScope === 'future' && $calendarItem->isRecurring()) {
                $deletedCount = $this->instructorService->removeRecurringCalendarItems($calendarItem);

                return response()->json([
                    'message' => "{$deletedCount} recurring calendar item(s) removed successfully.",
                    'deleted_count' => $deletedCount,
                ]);
            }

            $this->instructorService->removeCalendarItem($calendarItem);

            return response()->json([
                'message' => 'Calendar item removed successfully.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Take a booked lesson out of the diary but keep it in its booking to
     * rebook later (scope `future` also takes the later lessons in the booking).
     */
    public function bankCalendarItem(BankLessonsRequest $request, Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        try {
            $result = $this->instructorService->bankLessons(
                $calendarItem,
                $request->reasonCode(),
                $request->validated('reason'),
                $request->appliesToFutureInOrder(),
                $request->user(),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

        return response()->json([
            'message' => "{$result['banked_count']} lesson(s) kept in the booking to rebook later. The student has been emailed.",
            'banked_count' => $result['banked_count'],
        ]);
    }

    /**
     * Offer an empty diary slot to this instructor's students at short notice.
     */
    public function storeSlotOffer(StoreSlotOfferRequest $request, Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        $result = $this->slotOfferService->createOffer(
            $instructor,
            $calendarItem,
            $request->input('message'),
            $request->input('package_id') ? $request->integer('package_id') : null,
            $request->has('one_off_price_pence') ? $request->integer('one_off_price_pence') : null,
        );

        return response()->json([
            'message' => 'Short-notice offer sent to students.',
            'offer' => [
                'id' => $result['offer']->id,
                'status' => $result['offer']->status?->value,
                'package_id' => $result['offer']->package_id,
                'message' => $result['offer']->message,
            ],
            'notified_count' => $result['notified_count'],
        ], 201);
    }

    /**
     * Withdraw an open short-notice offer without deleting the diary slot.
     */
    public function destroySlotOffer(Instructor $instructor, CalendarItem $calendarItem): JsonResponse
    {
        if ($calendarItem->calendar->instructor_id !== $instructor->id) {
            return response()->json([
                'message' => 'Calendar item not found for this instructor.',
            ], 404);
        }

        $this->slotOfferService->cancelOffer($instructor, $calendarItem);

        return response()->json([
            'message' => 'Short-notice offer withdrawn.',
        ]);
    }

    /**
     * Format a calendar item for JSON response.
     *
     * @return array<string, mixed>
     */
    private function formatCalendarItem(CalendarItem $calendarItem): array
    {
        return [
            'id' => $calendarItem->id,
            'calendar_id' => $calendarItem->calendar_id,
            'date' => $calendarItem->calendar->date->format('Y-m-d'),
            'start_time' => $calendarItem->start_time,
            'end_time' => $calendarItem->end_time,
            'is_available' => $calendarItem->is_available,
            'status' => $calendarItem->status ?? 'available',
            'item_type' => $calendarItem->item_type?->value ?? 'slot',
            'travel_time_minutes' => $calendarItem->travel_time_minutes,
            'parent_item_id' => $calendarItem->parent_item_id,
            'notes' => $calendarItem->notes,
            'unavailability_reason' => $calendarItem->unavailability_reason,
            'recurrence_pattern' => $calendarItem->recurrence_pattern?->value ?? 'none',
            'recurrence_end_date' => $calendarItem->recurrence_end_date?->format('Y-m-d'),
            'recurrence_group_id' => $calendarItem->recurrence_group_id,
        ];
    }

    /**
     * Start the Stripe Connect onboarding process for an instructor.
     */
    public function startStripeOnboarding(Instructor $instructor): JsonResponse
    {
        // If already has a Stripe account, redirect to refresh
        if ($instructor->stripe_account_id) {
            return response()->json([
                'message' => 'Instructor already has a Stripe account. Use refresh instead.',
                'action' => 'refresh',
            ], 400);
        }

        try {
            // Create Stripe Connect Account
            $accountResult = $this->stripeService->createConnectAccount($instructor);

            if (! $accountResult['success']) {
                return response()->json([
                    'message' => 'Failed to create Stripe account: '.$accountResult['error'],
                ], 500);
            }

            $instructor->stripe_account_id = $accountResult['account_id'];
            $instructor->save();

            // Create Account Link
            $returnUrl = route('instructors.stripe.onboarding.return', $instructor);
            $refreshUrl = route('instructors.stripe.onboarding.refresh', $instructor);

            $linkResult = $this->stripeService->createAccountLink(
                $instructor,
                $returnUrl,
                $refreshUrl
            );

            if (! $linkResult['success']) {
                return $this->onboardingLinkFailureResponse($linkResult, 'Failed to create account link: ');
            }

            return response()->json([
                'url' => $linkResult['url'],
                'stripe_account_id' => $accountResult['account_id'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to start onboarding: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Refresh the Stripe Connect onboarding link for an instructor.
     */
    public function refreshStripeOnboarding(Instructor $instructor): JsonResponse
    {
        if (! $instructor->stripe_account_id) {
            return response()->json([
                'message' => 'No Stripe account found. Please start onboarding first.',
            ], 400);
        }

        try {
            $returnUrl = route('instructors.stripe.onboarding.return', $instructor);
            $refreshUrl = route('instructors.stripe.onboarding.refresh', $instructor);

            $linkResult = $this->stripeService->createAccountLink(
                $instructor,
                $returnUrl,
                $refreshUrl
            );

            if (! $linkResult['success']) {
                return $this->onboardingLinkFailureResponse($linkResult, 'Failed to refresh onboarding link: ');
            }

            return response()->json([
                'url' => $linkResult['url'],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to refresh onboarding: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Handle return from Stripe Connect onboarding.
     */
    public function returnFromStripeOnboarding(Instructor $instructor): RedirectResponse
    {
        if (! $instructor->stripe_account_id) {
            return redirect()
                ->route('instructors.show', $instructor)
                ->with('error', 'No Stripe account found. Please start onboarding again.');
        }

        try {
            // Retrieve the Stripe account to check status
            $accountResult = $this->stripeService->retrieveAccount($instructor->stripe_account_id);

            if (! $accountResult['success']) {
                return redirect()
                    ->route('instructors.show', $instructor)
                    ->with('error', 'Failed to verify Stripe account status.');
            }

            $account = $accountResult['account'];

            // Update instructor record with current status
            $instructor->onboarding_complete = $account->details_submitted ?? false;
            $instructor->charges_enabled = $account->charges_enabled ?? false;
            $instructor->payouts_enabled = $account->payouts_enabled ?? false;
            $instructor->save();

            if ($instructor->onboarding_complete && $instructor->charges_enabled) {
                return redirect()
                    ->route('instructors.show', $instructor)
                    ->with('success', 'Stripe Connect onboarding completed successfully! Instructor can now create packages and receive payments.');
            }

            return redirect()
                ->route('instructors.show', $instructor)
                ->with('warning', 'Onboarding is not yet complete. Please complete all required information in Stripe.');

        } catch (\Exception $e) {
            return redirect()
                ->route('instructors.show', $instructor)
                ->with('error', 'Failed to verify onboarding status: '.$e->getMessage());
        }
    }

    /**
     * Get Stripe account status for an instructor.
     */
    public function stripeStatus(Instructor $instructor): JsonResponse
    {
        if (! $instructor->stripe_account_id) {
            return response()->json([
                'connected' => false,
                'onboarding_complete' => false,
                'charges_enabled' => false,
                'payouts_enabled' => false,
            ]);
        }

        return response()->json([
            'connected' => true,
            'stripe_account_id' => $instructor->stripe_account_id,
            'onboarding_complete' => $instructor->onboarding_complete,
            'charges_enabled' => $instructor->charges_enabled,
            'payouts_enabled' => $instructor->payouts_enabled,
        ]);
    }

    /**
     * Schedule an instructor for deletion from the CRM.
     *
     * They are suspended and signed out now; the nightly deletion job
     * anonymises and archives them after the 30-day grace period, keeping
     * lesson, order and payout history. The owner can cancel until then.
     */
    public function destroy(Request $request, Instructor $instructor): RedirectResponse
    {
        $deletionRequest = $this->instructorService->scheduleInstructorDeletion($instructor, $request->user());

        return redirect()
            ->route('instructors.show', $instructor)
            ->with('success', "{$instructor->user->name} will be deleted on {$deletionRequest->scheduled_for->format('j M Y')}.");
    }

    /**
     * Cancel a staff-scheduled instructor deletion during the grace period.
     */
    public function cancelDeletion(Request $request, Instructor $instructor): RedirectResponse
    {
        if (! $this->instructorService->cancelInstructorDeletion($instructor, $request->user())) {
            return back()->with('error', 'There is no scheduled deletion to cancel.');
        }

        return back()->with('success', "Deletion cancelled. {$instructor->user->name} has been restored.");
    }

    /**
     * Get emergency contacts for an instructor.
     */
    public function contacts(Instructor $instructor): JsonResponse
    {
        $contacts = $instructor->contacts()->orderByDesc('is_primary')->orderBy('name')->get();

        return response()->json([
            'contacts' => $contacts,
        ]);
    }

    /**
     * Store a new emergency contact for an instructor.
     */
    public function storeContact(Instructor $instructor): JsonResponse
    {
        $data = request()->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
            'is_primary' => 'boolean',
        ]);

        $contact = (new CreateContactAction)($instructor, $data);

        return response()->json([
            'contact' => $contact,
        ], 201);
    }

    /**
     * Update an emergency contact for an instructor.
     */
    public function updateContact(Instructor $instructor, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $instructor->id || $contact->contactable_type !== Instructor::class) {
            return response()->json(['message' => 'Contact not found for this instructor.'], 404);
        }

        $data = request()->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
            'is_primary' => 'boolean',
        ]);

        $contact = (new UpdateContactAction)($contact, $data);

        return response()->json([
            'contact' => $contact,
        ]);
    }

    /**
     * Delete an emergency contact for an instructor.
     */
    public function deleteContact(Instructor $instructor, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $instructor->id || $contact->contactable_type !== Instructor::class) {
            return response()->json(['message' => 'Contact not found for this instructor.'], 404);
        }

        (new DeleteContactAction)($contact);

        return response()->json([
            'message' => 'Contact deleted successfully.',
        ]);
    }

    /**
     * Set an emergency contact as primary for an instructor.
     */
    public function setPrimaryContact(Instructor $instructor, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $instructor->id || $contact->contactable_type !== Instructor::class) {
            return response()->json(['message' => 'Contact not found for this instructor.'], 404);
        }

        $contact = (new SetPrimaryContactAction)($contact);

        return response()->json([
            'contact' => $contact,
        ]);
    }

    /**
     * Get all students (pupils) belonging to an instructor.
     */
    public function pupils(Instructor $instructor): JsonResponse
    {
        $search = request()->query('search');
        $status = request()->query('status', 'active');
        $pupils = $this->instructorService->getPupils($instructor, $search, $status);

        return response()->json([
            'pupils' => $pupils,
        ]);
    }

    /**
     * Send a broadcast message to all of an instructor's students.
     */
    public function broadcastMessage(Instructor $instructor): JsonResponse
    {
        if ($instructor->user_id === null || $instructor->user_id !== request()->user()?->id) {
            abort(403, 'Only the instructor can broadcast to their pupils.');
        }

        $data = request()->validate([
            'message' => 'required|string|max:5000',
        ]);

        $messages = $this->instructorService->broadcastMessage($instructor, $data['message']);

        return response()->json([
            'message' => 'Broadcast message sent successfully.',
            'recipients_count' => $messages->count(),
        ]);
    }

    /**
     * Store a new pupil for an instructor.
     */
    public function storePupil(Instructor $instructor): JsonResponse
    {
        $data = request()->validate([
            'first_name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:50',
            'owns_account' => 'boolean',
        ]);

        $student = $this->instructorService->addPupil($instructor, $data);

        return response()->json([
            'message' => 'Pupil created successfully.',
            'student' => [
                'id' => $student->id,
                'name' => $student->first_name.' '.$student->surname,
                'email' => $student->email,
            ],
        ], 201);
    }

    /**
     * Get activity logs for an instructor.
     */
    public function activityLogs(Instructor $instructor): JsonResponse
    {
        $query = $instructor->activityLogs()->recent();

        // Filter by category
        if (request()->has('category') && request('category') !== 'all') {
            $query->category(request('category'));
        }

        // Search by message
        if (request()->has('search') && request('search')) {
            $query->where(function ($q) {
                $q->where('message', 'like', '%'.request('search').'%')
                    ->orWhere('display_message', 'like', '%'.request('search').'%');
            });
        }

        // Paginate
        $logs = $query->paginate(20);

        return response()->json([
            'logs' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'total' => $logs->total(),
                'per_page' => $logs->perPage(),
                'last_page' => $logs->lastPage(),
            ],
        ]);
    }

    /**
     * Get all payouts for an instructor.
     */
    public function payouts(Instructor $instructor): JsonResponse
    {
        $payouts = $this->instructorService->getPayouts($instructor);

        if (request()->user()?->isInstructor()) {
            $payouts = $payouts->map(
                fn (array $payout): array => StripeTransferFailure::concealFromInstructor($payout)
            );
        }

        return response()->json([
            'payouts' => $payouts,
        ]);
    }

    /**
     * Get an instructor's signed-off cash lessons (no payout — paid in cash).
     */
    public function cashLessons(Instructor $instructor): JsonResponse
    {
        return response()->json([
            'cash_lessons' => $this->instructorService->getCashLessons($instructor),
        ]);
    }

    /**
     * JSON error for a failed onboarding-link create or refresh.
     *
     * A missing Connect account is a known stale-id case: tell the instructor
     * to contact support instead of returning Stripe's raw "No such account" text.
     *
     * @param  array{success: bool, error?: string, account_missing?: bool}  $linkResult
     */
    private function onboardingLinkFailureResponse(array $linkResult, string $prefix): JsonResponse
    {
        if ($linkResult['account_missing'] ?? false) {
            return response()->json([
                'message' => MissingStripeConnectAccountException::MESSAGE,
            ], 422);
        }

        return response()->json([
            'message' => $prefix.($linkResult['error'] ?? 'Unknown error'),
        ], 500);
    }

    /**
     * Owner action: email the instructor a link to connect Stripe themselves,
     * instead of the owner going through Stripe onboarding on their behalf.
     */
    public function sendStripeSetupLink(Request $request, Instructor $instructor): JsonResponse
    {
        $email = $this->instructorService->sendStripeSetupLink($instructor, $request->user());

        return response()->json([
            'message' => "Stripe setup link sent to {$email}.",
        ]);
    }

    /**
     * Owner action: clear the stored Stripe Connect account and connection
     * flags so the next connect (web or app) creates a new account.
     * Does not delete anything on Stripe.
     */
    public function resetStripe(Request $request, Instructor $instructor): JsonResponse
    {
        $owner = $request->user();

        abort_unless($owner instanceof User && $owner->isOwner(), 403, 'Unauthorized. Owner access required.');

        $this->instructorService->resetStripeConnection($instructor, $owner);

        return response()->json([
            'message' => 'Stripe connection reset. A new Stripe account will be created the next time they connect.',
        ]);
    }

    /**
     * Owner override: mark a failed payout as paid after the instructor was
     * paid outside the platform. No money moves and Stripe is not called.
     */
    public function markPayoutPaid(MarkPayoutPaidRequest $request, Instructor $instructor, Payout $payout): JsonResponse
    {
        $payout = $this->instructorService->markPayoutPaidManually(
            $instructor,
            $payout,
            $request->user(),
            $request->validated('reference'),
        );

        return response()->json([
            'message' => 'Payout marked as paid manually.',
            'payout' => [
                'id' => $payout->id,
                'status' => $payout->status->value,
                'paid_at' => $payout->paid_at?->toIso8601String(),
                'paid_manually' => $payout->wasPaidManually(),
                'manual_payment_reference' => $payout->manual_payment_reference,
            ],
        ]);
    }

    /**
     * Download the instructor CSV import template.
     */
    public function downloadCsvTemplate(): StreamedResponse
    {
        $headers = ['name', 'email', 'transmission_type', 'phone', 'bio', 'status', 'pdi_status', 'address', 'postcode'];
        $exampleRow = ['John Smith', 'john@example.com', 'manual', '07700900000', 'Experienced instructor', 'active', '', '123 High Street', 'SW1A 1AA'];

        return response()->streamDownload(function () use ($headers, $exampleRow) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            fputcsv($handle, $exampleRow);
            fclose($handle);
        }, 'instructors-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Import instructors from an uploaded CSV file.
     */
    public function importCsv(ImportInstructorsCsvRequest $request): JsonResponse
    {
        $rows = $this->instructorService->parseCsvFile($request->file('file'));

        if (empty($rows)) {
            return response()->json([
                'message' => 'The CSV file is empty or could not be parsed.',
                'imported' => 0,
                'skipped' => 0,
                'errors' => [],
            ], 422);
        }

        $result = $this->instructorService->bulkImportInstructors($rows);

        return response()->json([
            'message' => "{$result['imported']} instructor(s) imported successfully.",
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
            'errors' => $result['errors'],
        ]);
    }

    /**
     * Get all finance records for an instructor, plus their lesson income
     * (read-only, not stored as finance records).
     */
    public function finances(Instructor $instructor): JsonResponse
    {
        $finances = $this->instructorService->getFinances($instructor);

        return response()->json([
            'finances' => $finances->map(fn (InstructorFinance $f) => $this->serializeFinance($f)),
            'lesson_income' => $this->instructorService->getLessonIncome($instructor),
            'config' => $this->financeConfigPayload($instructor),
        ]);
    }

    /**
     * Create a new finance record for an instructor.
     */
    public function storeFinance(Request $request, Instructor $instructor): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'in:payment,expense'],
            'category' => ['required', 'string', Rule::in($this->categoryKeysFor($request->input('type')))],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('instructor_id', $instructor->id)],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(config('finances.payment_methods', [])))],
            'description' => ['required', 'string', 'max:255'],
            'amount_pence' => ['required', 'integer', 'min:1'],
            'is_recurring' => ['sometimes', 'boolean'],
            'recurrence_frequency' => ['nullable', 'string', Rule::in(array_keys(config('finances.recurrence_frequencies', []))), 'required_if:is_recurring,true'],
            'recurrence_iterations' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('finances.recurrence.max_iterations', 60), 'required_if:is_recurring,true'],
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $finance = $this->instructorService->createFinance($instructor, $data);

        return response()->json([
            'finance' => $this->serializeFinance($finance),
        ], 201);
    }

    /**
     * Update a finance record for an instructor.
     */
    public function updateFinance(Request $request, Instructor $instructor, InstructorFinance $finance): JsonResponse
    {
        if ($finance->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Finance record not found for this instructor.'], 404);
        }

        $effectiveType = $request->input('type', $finance->type);

        $data = $request->validate([
            'type' => ['sometimes', 'string', 'in:payment,expense'],
            'category' => ['sometimes', 'string', Rule::in($this->categoryKeysFor($effectiveType))],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('instructor_id', $instructor->id)],
            'payment_method' => ['nullable', 'string', Rule::in(array_keys(config('finances.payment_methods', [])))],
            'description' => ['sometimes', 'string', 'max:255'],
            'amount_pence' => ['sometimes', 'integer', 'min:1'],
            'is_recurring' => ['sometimes', 'boolean'],
            'recurrence_frequency' => ['nullable', 'string', Rule::in(array_keys(config('finances.recurrence_frequencies', [])))],
            'recurrence_iterations' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('finances.recurrence.max_iterations', 60)],
            'date' => ['sometimes', 'date', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $finance = $this->instructorService->updateFinance($finance, $data);

        return response()->json([
            'finance' => $this->serializeFinance($finance),
        ]);
    }

    /**
     * Delete a finance record for an instructor.
     */
    public function destroyFinance(Instructor $instructor, InstructorFinance $finance): JsonResponse
    {
        if ($finance->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Finance record not found for this instructor.'], 404);
        }

        $this->instructorService->deleteFinance($finance);

        return response()->json(['message' => 'Finance record deleted successfully.']);
    }

    /**
     * Upload (or replace) a receipt for a finance record.
     */
    public function uploadFinanceReceipt(Request $request, Instructor $instructor, InstructorFinance $finance): JsonResponse
    {
        if ($finance->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Finance record not found for this instructor.'], 404);
        }

        $maxKb = (int) config('finances.receipt.max_size_kb', 10240);
        $allowedMimes = implode(',', config('finances.receipt.allowed_mimes', ['pdf', 'jpg', 'jpeg', 'png']));

        $request->validate([
            'receipt' => ['required', 'file', "mimes:{$allowedMimes}", "max:{$maxKb}"],
        ]);

        $finance = $this->instructorService->uploadFinanceReceipt($finance, $request->file('receipt'));

        return response()->json([
            'finance' => $this->serializeFinance($finance),
        ]);
    }

    /**
     * Remove a receipt from a finance record.
     */
    public function destroyFinanceReceipt(Instructor $instructor, InstructorFinance $finance): JsonResponse
    {
        if ($finance->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Finance record not found for this instructor.'], 404);
        }

        $finance = $this->instructorService->deleteFinanceReceipt($finance);

        return response()->json([
            'finance' => $this->serializeFinance($finance),
        ]);
    }

    /**
     * List mileage log entries for an instructor.
     */
    public function mileage(Instructor $instructor): JsonResponse
    {
        $logs = $this->instructorService->getMileageLogs($instructor);

        return response()->json([
            'mileage' => $logs->map(fn (MileageLog $log) => $this->serializeMileageLog($log)),
        ]);
    }

    /**
     * Create a mileage log entry.
     */
    public function storeMileage(Request $request, Instructor $instructor): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('instructor_id', $instructor->id)],
            'start_mileage' => ['required', 'integer', 'min:0'],
            'end_mileage' => ['nullable', 'integer', 'min:0', 'gte:start_mileage'],
            'type' => ['required', 'string', Rule::in(array_keys(config('finances.mileage_types', [])))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'end_mileage.gte' => MileageLog::FINISH_MILEAGE_MESSAGE,
        ]);

        $log = $this->instructorService->createMileageLog($instructor, $data);

        return response()->json([
            'mileage_log' => $this->serializeMileageLog($log),
        ], 201);
    }

    /**
     * Update a mileage log entry.
     */
    public function updateMileage(Request $request, Instructor $instructor, MileageLog $mileageLog): JsonResponse
    {
        if ($mileageLog->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Mileage log not found for this instructor.'], 404);
        }

        $data = $request->validate([
            'date' => ['sometimes', 'date', 'date_format:Y-m-d'],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')->where('instructor_id', $instructor->id)],
            'start_mileage' => ['sometimes', 'integer', 'min:0'],
            'end_mileage' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'type' => ['sometimes', 'string', Rule::in(array_keys(config('finances.mileage_types', [])))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Enforce end >= start regardless of which of the two fields was sent; a null end means the trip is incomplete.
        $effectiveStart = $data['start_mileage'] ?? $mileageLog->start_mileage;
        $effectiveEnd = array_key_exists('end_mileage', $data) ? $data['end_mileage'] : $mileageLog->end_mileage;
        if ($effectiveEnd !== null && $effectiveEnd < $effectiveStart) {
            return response()->json([
                'message' => MileageLog::FINISH_MILEAGE_MESSAGE,
                'errors' => ['end_mileage' => [MileageLog::FINISH_MILEAGE_MESSAGE]],
            ], 422);
        }

        $log = $this->instructorService->updateMileageLog($mileageLog, $data);

        return response()->json([
            'mileage_log' => $this->serializeMileageLog($log),
        ]);
    }

    /**
     * Delete a mileage log entry.
     */
    public function destroyMileage(Instructor $instructor, MileageLog $mileageLog): JsonResponse
    {
        if ($mileageLog->instructor_id !== $instructor->id) {
            return response()->json(['message' => 'Mileage log not found for this instructor.'], 404);
        }

        $this->instructorService->deleteMileageLog($mileageLog);

        return response()->json(['message' => 'Mileage log deleted successfully.']);
    }

    /**
     * @return array<int, string>
     */
    private function categoryKeysFor(?string $type): array
    {
        $source = $type === 'payment' ? 'payment_categories' : 'expense_categories';

        return array_keys(config("finances.{$source}", []));
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeFinance(InstructorFinance $f): array
    {
        return [
            'id' => $f->id,
            'type' => $f->type,
            'category' => $f->category,
            'category_label' => $f->category_label,
            'vehicle_id' => $f->vehicle_id,
            'payment_method' => $f->payment_method,
            'payment_method_label' => $f->payment_method_label,
            'description' => $f->description,
            'amount_pence' => $f->amount_pence,
            'formatted_amount' => $f->formatted_amount,
            'is_recurring' => $f->is_recurring,
            'recurrence_frequency' => $f->recurrence_frequency,
            'recurrence_frequency_label' => $f->recurrence_frequency_label,
            'recurrence_iterations' => $f->recurrence_iterations,
            'recurrence_group_id' => $f->recurrence_group_id,
            'date' => $f->date->format('Y-m-d'),
            'notes' => $f->notes,
            'receipt' => $f->receipt_path ? [
                'url' => $f->receipt_url,
                'original_name' => $f->receipt_original_name,
                'mime_type' => $f->receipt_mime_type,
                'size_bytes' => $f->receipt_size_bytes,
                'status' => $f->receiptStatus()?->value,
                'thumbnail_url' => $f->receipt_thumbnail_url,
            ] : null,
            'created_at' => $f->created_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMileageLog(MileageLog $log): array
    {
        return [
            'id' => $log->id,
            'date' => $log->date->format('Y-m-d'),
            'vehicle_id' => $log->vehicle_id,
            'start_mileage' => $log->start_mileage,
            'end_mileage' => $log->end_mileage,
            'miles' => $log->miles,
            'is_complete' => $log->isComplete(),
            'finish_mileage_needed' => ! $log->isComplete(),
            'type' => $log->type,
            'type_label' => config("finances.mileage_types.{$log->type}"),
            'notes' => $log->notes,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }

    /**
     * Enum payload for the finance UI (dropdown options).
     *
     * Phase 7 additions:
     *  - `category_meta` exposes the join between DRIVE category slugs and HMRC
     *    bucket / method-dependent / selectable flags so the picker can grey
     *    Simplified-vehicle running costs and only show a vehicle dropdown for
     *    method-dependent rows.
     *  - `vehicles` is the instructor's active vehicle list (id, name, method).
     *
     * @return array<string, mixed>
     */
    private function financeConfigPayload(Instructor $instructor): array
    {
        $categoryMeta = DB::table('category_tax_mapping')
            ->get(['category', 'method_dependent', 'claimable', 'selectable_in_picker', 'itsa_bucket'])
            ->keyBy('category')
            ->map(fn ($row) => [
                'method_dependent' => (bool) $row->method_dependent,
                'claimable' => (bool) $row->claimable,
                'selectable_in_picker' => (bool) $row->selectable_in_picker,
                'itsa_bucket' => $row->itsa_bucket,
            ])
            ->all();

        $vehicles = $instructor->vehicles()
            ->whereNull('disposed_on')
            ->orderBy('display_name')
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'display_name' => $v->display_name,
                'method' => $v->method->value,
                'method_label' => $v->method->label(),
            ])
            ->all();

        return [
            'expense_categories' => config('finances.expense_categories', []),
            'payment_categories' => config('finances.payment_categories', []),
            'payment_methods' => config('finances.payment_methods', []),
            'mileage_types' => config('finances.mileage_types', []),
            'recurrence_frequencies' => config('finances.recurrence_frequencies', []),
            'recurrence' => [
                'max_iterations' => (int) config('finances.recurrence.max_iterations', 60),
            ],
            'receipt' => [
                'max_size_kb' => (int) config('finances.receipt.max_size_kb', 10240),
                'allowed_mimes' => config('finances.receipt.allowed_mimes', []),
            ],
            'category_meta' => $categoryMeta,
            'vehicles' => $vehicles,
        ];
    }

    /**
     * Update mileage for a completed lesson.
     */
    public function updateLessonMileage(Request $request, Instructor $instructor, Lesson $lesson): JsonResponse
    {
        $validated = $request->validate([
            'mileage' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $lesson = $this->instructorService->updateLessonMileage($lesson, $validated['mileage'] ?? null);

        return response()->json([
            'message' => 'Mileage updated successfully.',
            'mileage' => $lesson->mileage,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function packagePayload(Package $package): array
    {
        return [
            'id' => $package->id,
            'name' => $package->name,
            'description' => $package->description,
            'total_price_pence' => $package->total_price_pence,
            'lessons_count' => $package->lessons_count,
            'lesson_price_pence' => $package->lesson_price_pence,
            'formatted_total_price' => $package->formatted_total_price,
            'formatted_lesson_price' => $package->formatted_lesson_price,
            'booking_fee' => $package->booking_fee,
            'digital_fee' => $package->digital_fee,
            'total_price' => $package->total_price,
            'weekly_payment' => $package->weekly_payment,
            'allows_weekly_payment' => $package->allowsWeeklyPayment(),
            'active' => $package->active,
            'is_one_off' => (bool) $package->is_one_off,
            'visible_to_pupils' => $package->isVisibleToPupils(),
            'is_platform_package' => $package->isPlatformPackage(),
            'is_bespoke_package' => $package->isBespokePackage(),
        ];
    }

    private function assertPackageBelongsToInstructor(Instructor $instructor, Package $package): void
    {
        if ($package->instructor_id !== $instructor->id) {
            abort(403, 'This package does not belong to this instructor.');
        }
    }
}
