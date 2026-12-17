<?php

use App\Enums\UserRole;
use App\Http\Controllers\BirdConversationController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\StepOneController as BookingStepOneController;
use App\Http\Controllers\Booking\StepTwoController as BookingStepTwoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiscountCodeController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\GetAppController;
use App\Http\Controllers\GiftVoucherController;
use App\Http\Controllers\GiftVoucherPurchaseController;
use App\Http\Controllers\HazardPerceptionVideoController;
use App\Http\Controllers\Hmrc\Archive\ArchiveController;
use App\Http\Controllers\Hmrc\HmrcConnectionController;
use App\Http\Controllers\Hmrc\HmrcFraudHeadersController;
use App\Http\Controllers\Hmrc\HmrcHelloWorldController;
use App\Http\Controllers\Hmrc\Itsa\FinalDeclarationController;
use App\Http\Controllers\Hmrc\Itsa\ItsaController;
use App\Http\Controllers\Hmrc\Vat\VatController;
use App\Http\Controllers\Hmrc\Vehicles\VehicleController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InstructorCalendarFeedController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\InstructorMergeController;
use App\Http\Controllers\InstructorWelcomeLinkController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\LessonDeletionRequestController;
use App\Http\Controllers\LessonsBookedController;
use App\Http\Controllers\MobileStripeOnboardingController;
use App\Http\Controllers\Onboarding\OnboardingController;
use App\Http\Controllers\Onboarding\StepFiveController;
use App\Http\Controllers\Onboarding\StepFourController;
use App\Http\Controllers\Onboarding\StepOneController;
use App\Http\Controllers\Onboarding\StepSixController;
use App\Http\Controllers\Onboarding\StepThreeController;
use App\Http\Controllers\Onboarding\StepTwoController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentLinkCheckoutController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressTrackerController;
use App\Http\Controllers\PupilController;
use App\Http\Controllers\PushNotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\StripeSetupLinkController;
use App\Http\Controllers\StudentTransferController;
use App\Http\Controllers\SupportMessagesController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WorkflowController;
use App\Http\Middleware\EnsureInstructor;
use App\Http\Middleware\EnsureMtdEnrolled;
use App\Http\Middleware\EnsureOwner;
use App\Http\Middleware\RestrictInstructor;
use App\Http\Middleware\RestrictOwnerAccess;
use App\Http\Middleware\ValidateBookingEnquiryUuid;
use App\Http\Middleware\ValidateBookingStepAccess;
use App\Http\Middleware\ValidateEnquiryUuid;
use App\Http\Middleware\ValidateStepAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Site root enters a public flow by hostname. app.drive-plus.co.uk (and any
// host in config/onboarding.php entry_hosts) always starts /onboarding.
// Every other host, including app.just-drive.co.uk, starts /booking.
// Query params (e.g. ?gclid=…) are forwarded so ad tracking still arrives.
Route::get('/', function (Request $request) {
    $entryHosts = array_map(
        static fn (mixed $host): string => strtolower(trim((string) $host)),
        Arr::wrap(config('onboarding.entry_hosts', [])),
    );

    $routeName = in_array(strtolower($request->getHost()), $entryHosts, true)
        ? 'onboarding.start'
        : 'booking.start';

    return redirect()->route($routeName, $request->query());
})->name('home');

Route::get('/no-access', fn () => Inertia::render('NoAccess'))
    ->name('no-access');

// Public legal pages (linked from onboarding, booking and outgoing emails).
Route::get('/terms-of-service', fn () => Inertia::render('Legal/TermsOfService'))
    ->name('legal.terms');
Route::get('/instructor-terms', fn () => Inertia::render('Legal/InstructorPlatformTerms'))
    ->name('legal.instructor-terms');
Route::get('/privacy-policy', fn () => Inertia::render('Legal/PrivacyPolicy'))
    ->name('legal.privacy');
Route::get('/cookie-policy', fn () => Inertia::render('Legal/CookiePolicy'))
    ->name('legal.cookies');

// Subscribable instructor calendar (.ics). Polled by calendar apps with no
// session, so the web stack (session, CSRF, Inertia) is skipped.
Route::get('/calendar/feed/{token}.ics', [InstructorCalendarFeedController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{40}')
    ->withoutMiddleware('web')
    ->middleware('throttle:calendar-feed')
    ->name('calendar.feed');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', RestrictInstructor::class, RestrictOwnerAccess::class])
    ->name('dashboard');

// Main Application Routes
Route::middleware(['auth', 'verified', RestrictInstructor::class, RestrictOwnerAccess::class])->group(function () {
    Route::get('/instructors', [InstructorController::class, 'index'])
        ->name('instructors.index');
    Route::post('/instructors', [InstructorController::class, 'store'])
        ->name('instructors.store');
    Route::get('/instructors/csv-template', [InstructorController::class, 'downloadCsvTemplate'])
        ->name('instructors.csv-template');
    Route::post('/instructors/import-csv', [InstructorController::class, 'importCsv'])
        ->name('instructors.import-csv');
    Route::get('/instructors/export', [InstructorController::class, 'exportCsv'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.export');

    // Instructors' requests to delete past lessons (owners and the bookings team)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/instructors/lesson-deletion-requests', [LessonDeletionRequestController::class, 'index'])
            ->name('lesson-deletion-requests.index');
        Route::post('/instructors/lesson-deletion-requests/{lessonDeletionRequest}/approve', [LessonDeletionRequestController::class, 'approve'])
            ->name('lesson-deletion-requests.approve');
        Route::post('/instructors/lesson-deletion-requests/{lessonDeletionRequest}/reject', [LessonDeletionRequestController::class, 'reject'])
            ->name('lesson-deletion-requests.reject');
    });

    Route::get('/instructors/{instructor}', [InstructorController::class, 'show'])
        ->name('instructors.show');
    Route::put('/instructors/{instructor}', [InstructorController::class, 'update'])
        ->name('instructors.update');
    Route::put('/instructors/{instructor}/availability-status', [InstructorController::class, 'updateAvailabilityStatus'])
        ->name('instructors.availability-status.update');
    Route::post('/instructors/{instructor}/profile-picture', [InstructorController::class, 'updateProfilePicture'])
        ->name('instructors.profile-picture.update');
    Route::delete('/instructors/{instructor}/profile-picture', [InstructorController::class, 'deleteProfilePicture'])
        ->name('instructors.profile-picture.destroy');
    Route::get('/instructors/{instructor}/packages', [InstructorController::class, 'packages'])
        ->name('instructors.packages');
    Route::post('/instructors/{instructor}/packages', [InstructorController::class, 'createPackage'])
        ->name('instructors.packages.store');
    Route::delete('/instructors/{instructor}/packages/{package}', [InstructorController::class, 'deactivatePackage'])
        ->name('instructors.packages.destroy');
    Route::patch('/instructors/{instructor}/packages/{package}/restore', [InstructorController::class, 'reactivatePackage'])
        ->name('instructors.packages.restore');
    Route::get('/instructors/{instructor}/locations', [InstructorController::class, 'locations'])
        ->name('instructors.locations');

    // Coverage area mutations and CSV import/export are admin (owner) only.
    // Instructors can still view their own coverage via the GET above.
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::put('/instructors/{instructor}/price-uplift', [InstructorController::class, 'updatePriceUplift'])
            ->name('instructors.price-uplift.update');
        Route::post('/instructors/{instructor}/locations', [InstructorController::class, 'storeLocation'])
            ->name('instructors.locations.store');
        Route::delete('/instructors/{instructor}/locations/{location}', [InstructorController::class, 'destroyLocation'])
            ->name('instructors.locations.destroy');
        Route::get('/instructors/{instructor}/locations-export', [InstructorController::class, 'exportLocationsCsv'])
            ->name('instructors.locations.export');
        Route::post('/instructors/{instructor}/locations-import', [InstructorController::class, 'importLocationsCsv'])
            ->name('instructors.locations.import');
    });
    Route::get('/instructors/{instructor}/calendar', [InstructorController::class, 'calendar'])
        ->name('instructors.calendar');
    Route::post('/instructors/{instructor}/calendar/items', [InstructorController::class, 'storeCalendarItem'])
        ->name('instructors.calendar.items.store');
    Route::post('/instructors/{instructor}/calendar/fill-slots', [InstructorController::class, 'fillAvailableSlots'])
        ->name('instructors.calendar.fill-slots');
    Route::put('/instructors/{instructor}/calendar/items/{calendarItem}', [InstructorController::class, 'updateCalendarItem'])
        ->name('instructors.calendar.items.update');
    Route::delete('/instructors/{instructor}/calendar/items/{calendarItem}', [InstructorController::class, 'destroyCalendarItem'])
        ->name('instructors.calendar.items.destroy');
    Route::put('/instructors/{instructor}/calendar/items/{calendarItem}/travel-time', [InstructorController::class, 'updateTravelTime'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.calendar.items.travel-time.update');
    Route::post('/instructors/{instructor}/calendar/items/{calendarItem}/bank', [InstructorController::class, 'bankCalendarItem'])
        ->name('instructors.calendar.items.bank');
    Route::get('/instructors/{instructor}/lesson-cancellation-reasons', [InstructorController::class, 'cancellationReasons'])
        ->name('instructors.lesson-cancellation-reasons.index');
    Route::post('/instructors/{instructor}/calendar/items/{calendarItem}/offers', [InstructorController::class, 'storeSlotOffer'])
        ->name('instructors.calendar.items.offers.store');
    Route::delete('/instructors/{instructor}/calendar/items/{calendarItem}/offers', [InstructorController::class, 'destroySlotOffer'])
        ->name('instructors.calendar.items.offers.destroy');
    Route::patch('/instructors/{instructor}/lessons/{lesson}/mileage', [InstructorController::class, 'updateLessonMileage'])
        ->name('instructors.lessons.mileage.update');
    Route::post('/instructors/{instructor}/calendar-feed/reset', [InstructorCalendarFeedController::class, 'reset'])
        ->name('instructors.calendar-feed.reset');

    // Stripe Connect Onboarding Routes
    Route::post('/instructors/{instructor}/stripe/onboarding/start', [InstructorController::class, 'startStripeOnboarding'])
        ->name('instructors.stripe.onboarding.start');
    Route::post('/instructors/{instructor}/stripe/onboarding/refresh', [InstructorController::class, 'refreshStripeOnboarding'])
        ->name('instructors.stripe.onboarding.refresh');
    Route::post('/instructors/{instructor}/stripe/setup-link', [InstructorController::class, 'sendStripeSetupLink'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.stripe.setup-link');
    Route::post('/instructors/{instructor}/stripe/reset', [InstructorController::class, 'resetStripe'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.stripe.reset');
    Route::get('/instructors/{instructor}/stripe/onboarding/return', [InstructorController::class, 'returnFromStripeOnboarding'])
        ->name('instructors.stripe.onboarding.return');
    Route::get('/instructors/{instructor}/stripe/status', [InstructorController::class, 'stripeStatus'])
        ->name('instructors.stripe.status');
    Route::delete('/instructors/{instructor}', [InstructorController::class, 'destroy'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.destroy');
    Route::post('/instructors/{instructor}/cancel-deletion', [InstructorController::class, 'cancelDeletion'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.cancel-deletion');
    Route::get('/instructors/{instructor}/activity-logs', [InstructorController::class, 'activityLogs'])
        ->name('instructors.activity-logs');
    Route::get('/instructors/{instructor}/payouts', [InstructorController::class, 'payouts'])
        ->name('instructors.payouts');
    Route::get('/instructors/{instructor}/cash-lessons', [InstructorController::class, 'cashLessons'])
        ->name('instructors.cash-lessons');
    Route::post('/instructors/{instructor}/payouts/{payout}/mark-paid', [InstructorController::class, 'markPayoutPaid'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.payouts.mark-paid');
    Route::get('/instructors/{instructor}/pupils', [InstructorController::class, 'pupils'])
        ->name('instructors.pupils');
    Route::post('/instructors/{instructor}/broadcast-message', [InstructorController::class, 'broadcastMessage'])
        ->name('instructors.broadcast-message');
    Route::post('/instructors/{instructor}/pupils', [InstructorController::class, 'storePupil'])
        ->name('instructors.pupils.store');

    // Instructor Emergency Contacts
    Route::get('/instructors/{instructor}/contacts', [InstructorController::class, 'contacts'])
        ->name('instructors.contacts');
    Route::post('/instructors/{instructor}/contacts', [InstructorController::class, 'storeContact'])
        ->name('instructors.contacts.store');
    Route::put('/instructors/{instructor}/contacts/{contact}', [InstructorController::class, 'updateContact'])
        ->name('instructors.contacts.update');
    Route::delete('/instructors/{instructor}/contacts/{contact}', [InstructorController::class, 'deleteContact'])
        ->name('instructors.contacts.destroy');
    Route::patch('/instructors/{instructor}/contacts/{contact}/primary', [InstructorController::class, 'setPrimaryContact'])
        ->name('instructors.contacts.primary');
    Route::put('/instructors/{instructor}/password', [InstructorController::class, 'updatePassword'])
        ->name('instructors.password.update');
    Route::post('/instructors/{instructor}/resend-invite', [InstructorController::class, 'resendWelcomeEmail'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.resend-invite');
    Route::post('/instructors/{instructor}/app-onboarding/complete', [InstructorController::class, 'forceCompleteAppOnboarding'])
        ->middleware(EnsureOwner::class)
        ->name('instructors.app-onboarding.complete');

    // Instructor Progress Tracker (framework CRUD — axios-fed)
    Route::get('/instructors/{instructor}/progress-tracker/framework', [ProgressTrackerController::class, 'framework'])
        ->name('instructors.progress-tracker.framework');
    Route::post('/instructors/{instructor}/progress-tracker/categories', [ProgressTrackerController::class, 'storeCategory'])
        ->name('instructors.progress-tracker.categories.store');
    Route::put('/instructors/{instructor}/progress-tracker/categories/{category}', [ProgressTrackerController::class, 'updateCategory'])
        ->name('instructors.progress-tracker.categories.update');
    Route::delete('/instructors/{instructor}/progress-tracker/categories/{category}', [ProgressTrackerController::class, 'destroyCategory'])
        ->name('instructors.progress-tracker.categories.destroy');
    Route::post('/instructors/{instructor}/progress-tracker/categories/reorder', [ProgressTrackerController::class, 'reorderCategories'])
        ->name('instructors.progress-tracker.categories.reorder');
    Route::post('/instructors/{instructor}/progress-tracker/categories/{category}/subcategories', [ProgressTrackerController::class, 'storeSubcategory'])
        ->name('instructors.progress-tracker.subcategories.store');
    Route::put('/instructors/{instructor}/progress-tracker/subcategories/{subcategory}', [ProgressTrackerController::class, 'updateSubcategory'])
        ->name('instructors.progress-tracker.subcategories.update');
    Route::delete('/instructors/{instructor}/progress-tracker/subcategories/{subcategory}', [ProgressTrackerController::class, 'destroySubcategory'])
        ->name('instructors.progress-tracker.subcategories.destroy');
    Route::post('/instructors/{instructor}/progress-tracker/categories/{category}/subcategories/reorder', [ProgressTrackerController::class, 'reorderSubcategories'])
        ->name('instructors.progress-tracker.subcategories.reorder');

    // Instructor Finances
    Route::get('/instructors/{instructor}/finances', [InstructorController::class, 'finances'])
        ->name('instructors.finances');
    Route::post('/instructors/{instructor}/finances', [InstructorController::class, 'storeFinance'])
        ->name('instructors.finances.store');
    Route::put('/instructors/{instructor}/finances/{finance}', [InstructorController::class, 'updateFinance'])
        ->name('instructors.finances.update');
    Route::delete('/instructors/{instructor}/finances/{finance}', [InstructorController::class, 'destroyFinance'])
        ->name('instructors.finances.destroy');
    Route::post('/instructors/{instructor}/finances/{finance}/receipt', [InstructorController::class, 'uploadFinanceReceipt'])
        ->name('instructors.finances.receipt.upload');
    Route::delete('/instructors/{instructor}/finances/{finance}/receipt', [InstructorController::class, 'destroyFinanceReceipt'])
        ->name('instructors.finances.receipt.destroy');

    // Instructor Mileage Logs
    Route::get('/instructors/{instructor}/mileage', [InstructorController::class, 'mileage'])
        ->name('instructors.mileage');
    Route::post('/instructors/{instructor}/mileage', [InstructorController::class, 'storeMileage'])
        ->name('instructors.mileage.store');
    Route::put('/instructors/{instructor}/mileage/{mileageLog}', [InstructorController::class, 'updateMileage'])
        ->name('instructors.mileage.update');
    Route::delete('/instructors/{instructor}/mileage/{mileageLog}', [InstructorController::class, 'destroyMileage'])
        ->name('instructors.mileage.destroy');

    Route::get('/packages', [PackageController::class, 'index'])
        ->name('packages.index');
    Route::post('/packages', [PackageController::class, 'store'])
        ->name('packages.store');
    Route::put('/packages/{package}', [PackageController::class, 'update'])
        ->name('packages.update');
    Route::delete('/packages/{package}', [PackageController::class, 'destroy'])
        ->name('packages.destroy');

    // Discount Codes
    Route::get('/discount-codes', [DiscountCodeController::class, 'index'])
        ->name('discount-codes.index');
    Route::post('/discount-codes', [DiscountCodeController::class, 'store'])
        ->name('discount-codes.store');
    Route::patch('/discount-codes/{discountCode}/active', [DiscountCodeController::class, 'setActive'])
        ->name('discount-codes.set-active');

    // Gift Vouchers (same access as Discount Codes; manual credit is owner-only)
    Route::get('/gift-vouchers', [GiftVoucherController::class, 'index'])
        ->name('gift-vouchers.index');
    // A learner's credit, read-only, for all owners incl. restricted owners
    // (bookings team). Under pupils/ so RestrictOwnerAccess lets restricted
    // owners in and RestrictInstructor keeps instructors out.
    Route::get('/pupils/{student}/gift-credit', [GiftVoucherController::class, 'learnerCredit'])
        ->middleware(EnsureOwner::class)
        ->whereNumber('student')
        ->name('pupils.gift-credit');
    Route::post('/gift-vouchers/learners/{student}/credit', [GiftVoucherController::class, 'addCredit'])
        ->middleware(EnsureOwner::class)
        ->whereNumber('student')
        ->name('gift-vouchers.learner-credit.store');
    Route::get('/gift-vouchers/{giftVoucher}', [GiftVoucherController::class, 'show'])
        ->whereNumber('giftVoucher')
        ->name('gift-vouchers.admin.show');
    Route::post('/gift-vouchers/{giftVoucher}/resend', [GiftVoucherController::class, 'resend'])
        ->whereNumber('giftVoucher')
        ->name('gift-vouchers.resend');
    Route::post('/gift-vouchers/{giftVoucher}/cancel', [GiftVoucherController::class, 'cancel'])
        ->whereNumber('giftVoucher')
        ->name('gift-vouchers.cancel');
    Route::post('/gift-vouchers/{giftVoucher}/refund', [GiftVoucherController::class, 'refund'])
        ->whereNumber('giftVoucher')
        ->name('gift-vouchers.refund');

    Route::get('/pupils', [PupilController::class, 'index'])
        ->name('pupils.index');
    Route::get('/pupils/export', [PupilController::class, 'exportCsv'])
        ->name('pupils.export-csv');
    Route::post('/pupils/{student}/assign-instructor', [PupilController::class, 'assignInstructor'])
        ->name('pupils.assign-instructor');
    Route::get('/students/{student}', [PupilController::class, 'show'])
        ->name('students.show');
    Route::put('/students/{student}', [PupilController::class, 'update'])
        ->name('students.update');
    Route::get('/students/{student}/activity-logs', [PupilController::class, 'activityLogs'])
        ->name('students.activity-logs');

    // Student Emergency Contacts
    Route::get('/students/{student}/contacts', [PupilController::class, 'contacts'])
        ->name('students.contacts');
    Route::post('/students/{student}/contacts', [PupilController::class, 'storeContact'])
        ->name('students.contacts.store');
    Route::put('/students/{student}/contacts/{contact}', [PupilController::class, 'updateContact'])
        ->name('students.contacts.update');
    Route::delete('/students/{student}/contacts/{contact}', [PupilController::class, 'deleteContact'])
        ->name('students.contacts.destroy');
    Route::patch('/students/{student}/contacts/{contact}/primary', [PupilController::class, 'setPrimaryContact'])
        ->name('students.contacts.primary');
    Route::post('/students/{student}/contacts/auto-create', [PupilController::class, 'autoCreateEmergencyContact'])
        ->name('students.contacts.auto-create');

    // Student Notes — instructors manage regular notes for their own pupils;
    // internal (admin-only) notes are enforced per-request in PupilController
    Route::get('/students/{student}/notes', [PupilController::class, 'notes'])
        ->name('students.notes');
    Route::post('/students/{student}/notes', [PupilController::class, 'storeNote'])
        ->name('students.notes.store');
    Route::delete('/students/{student}/notes/{note}', [PupilController::class, 'deleteNote'])
        ->name('students.notes.destroy');

    // Student Messages
    Route::get('/students/{student}/messages', [PupilController::class, 'messages'])
        ->name('students.messages');
    Route::post('/students/{student}/messages', [PupilController::class, 'sendMessage'])
        ->name('students.messages.store');

    // Student Payments
    Route::get('/students/{student}/payments', [PupilController::class, 'payments'])
        ->name('students.payments');

    // Student Orders
    Route::get('/students/{student}/available-slots', [PupilController::class, 'availableSlots'])
        ->name('students.available-slots');
    Route::post('/students/{student}/orders', [PupilController::class, 'storeOrder'])
        ->name('students.orders.store');

    // Student Lessons
    Route::get('/students/{student}/discounts', [PupilController::class, 'discounts'])
        ->name('students.discounts');
    Route::get('/students/{student}/lessons', [PupilController::class, 'lessons'])
        ->name('students.lessons');
    Route::post('/students/{student}/lessons/{lesson}/sign-off', [PupilController::class, 'signOffLesson'])
        ->name('students.lessons.sign-off');
    Route::post('/students/{student}/lessons/{lesson}/resend-invoice', [PupilController::class, 'resendLessonInvoice'])
        ->name('students.lessons.resend-invoice');
    Route::post('/students/{student}/lessons/{lesson}/rebook', [PupilController::class, 'rebookBankedLesson'])
        ->name('students.lessons.rebook');
    Route::post('/students/{student}/lessons/{lesson}/cancel-banked', [PupilController::class, 'cancelBankedLesson'])
        ->name('students.lessons.cancel-banked');
    Route::post('/students/{student}/lessons/{lesson}/delete-signed-off', [PupilController::class, 'deleteSignedOffLesson'])
        ->middleware(EnsureOwner::class)
        ->name('students.lessons.delete-signed-off');
    Route::post('/students/{student}/lessons/{lesson}/return-to-pupil', [PupilController::class, 'returnLessonToPupil'])
        ->middleware(EnsureOwner::class)
        ->name('students.lessons.return-to-pupil');
    Route::post('/students/{student}/orders/{order}/alternative-payment', [PupilController::class, 'confirmAlternativePayment'])
        ->name('students.orders.alternative-payment');

    // Student Pickup Points
    Route::get('/students/{student}/pickup-points', [PupilController::class, 'pickupPoints'])
        ->name('students.pickup-points');
    Route::post('/students/{student}/pickup-points', [PupilController::class, 'storePickupPoint'])
        ->name('students.pickup-points.store');
    Route::put('/students/{student}/pickup-points/{pickupPoint}', [PupilController::class, 'updatePickupPoint'])
        ->name('students.pickup-points.update');
    Route::delete('/students/{student}/pickup-points/{pickupPoint}', [PupilController::class, 'deletePickupPoint'])
        ->name('students.pickup-points.destroy');
    Route::patch('/students/{student}/pickup-points/{pickupPoint}/default', [PupilController::class, 'setDefaultPickupPoint'])
        ->name('students.pickup-points.default');

    // Student Progress Tracker (same data and save logic as the mobile app)
    Route::get('/students/{student}/progress', [ProgressTrackerController::class, 'studentProgress'])
        ->name('students.progress');
    Route::post('/students/{student}/progress', [ProgressTrackerController::class, 'saveStudentProgress'])
        ->name('students.progress.store');

    // Student Checklist
    Route::get('/students/{student}/checklist', [PupilController::class, 'checklist'])
        ->name('students.checklist');
    Route::patch('/students/{student}/checklist/{checklistItem}', [PupilController::class, 'toggleChecklistItem'])
        ->name('students.checklist.toggle');

    // Student Status & Management
    Route::patch('/students/{student}/status', [PupilController::class, 'updateStatus'])
        ->name('students.status.update');
    Route::patch('/students/{student}/cash-payments', [PupilController::class, 'updateCashPayments'])
        ->name('students.cash-payments.update');
    Route::delete('/students/{student}/remove', [PupilController::class, 'removeStudent'])
        ->name('students.remove');
    Route::delete('/students/{student}', [PupilController::class, 'destroy'])
        ->name('students.destroy');
    Route::put('/students/{student}/password', [PupilController::class, 'updatePassword'])
        ->name('students.password.update');
    Route::post('/students/{student}/resend-invite', [PupilController::class, 'resendInvite'])
        ->name('students.resend-invite');

    Route::get('/teams', [TeamController::class, 'index'])
        ->name('teams.index');
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');
    Route::get('/reports/availability', [ReportController::class, 'availability'])
        ->name('reports.availability');
    Route::get('/reports/availability/export', [ReportController::class, 'exportAvailability'])
        ->name('reports.availability.export');
    Route::get('/reports/low-availability', [ReportController::class, 'lowAvailability'])
        ->name('reports.low-availability');
    Route::get('/reports/low-availability/export', [ReportController::class, 'exportLowAvailability'])
        ->name('reports.low-availability.export');
    Route::get('/reports/instructor-status-changes', [ReportController::class, 'instructorStatusChanges'])
        ->name('reports.instructor-status-changes');
    Route::get('/reports/instructor-status-changes/export', [ReportController::class, 'exportInstructorStatusChanges'])
        ->name('reports.instructor-status-changes.export');
    Route::get('/reports/instructor-availability-status', [ReportController::class, 'instructorAvailabilityStatus'])
        ->name('reports.instructor-availability-status');
    Route::get('/reports/instructor-availability-status/export', [ReportController::class, 'exportInstructorAvailabilityStatus'])
        ->name('reports.instructor-availability-status.export');
    Route::get('/reports/invoice-due', [ReportController::class, 'invoiceDue'])
        ->name('reports.invoice-due');
    Route::get('/reports/invoice-due/export', [ReportController::class, 'exportInvoiceDue'])
        ->name('reports.invoice-due.export');
    Route::get('/reports/cancelled-lessons', [ReportController::class, 'cancelledLessons'])
        ->name('reports.cancelled-lessons');
    Route::get('/reports/cancelled-lessons/export', [ReportController::class, 'exportCancelledLessons'])
        ->name('reports.cancelled-lessons.export');
    Route::get('/reports/clashes', [ReportController::class, 'clashes'])
        ->name('reports.clashes');
    Route::get('/reports/clashes/export', [ReportController::class, 'exportClashes'])
        ->name('reports.clashes.export');
    Route::post('/reports/clashes/{lesson}/confirm', [ReportController::class, 'confirmClash'])
        ->name('reports.clashes.confirm');
    Route::get('/reports/off-slot-lessons', [ReportController::class, 'offSlotLessons'])
        ->name('reports.off-slot-lessons');
    Route::get('/reports/banked-lessons', [ReportController::class, 'bankedLessons'])
        ->name('reports.banked-lessons');
    Route::get('/reports/banked-lessons/export', [ReportController::class, 'exportBankedLessons'])
        ->name('reports.banked-lessons.export');
    Route::get('/reports/discount-codes', [ReportController::class, 'discountCodes'])
        ->name('reports.discount-codes');
    Route::get('/reports/discount-codes/export', [ReportController::class, 'exportDiscountCodes'])
        ->name('reports.discount-codes.export');
    Route::get('/reports/gift-vouchers', [ReportController::class, 'giftVouchers'])
        ->name('reports.gift-vouchers');
    Route::get('/reports/gift-vouchers/export', [ReportController::class, 'exportGiftVouchers'])
        ->name('reports.gift-vouchers.export');
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/reports/fees-and-guarantees-due', [ReportController::class, 'feesAndGuaranteesDue'])
            ->name('reports.fees-and-guarantees-due');
        Route::get('/reports/fees-and-guarantees-due/export', [ReportController::class, 'exportFeesAndGuaranteesDue'])
            ->name('reports.fees-and-guarantees-due.export');
        Route::get('/reports/instructor-packages', [ReportController::class, 'instructorPackages'])
            ->name('reports.instructor-packages');
        Route::get('/reports/instructor-packages/export', [ReportController::class, 'exportInstructorPackages'])
            ->name('reports.instructor-packages.export');
    });
    // Push Notifications (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/push-notifications', [PushNotificationController::class, 'index'])
            ->name('push-notifications.index');
        Route::post('/push-notifications', [PushNotificationController::class, 'store'])
            ->name('push-notifications.store');
    });

    // Email templates (Owner Only) — view/edit instructor and learner copy
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/email-templates', [EmailTemplateController::class, 'index'])
            ->name('email-templates.index');
        Route::put('/email-templates/{emailTemplate}', [EmailTemplateController::class, 'update'])
            ->name('email-templates.update');
        Route::post('/email-templates/{emailTemplate}/restore', [EmailTemplateController::class, 'restore'])
            ->name('email-templates.restore');
        Route::post('/email-templates/{key}/preview', [EmailTemplateController::class, 'preview'])
            ->name('email-templates.preview');
    });

    // Workflows (Owner Only) — plain-English reference of every journey and what it sends
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/workflows', [WorkflowController::class, 'index'])
            ->name('workflows.index');
    });

    // Support Messages (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/support-messages', [SupportMessagesController::class, 'index'])
            ->name('support-messages.index');
        Route::post('/support-messages/{user}', [SupportMessagesController::class, 'store'])
            ->name('support-messages.store');
        Route::post('/support-messages/{user}/archive', [SupportMessagesController::class, 'archive'])
            ->name('support-messages.archive');
        Route::post('/support-messages/{user}/reopen', [SupportMessagesController::class, 'reopen'])
            ->name('support-messages.reopen');
    });

    // Resources (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/resources', [ResourceController::class, 'index'])
            ->name('resources.index');
        Route::get('/resources/folders/root/contents', [ResourceController::class, 'getFolderContents'])
            ->name('resources.folders.root-contents');
        Route::get('/resources/folders/{folder}/contents', [ResourceController::class, 'getFolderContents'])
            ->name('resources.folders.contents');
        Route::post('/resources/folders', [ResourceController::class, 'storeFolder'])
            ->name('resources.folders.store');
        Route::put('/resources/folders/{folder}', [ResourceController::class, 'updateFolder'])
            ->name('resources.folders.update');
        Route::delete('/resources/folders/{folder}', [ResourceController::class, 'destroyFolder'])
            ->name('resources.folders.destroy');
        Route::post('/resources/folders/root/reorder', [ResourceController::class, 'reorderFolders'])
            ->name('resources.folders.root-reorder');
        Route::post('/resources/folders/{folder}/reorder', [ResourceController::class, 'reorderFolders'])
            ->name('resources.folders.reorder');
        Route::post('/resources/folders/{folder}/resources/reorder', [ResourceController::class, 'reorderResources'])
            ->name('resources.folders.resources.reorder');
        Route::post('/resources/files', [ResourceController::class, 'storeResource'])
            ->name('resources.files.store');
        Route::get('/resources/files/{resource}/url', [ResourceController::class, 'getFileUrl'])
            ->name('resources.files.url');
        Route::put('/resources/files/{resource}', [ResourceController::class, 'updateResource'])
            ->name('resources.files.update');
        Route::delete('/resources/files/{resource}', [ResourceController::class, 'destroyResource'])
            ->name('resources.files.destroy');
        Route::get('/resources/csv-template', [ResourceController::class, 'downloadCsvTemplate'])
            ->name('resources.csv-template');
        Route::post('/resources/import-csv', [ResourceController::class, 'importCsv'])
            ->name('resources.import-csv');
    });

    // Hazard Perception Videos (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/hazard-perception', [HazardPerceptionVideoController::class, 'index'])
            ->name('hazard-perception.index');
        Route::get('/hazard-perception/videos', [HazardPerceptionVideoController::class, 'list'])
            ->name('hazard-perception.videos.list');
        Route::post('/hazard-perception/videos', [HazardPerceptionVideoController::class, 'store'])
            ->name('hazard-perception.videos.store');
        Route::put('/hazard-perception/videos/{hazardPerceptionVideo}', [HazardPerceptionVideoController::class, 'update'])
            ->name('hazard-perception.videos.update');
        Route::delete('/hazard-perception/videos/{hazardPerceptionVideo}', [HazardPerceptionVideoController::class, 'destroy'])
            ->name('hazard-perception.videos.destroy');
    });

    // Student Transfers (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/student-transfers', [StudentTransferController::class, 'index'])
            ->name('student-transfers.index');
        Route::get('/student-transfers/search-students', [StudentTransferController::class, 'searchStudents'])
            ->name('student-transfers.search-students');
        Route::get('/student-transfers/search-instructors', [StudentTransferController::class, 'searchInstructors'])
            ->name('student-transfers.search-instructors');
        Route::get('/student-transfers/preview', [StudentTransferController::class, 'preview'])
            ->name('student-transfers.preview');
        Route::get('/student-transfers/free-slots', [StudentTransferController::class, 'freeSlots'])
            ->name('student-transfers.free-slots');
        Route::post('/student-transfers/book-slot', [StudentTransferController::class, 'bookSlot'])
            ->name('student-transfers.book-slot');
        Route::post('/student-transfers', [StudentTransferController::class, 'store'])
            ->name('student-transfers.store');
    });

    // Instructor account merge (full-access owners only: not in RestrictOwnerAccess::ALLOWED_PATHS)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/instructor-merges', [InstructorMergeController::class, 'index'])
            ->name('instructor-merges.index');
        Route::get('/instructor-merges/search-instructors', [InstructorMergeController::class, 'searchInstructors'])
            ->name('instructor-merges.search-instructors');
        Route::get('/instructor-merges/preview', [InstructorMergeController::class, 'preview'])
            ->name('instructor-merges.preview');
        Route::post('/instructor-merges', [InstructorMergeController::class, 'store'])
            ->name('instructor-merges.store');
    });

    // Owner Access — full-access owners toggle other owners between all/restricted.
    // Restricted owners never reach these routes (RestrictOwnerAccess).
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/owners', [OwnerController::class, 'index'])
            ->name('owners.index');
        Route::post('/owners', [OwnerController::class, 'store'])
            ->name('owners.store');
        Route::patch('/owners/{user}/access', [OwnerController::class, 'updateAccess'])
            ->name('owners.access.update');
    });

    // Data Import — legacy-system bundles (Owner Only)
    Route::middleware([EnsureOwner::class])->group(function () {
        Route::get('/imports', [ImportController::class, 'index'])
            ->name('imports.index');
        Route::get('/imports/template', [ImportController::class, 'template'])
            ->name('imports.template');
        Route::post('/imports/check', [ImportController::class, 'check'])
            ->name('imports.check');
        Route::post('/imports/check-export', [ImportController::class, 'checkExport'])
            ->name('imports.check-export');
        Route::post('/imports', [ImportController::class, 'store'])
            ->name('imports.store');
        Route::get('/imports/runs/{importRun}', [ImportController::class, 'show'])
            ->name('imports.runs.show');
        Route::post('/imports/welcome-emails', [ImportController::class, 'welcomeEmails'])
            ->name('imports.welcome-emails');
    });

    Route::get('/integrations', [IntegrationController::class, 'index'])
        ->name('integrations.index');

    // Bird AI Employee conversation history (Conversations API)
    Route::get('/integrations/bird', [BirdConversationController::class, 'index'])
        ->name('integrations.bird');
    Route::get('/integrations/bird/conversations', [BirdConversationController::class, 'conversations'])
        ->name('integrations.bird.conversations');
    Route::get('/integrations/bird/conversations/{conversationId}/messages', [BirdConversationController::class, 'messages'])
        ->name('integrations.bird.messages');
    Route::get('/integrations/bird/messages', [BirdConversationController::class, 'allMessages'])
        ->name('integrations.bird.messages.all');
    Route::post('/integrations/bird/sync', [BirdConversationController::class, 'sync'])
        ->name('integrations.bird.sync');

    Route::get('/lessons-booked', [LessonsBookedController::class, 'index'])
        ->name('lessons-booked.index');

    Route::get('/enquiries', [EnquiryController::class, 'index'])
        ->name('enquiries.index');
    Route::get('/enquiries/export', [EnquiryController::class, 'exportCsv'])
        ->name('enquiries.export-csv');
});

// HMRC Making Tax Digital — instructor-only
Route::middleware(['auth', 'verified', EnsureInstructor::class])
    ->prefix('hmrc')
    ->name('hmrc.')
    ->group(function () {
        Route::get('/', [HmrcConnectionController::class, 'index'])->name('index');
        Route::get('/connect', [HmrcConnectionController::class, 'connect'])->name('connect');
        Route::get('/oauth/callback', [HmrcConnectionController::class, 'callback'])->name('callback');
        Route::post('/disconnect', [HmrcConnectionController::class, 'disconnect'])->name('disconnect');
        Route::post('/tax-profile', [HmrcConnectionController::class, 'updateTaxProfile'])->name('tax-profile.update');
        Route::post('/fingerprint', [HmrcFraudHeadersController::class, 'storeFingerprint'])->name('fingerprint.store');
        Route::post('/test/hello-world', HmrcHelloWorldController::class)->name('test.hello-world');
        Route::post('/test/fraud-headers', [HmrcFraudHeadersController::class, 'validate'])->name('test.fraud-headers');

        Route::prefix('archive')->name('archive.')->group(function () {
            Route::get('/', [ArchiveController::class, 'index'])->name('index');
            Route::get('/summary', [ArchiveController::class, 'summary'])->name('summary');
            Route::post('/', [ArchiveController::class, 'store'])->name('store');
            Route::post('/{archive}/regenerate', [ArchiveController::class, 'regenerate'])->name('regenerate');
            Route::post('/{archive}/email-link', [ArchiveController::class, 'emailLink'])->name('email-link');
        });

        Route::prefix('vehicles')->name('vehicles.')->group(function () {
            Route::get('/', [VehicleController::class, 'index'])->name('index');
            Route::post('/', [VehicleController::class, 'store'])->name('store');
            Route::post('/backfill-primary', [VehicleController::class, 'backfillPrimary'])->name('backfill');
            Route::post('/review-insurance', [VehicleController::class, 'reviewInsurance'])->name('review-insurance');
            Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
            Route::delete('/{vehicle}', [VehicleController::class, 'dispose'])->name('dispose');
            Route::post('/{vehicle}/switch-method', [VehicleController::class, 'switchMethod'])->name('switch-method');
            Route::get('/{vehicle}/compare', [VehicleController::class, 'compare'])->name('compare');
        });

        Route::prefix('vat')->name('vat.')->group(function () {
            Route::get('/', [VatController::class, 'index'])->name('index');
            Route::post('/sync-obligations', [VatController::class, 'syncObligations'])->name('sync-obligations');
            Route::get('/{periodKey}/period', [VatController::class, 'period'])
                ->where('periodKey', '.+')
                ->name('period');
            Route::post('/{periodKey}/period', [VatController::class, 'store'])
                ->where('periodKey', '.+')
                ->name('store');
        });

        Route::prefix('itsa')->name('itsa.')->group(function () {
            Route::get('/', [ItsaController::class, 'index'])->name('index');
            Route::post('/refresh-status', [ItsaController::class, 'refreshStatus'])->name('refresh-status');
            Route::post('/sync-obligations', [ItsaController::class, 'syncObligations'])->name('sync-obligations');

            Route::middleware(EnsureMtdEnrolled::class)->group(function () {
                Route::get('/{businessId}/period/{periodKey}/prefill', [ItsaController::class, 'prefill'])
                    ->where('periodKey', '.+')
                    ->name('prefill');
                Route::get('/{businessId}/period/{periodKey}', [ItsaController::class, 'period'])
                    ->where('periodKey', '.+')
                    ->name('period');
                Route::post('/{businessId}/period/{periodKey}', [ItsaController::class, 'store'])
                    ->where('periodKey', '.+')
                    ->name('store');
                Route::put('/quarterly-updates/{quarterlyUpdate}', [ItsaController::class, 'amend'])->name('amend');

                Route::prefix('final-declaration')->name('final-declaration.')->group(function () {
                    Route::get('/{taxYear}', [FinalDeclarationController::class, 'index'])->name('index');
                    Route::get('/{taxYear}/step/{type}', [FinalDeclarationController::class, 'step'])->name('step');
                    Route::post('/{taxYear}/step/{type}', [FinalDeclarationController::class, 'storeStep'])->name('step.store');
                    Route::post('/{taxYear}/calculate', [FinalDeclarationController::class, 'triggerCalculation'])->name('calculate');
                    Route::get('/{taxYear}/calculation/{calculation}', [FinalDeclarationController::class, 'showCalculation'])->name('calculation');
                    Route::get('/{taxYear}/calculation/{calculation}/poll', [FinalDeclarationController::class, 'pollCalculation'])->name('calculation.poll');
                    Route::post('/{taxYear}/submit/{calculation}', [FinalDeclarationController::class, 'submit'])->name('submit');
                });
            });
        });
    });

// Year-end archive download — accepts signed URLs from the Mandrill email
// (no session required); in-session access falls back to an instructor-owner
// check inside the controller.
Route::get('/hmrc/archive/{archive}/download', [ArchiveController::class, 'download'])
    ->name('hmrc.archive.download');

// Public mobile-app brochure (linked from welcome email)
Route::get('/get-app', [GetAppController::class, 'index'])
    ->name('get-app');

// Public gift voucher page (no account needed; shareable link)
Route::get('/gift-vouchers/buy', [GiftVoucherPurchaseController::class, 'show'])
    ->name('gift-vouchers.show');
Route::post('/gift-vouchers/buy', [GiftVoucherPurchaseController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('gift-vouchers.store');
Route::get('/gift-vouchers/thank-you', [GiftVoucherPurchaseController::class, 'success'])
    ->name('gift-vouchers.success');

// Onboarding Routes (Public - no auth required)
// Entry point — creates new enquiry
Route::get('/onboarding', [OnboardingController::class, 'start'])
    ->name('onboarding.start');

// Step routes — protected by middleware
Route::prefix('/onboarding/{uuid}')
    ->middleware([ValidateEnquiryUuid::class, ValidateStepAccess::class])
    ->group(function () {

        // Step 1: Initial Details
        Route::get('/step/1', [StepOneController::class, 'show'])
            ->name('onboarding.step1');
        Route::post('/step/1', [StepOneController::class, 'store'])
            ->name('onboarding.step1.store');

        // Step 2: Instructor Selection
        Route::get('/step/2', [StepTwoController::class, 'show'])
            ->name('onboarding.step2');
        Route::post('/step/2', [StepTwoController::class, 'store'])
            ->name('onboarding.step2.store');

        // Step 3: Package Selection
        Route::get('/step/3', [StepThreeController::class, 'show'])
            ->name('onboarding.step3');
        Route::post('/step/3', [StepThreeController::class, 'store'])
            ->name('onboarding.step3.store');

        // Step 4: Date & Time Selection
        Route::get('/step/4', [StepFourController::class, 'show'])
            ->name('onboarding.step4');
        Route::post('/step/4', [StepFourController::class, 'store'])
            ->name('onboarding.step4.store');

        // Step 5: Review & Learner Details
        Route::get('/step/5', [StepFiveController::class, 'show'])
            ->name('onboarding.step5');
        Route::post('/step/5', [StepFiveController::class, 'store'])
            ->name('onboarding.step5.store');

        // Step 6: Payment
        Route::get('/step/6', [StepSixController::class, 'show'])
            ->name('onboarding.step6');
        Route::post('/step/6', [StepSixController::class, 'store'])
            ->name('onboarding.step6.store');
        Route::post('/step/6/discount', [StepSixController::class, 'applyDiscount'])
            ->middleware('throttle:10,1')
            ->name('onboarding.step6.discount.apply');
        Route::delete('/step/6/discount', [StepSixController::class, 'removeDiscount'])
            ->name('onboarding.step6.discount.remove');
        Route::post('/step/6/voucher', [StepSixController::class, 'applyGiftVoucher'])
            ->middleware('throttle:10,1')
            ->name('onboarding.step6.voucher.apply');
        Route::delete('/step/6/voucher', [StepSixController::class, 'removeGiftVoucher'])
            ->name('onboarding.step6.voucher.remove');

        // Checkout callbacks
        Route::get('/checkout/success', [StepSixController::class, 'success'])
            ->name('onboarding.checkout.success');
        Route::get('/checkout/cancel', [StepSixController::class, 'cancel'])
            ->name('onboarding.checkout.cancel');

        // Completion
        Route::get('/complete', [OnboardingController::class, 'complete'])
            ->name('onboarding.complete');
    });

// Dynamic data route (for calendar refresh without full page reload)
Route::get('/onboarding/{uuid}/instructor/{instructor}/availability', [StepFourController::class, 'availability'])
    ->middleware([ValidateEnquiryUuid::class])
    ->name('onboarding.instructor.availability');

// Bookings team only (checked in the controller): clash preview for the package dates on step 4
Route::get('/onboarding/{uuid}/clash-preview', [StepFourController::class, 'clashPreview'])
    ->middleware(['auth', ValidateEnquiryUuid::class])
    ->name('onboarding.clash-preview');

// Booking Routes (Public — single-instructor coverage check landing page)
Route::get('/booking', [BookingController::class, 'start'])
    ->name('booking.start');

Route::prefix('/booking/{uuid}')
    ->middleware([ValidateBookingEnquiryUuid::class, ValidateBookingStepAccess::class])
    ->group(function () {
        Route::get('/step/1', [BookingStepOneController::class, 'show'])
            ->name('booking.step1');
        Route::post('/step/1', [BookingStepOneController::class, 'store'])
            ->name('booking.step1.store');

        // "Success" path so GTM can fire conversion tags on a distinct URL.
        Route::get('/success', [BookingStepTwoController::class, 'show'])
            ->name('booking.step2');
    });

// Resource email view (signed URL — no auth required, students click from email)
Route::get('/resources/view/{resource}', [ResourceController::class, 'emailView'])
    ->name('resources.email-view');

// Stripe Webhook (must be outside auth middleware)
Route::post('/webhook/stripe', [WebhookController::class, 'handle'])
    ->name('webhook.stripe');

// Mobile Stripe Connect onboarding return/refresh. Unauthenticated — the
// instructor arrives in the app's in-app browser with no web session, so the
// signed URL is the access control. The app independently verifies completion
// via GET /api/v1/instructor/stripe/status; hitting the return URL is never
// treated as proof of a finished onboarding.
Route::middleware('signed')->group(function (): void {
    Route::get('/stripe/onboarding/mobile/{instructor}/return', [MobileStripeOnboardingController::class, 'handleReturn'])
        ->name('stripe.mobile.return');
    Route::get('/stripe/onboarding/mobile/{instructor}/refresh', [MobileStripeOnboardingController::class, 'handleRefresh'])
        ->name('stripe.mobile.refresh');
});

// Emailed Stripe setup link (admin "Send link"). Unauthenticated — the
// instructor clicks through from an email with no web session. The
// controller checks the signature itself so expired links get a friendly page.
Route::get('/stripe/setup/{instructor}', [StripeSetupLinkController::class, 'start'])
    ->name('stripe.setup.start');
Route::get('/stripe/setup/{instructor}/complete', [StripeSetupLinkController::class, 'complete'])
    ->name('stripe.setup.complete');

// Instructor welcome email set-up link. Unauthenticated — the controller
// checks the signature itself so expired links go to forgot-password.
Route::get('/welcome/instructor/{user}', InstructorWelcomeLinkController::class)
    ->name('instructor.welcome.setup');

// Payment-link checkout return (instructor-sent Stripe payment links).
// Unauthenticated — the student is clicking through from an email and has
// no app session. Security comes from matching the Stripe session_id against
// the order's stored stripe_checkout_session_id.
Route::get('/orders/{order}/payment-link/pay', [PaymentLinkCheckoutController::class, 'pay'])
    ->name('payment-link.pay');
Route::get('/orders/{order}/payment-link/success', [PaymentLinkCheckoutController::class, 'success'])
    ->name('payment-link.checkout.success');
Route::get('/orders/{order}/payment-link/cancel', [PaymentLinkCheckoutController::class, 'cancel'])
    ->name('payment-link.checkout.cancel');

// Route::get('/dashboard', function () {
//     $user = auth()->user();

//     return match ($user->role) {
//         UserRole::OWNER => redirect()->route('owner.packages.index'),
//         UserRole::INSTRUCTOR => redirect()->route('instructor.dashboard'),
//         UserRole::STUDENT => redirect()->route('student.packages.index'),
//     };
// })->middleware(['auth', 'verified'])->name('dashboard');

// Route::middleware('auth')->group(function () {
//     Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
//     Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
//     Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
// });

// Owner Routes
// Route::middleware(['auth', 'owner'])->prefix('owner')->name('owner.')->group(function () {
//     Route::resource('packages', \App\Http\Controllers\Owner\PackageController::class)
//         ->only(['index', 'create', 'store', 'show', 'destroy']);

//     Route::resource('instructors', \App\Http\Controllers\Owner\InstructorController::class)
//         ->only(['index', 'create', 'store']);
// });

// Instructor Routes
// Route::middleware(['auth', 'instructor'])->prefix('instructor')->name('instructor.')->group(function () {
//     Route::get('/dashboard', [\App\Http\Controllers\Instructor\DashboardController::class, 'index'])
//         ->name('dashboard');

//     // Onboarding
//     Route::prefix('onboarding')->name('onboarding.')->group(function () {
//         Route::get('/', [\App\Http\Controllers\Instructor\OnboardingController::class, 'index'])
//             ->name('index');
//         Route::post('/start', [\App\Http\Controllers\Instructor\OnboardingController::class, 'start'])
//             ->name('start');
//         Route::get('/refresh', [\App\Http\Controllers\Instructor\OnboardingController::class, 'refresh'])
//             ->name('refresh');
//         Route::get('/return', [\App\Http\Controllers\Instructor\OnboardingController::class, 'return'])
//             ->name('return');
//     });

//     // Bespoke Packages
//     Route::resource('packages', \App\Http\Controllers\Instructor\PackageController::class)
//         ->only(['index', 'create', 'store', 'show', 'destroy']);

//     // Orders
//     Route::get('/orders/{order}', [\App\Http\Controllers\Instructor\OrderController::class, 'show'])
//         ->name('orders.show');

//     // Lessons
//     Route::post('/lessons/{lesson}/complete', [\App\Http\Controllers\Instructor\LessonController::class, 'complete'])
//         ->name('lessons.complete');
// });

// Student Routes
// Route::middleware(['auth', 'student'])->prefix('student')->name('student.')->group(function () {
//     // Package Browsing
//     Route::get('/packages', [\App\Http\Controllers\Student\PackageController::class, 'index'])
//         ->name('packages.index');
//     Route::get('/packages/{package}', [\App\Http\Controllers\Student\PackageController::class, 'show'])
//         ->name('packages.show');

//     // Checkout
//     Route::post('/checkout/{package}', [\App\Http\Controllers\Student\CheckoutController::class, 'create'])
//         ->name('checkout.create');
//     Route::get('/checkout/success/{order}', [\App\Http\Controllers\Student\CheckoutController::class, 'success'])
//         ->name('checkout.success');
//     Route::get('/checkout/cancel/{order}', [\App\Http\Controllers\Student\CheckoutController::class, 'cancel'])
//         ->name('checkout.cancel');

//     // Orders
//     Route::get('/orders', [\App\Http\Controllers\Student\OrderController::class, 'index'])
//         ->name('orders.index');
//     Route::get('/orders/{order}', [\App\Http\Controllers\Student\OrderController::class, 'show'])
//         ->name('orders.show');
// });

// require __DIR__.'/auth.php';
require __DIR__.'/settings.php';
