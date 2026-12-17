<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Lesson\SendLessonToRebookAction;
use App\Actions\Payment\ResendLessonInvoiceAction;
use App\Actions\Shared\AdminResetPasswordAction;
use App\Actions\Shared\Contact\CreateContactAction;
use App\Actions\Shared\Contact\DeleteContactAction;
use App\Actions\Shared\Contact\SetPrimaryContactAction;
use App\Actions\Shared\Contact\UpdateContactAction;
use App\Actions\Shared\Message\GetConversationAction;
use App\Actions\Shared\Message\SendMessageAction;
use App\Actions\Shared\Note\CreateNoteAction;
use App\Actions\Shared\Note\DeleteNoteAction;
use App\Actions\Shared\Note\GetNotesAction;
use App\Actions\Student\AssignStudentToInstructorAction;
use App\Actions\Student\Checklist\GetStudentChecklistAction;
use App\Actions\Student\Checklist\ToggleChecklistItemAction;
use App\Actions\Student\Contact\AutoCreateEmergencyContactAction;
use App\Actions\Student\GetStudentDetailAction;
use App\Actions\Student\Payment\GetStudentPaymentsAction;
use App\Actions\Student\PickupPoint\CreatePickupPointAction;
use App\Actions\Student\PickupPoint\DeletePickupPointAction;
use App\Actions\Student\PickupPoint\GetStudentPickupPointsAction;
use App\Actions\Student\PickupPoint\SetDefaultPickupPointAction;
use App\Actions\Student\PickupPoint\UpdatePickupPointAction;
use App\Actions\Student\Status\RemoveStudentFromInstructorAction;
use App\Actions\Student\Status\UpdateStudentStatusAction;
use App\Actions\Student\Transfer\GetOnboardedInstructorsAction;
use App\Enums\LessonCancellationReason;
use App\Enums\LessonStatus;
use App\Enums\OrderSource;
use App\Enums\PaymentMode;
use App\Http\Requests\AdminResetPasswordRequest;
use App\Http\Requests\Api\V1\ConfirmAlternativePaymentRequest;
use App\Http\Requests\CancelBankedLessonRequest;
use App\Http\Requests\DeleteStudentProfileRequest;
use App\Http\Requests\FilterStudentsRequest;
use App\Http\Requests\RebookBankedLessonRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\StorePickupPointRequest;
use App\Http\Requests\UpdatePickupPointRequest;
use App\Http\Requests\UpdateStudentCashPaymentsRequest;
use App\Http\Requests\UpdateStudentDetailsRequest;
use App\Http\Requests\UpdateStudentStatusRequest;
use App\Jobs\ProcessLessonSignOffJob;
use App\Models\CalendarItem;
use App\Models\Contact;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Note;
use App\Models\Order;
use App\Models\Package;
use App\Models\Student;
use App\Models\StudentChecklistItem;
use App\Models\StudentPickupPoint;
use App\Services\AlternativePaymentService;
use App\Services\DiscountService;
use App\Services\InstructorCalendarService;
use App\Services\InstructorService;
use App\Services\LessonSignOffService;
use App\Services\OrderService;
use App\Services\StudentService;
use App\Support\CashBookings;
use App\Support\StripeTransferFailure;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PupilController extends Controller
{
    public function __construct(
        protected StudentService $studentService,
        protected AlternativePaymentService $alternativePaymentService,
        protected InstructorService $instructorService,
    ) {}

    /**
     * Display the pupils index page.
     */
    public function index(FilterStudentsRequest $request): Response
    {
        $filters = $request->filters();
        $listing = $this->studentService->list($filters);
        $students = $listing['students'];
        $onboardedInstructors = (new GetOnboardedInstructorsAction)();
        $currentTermsVersionId = $this->studentService->currentLearnerTermsVersionId();

        return Inertia::render('Pupils/Index', [
            'pupils' => collect($students->items())->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => trim($student->first_name.' '.$student->surname),
                'email' => $student->email,
                'status' => $student->status,
                'has_test_pass_guarantee' => $student->hasTestPassGuarantee(),
                'instructor_id' => $student->instructor_id,
                'instructor_name' => $student->instructor?->user?->name,
                'terms_status' => match (true) {
                    $student->latestLearnerTermsAcceptance === null => 'none',
                    $student->latestLearnerTermsAcceptance->learner_terms_version_id === $currentTermsVersionId => 'current',
                    default => 'older',
                },
            ])->values(),
            'pagination' => [
                'current_page' => $students->currentPage(),
                'last_page' => $students->lastPage(),
                'total' => $students->total(),
                'from' => $students->firstItem(),
                'to' => $students->lastItem(),
                'prev_page_url' => $students->previousPageUrl(),
                'next_page_url' => $students->nextPageUrl(),
            ],
            'counts' => $listing['counts'],
            'filters' => $filters,
            'onboardedInstructors' => $onboardedInstructors->map(fn (Instructor $instructor) => [
                'id' => $instructor->id,
                'name' => $instructor->name ?? "Instructor #{$instructor->id}",
            ])->values(),
        ]);
    }

    /**
     * Download the Students list as CSV, honouring the page's search and
     * assignment filter. Includes the latest Learner Terms acceptance (UK time).
     */
    public function exportCsv(FilterStudentsRequest $request): StreamedResponse
    {
        $students = $this->studentService->listForExport($request->filters());

        return response()->streamDownload(function () use ($students): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'ID',
                'Created at',
                'First name',
                'Surname',
                'Email',
                'Phone',
                'Status',
                'Instructor',
                'Terms version',
                'Terms accepted at',
            ]);

            foreach ($students as $student) {
                $acceptance = $student->latestLearnerTermsAcceptance;

                fputcsv($handle, [
                    $student->id,
                    $student->created_at?->timezone('Europe/London')->format('Y-m-d H:i'),
                    $student->first_name,
                    $student->surname,
                    $student->email,
                    $student->phone,
                    $student->status,
                    $student->instructor?->user?->name,
                    $acceptance?->version?->version,
                    $acceptance?->accepted_at?->timezone('Europe/London')->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, 'students-'.now('Europe/London')->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Assign an unassigned student to an instructor.
     */
    public function assignInstructor(Student $student, AssignStudentToInstructorAction $action): JsonResponse
    {
        $data = request()->validate([
            'instructor_id' => 'required|integer|exists:instructors,id',
        ]);

        $instructor = Instructor::findOrFail($data['instructor_id']);

        try {
            $action($student, $instructor, request()->user());
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Instructor assigned successfully.']);
    }

    /**
     * Get student detail data for the pupil detail page header.
     */
    public function show(Student $student): JsonResponse
    {
        $data = (new GetStudentDetailAction)($student);
        $data['is_imported'] = $student->isImported();
        $data['cash_payments_enabled'] = $student->cash_payments_enabled;
        $data['can_book_cash'] = CashBookings::allowedFor(request()->user(), $student);

        return response()->json([
            'student' => $data,
        ]);
    }

    /**
     * Update a pupil's details from the pupil profile "Edit details" sheet.
     */
    public function update(UpdateStudentDetailsRequest $request, Student $student): JsonResponse
    {
        $student = $this->studentService->update($student, $request->validated());

        return response()->json([
            'student' => (new GetStudentDetailAction)($student),
            'message' => 'Pupil details updated successfully.',
        ]);
    }

    /**
     * Get emergency contacts for a student.
     */
    public function contacts(Student $student): JsonResponse
    {
        $contacts = $student->contacts()->orderByDesc('is_primary')->orderBy('name')->get();

        return response()->json([
            'contacts' => $contacts,
        ]);
    }

    /**
     * Store a new emergency contact for a student.
     */
    public function storeContact(Student $student): JsonResponse
    {
        $data = request()->validate([
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|max:100',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:1000',
            'is_primary' => 'boolean',
        ]);

        $contact = (new CreateContactAction)($student, $data);

        return response()->json([
            'contact' => $contact,
        ], 201);
    }

    /**
     * Update an emergency contact for a student.
     */
    public function updateContact(Student $student, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $student->id || $contact->contactable_type !== Student::class) {
            return response()->json(['message' => 'Contact not found for this student.'], 404);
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
     * Delete an emergency contact for a student.
     */
    public function deleteContact(Student $student, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $student->id || $contact->contactable_type !== Student::class) {
            return response()->json(['message' => 'Contact not found for this student.'], 404);
        }

        (new DeleteContactAction)($contact);

        return response()->json([
            'message' => 'Contact deleted successfully.',
        ]);
    }

    /**
     * Set an emergency contact as primary for a student.
     */
    public function setPrimaryContact(Student $student, Contact $contact): JsonResponse
    {
        if ($contact->contactable_id !== $student->id || $contact->contactable_type !== Student::class) {
            return response()->json(['message' => 'Contact not found for this student.'], 404);
        }

        $contact = (new SetPrimaryContactAction)($contact);

        return response()->json([
            'contact' => $contact,
        ]);
    }

    /**
     * Auto-create an emergency contact from the student's third-party contact details.
     */
    public function autoCreateEmergencyContact(Student $student): JsonResponse
    {
        $contact = app(AutoCreateEmergencyContactAction::class)($student);

        if (! $contact) {
            return response()->json([
                'message' => 'No contact details available to auto-create, or contacts already exist.',
                'created' => false,
            ]);
        }

        return response()->json([
            'contact' => $contact,
            'created' => true,
        ], 201);
    }

    /**
     * Authorize note access: owners manage all notes; instructors manage only
     * regular (non-internal) notes for their own pupils.
     */
    private function authorizeNoteAccess(Student $student, bool $internal): void
    {
        $user = request()->user();

        if ($user?->isOwner()) {
            return;
        }

        if ($internal) {
            abort(403, 'Internal notes are admin only.');
        }

        if ($user?->isInstructor() && $student->instructor_id !== $user->instructor?->id) {
            abort(403, 'You can only manage notes for your own pupils.');
        }
    }

    /**
     * Get notes for a student. Instructors only ever receive regular notes;
     * owners choose the set via the `internal` query param.
     */
    public function notes(Student $student): JsonResponse
    {
        $internal = request()->boolean('internal');

        $this->authorizeNoteAccess($student, $internal);

        $notes = (new GetNotesAction)($student, 20, $internal);

        return response()->json([
            'notes' => $notes->items(),
            'meta' => [
                'current_page' => $notes->currentPage(),
                'total' => $notes->total(),
                'per_page' => $notes->perPage(),
                'last_page' => $notes->lastPage(),
            ],
        ]);
    }

    /**
     * Store a new note for a student.
     */
    public function storeNote(Student $student): JsonResponse
    {
        $data = request()->validate([
            'note' => 'required|string|max:5000',
            'is_internal' => 'sometimes|boolean',
        ]);

        $internal = (bool) ($data['is_internal'] ?? false);

        $this->authorizeNoteAccess($student, $internal);

        $note = app(CreateNoteAction::class)($student, $data['note'], $internal);

        return response()->json([
            'note' => $note,
        ], 201);
    }

    /**
     * Delete a note for a student.
     */
    public function deleteNote(Student $student, Note $note): JsonResponse
    {
        if ($note->noteable_id !== $student->id || $note->noteable_type !== Student::class) {
            return response()->json(['message' => 'Note not found for this student.'], 404);
        }

        $this->authorizeNoteAccess($student, $note->is_internal);

        (new DeleteNoteAction)($note);

        return response()->json([
            'message' => 'Note deleted successfully.',
        ]);
    }

    /**
     * Get conversation messages between student and their instructor.
     */
    public function messages(Student $student): JsonResponse
    {
        if (! $student->user_id) {
            return response()->json(['message' => 'Student does not have a user account.'], 422);
        }

        if (! $student->instructor_id) {
            return response()->json(['message' => 'Student does not have an assigned instructor.'], 422);
        }

        $instructor = $student->instructor;
        $studentUser = $student->user;
        $instructorUser = $instructor->user;

        $messages = (new GetConversationAction)($instructorUser, $studentUser);

        return response()->json([
            'messages' => $messages->items(),
            'meta' => [
                'current_page' => $messages->currentPage(),
                'total' => $messages->total(),
                'per_page' => $messages->perPage(),
                'last_page' => $messages->lastPage(),
            ],
            'context' => [
                'instructor_user_id' => $instructorUser->id,
                'instructor_name' => $instructorUser->name,
                'student_user_id' => $studentUser->id,
                'student_name' => $student->first_name.' '.$student->surname,
                'can_send' => $this->isPupilsInstructor($student),
            ],
        ]);
    }

    /**
     * Messages are sent as the pupil's instructor, so only that instructor may
     * send them. Admins viewing the pupil get read-only access to the history.
     */
    private function isPupilsInstructor(Student $student): bool
    {
        return $student->instructor?->user_id !== null
            && $student->instructor->user_id === request()->user()?->id;
    }

    /**
     * Send a message from the instructor to the student.
     */
    public function sendMessage(Student $student): JsonResponse
    {
        if (! $student->user_id) {
            return response()->json(['message' => 'Student does not have a user account.'], 422);
        }

        if (! $student->instructor_id) {
            return response()->json(['message' => 'Student does not have an assigned instructor.'], 422);
        }

        if (! $this->isPupilsInstructor($student)) {
            abort(403, 'Only the pupil\'s instructor can send messages.');
        }

        $data = request()->validate([
            'message' => 'required|string|max:5000',
        ]);

        $instructor = $student->instructor;

        // Email, push, and activity logging are fired by MessageObserver.
        $message = app(SendMessageAction::class)(
            $instructor->user,
            $student->user,
            $data['message']
        );

        return response()->json([
            'message' => $message->load('sender:id,name'),
        ], 201);
    }

    /**
     * Bookings this pupil made with a discount code (Payments tab).
     */
    public function discounts(Student $student, DiscountService $discountService): JsonResponse
    {
        return response()->json([
            'orders' => $discountService->getStudentDiscountedOrders($student),
        ]);
    }

    /**
     * Get all lessons for a student, oldest first, plus any bookings awaiting
     * their first payment that can be confirmed as paid by an alternative method.
     */
    public function lessons(Student $student, LessonSignOffService $service): JsonResponse
    {
        $lessons = $service->getStudentLessons($student, ['sort' => 'asc', 'include_cancelled' => true]);

        return response()->json([
            'lessons' => $lessons,
            'alternative_payment_allowed' => $student->cash_payments_enabled === true,
            'alternative_payment_bookings' => $this->alternativePaymentService->getConfirmableBookings($student),
        ]);
    }

    /**
     * Confirm a booking awaiting its first payment as paid by an alternative
     * method. Closes the Stripe payment page and activates the order.
     */
    public function confirmAlternativePayment(ConfirmAlternativePaymentRequest $request, Student $student, Order $order): JsonResponse
    {
        if ($order->student_id !== $student->id) {
            return response()->json(['message' => 'Booking not found for this student.'], 404);
        }

        $this->alternativePaymentService->confirmBooking($order, $request->user());

        return response()->json([
            'message' => 'Booking confirmed. The pupil is paying by an alternative method.',
        ]);
    }

    /**
     * Get payment records for a student.
     */
    public function payments(Student $student): JsonResponse
    {
        $payments = app(GetStudentPaymentsAction::class)($student);

        $user = request()->user();

        if ($user?->isInstructor()) {
            $payments = $payments->map(
                fn (array $payment): array => StripeTransferFailure::concealFromInstructor($payment, 'payout_status', 'payout_failure_message')
            );
        }

        if ($user?->isInstructor() || $user?->isStudent()) {
            $payments = $payments->map(fn (array $payment): array => Arr::except($payment, ['gift_credit_pence', 'card_pence']));
        }

        return response()->json([
            'payments' => $payments,
        ]);
    }

    /**
     * Get available calendar slots for the student's instructor on a given date.
     */
    public function availableSlots(Student $student, InstructorCalendarService $calendarService): JsonResponse
    {
        $date = request()->validate([
            'date' => ['required', 'date', 'date_format:Y-m-d'],
        ])['date'];

        if (! $student->instructor_id) {
            return response()->json(['slots' => []], 200);
        }

        $instructor = Instructor::find($student->instructor_id);

        if (! $instructor) {
            return response()->json(['slots' => []], 200);
        }

        $items = $calendarService->getCalendarItems($instructor, $date, availableOnly: true, excludeDrafts: true);

        return response()->json([
            'slots' => $items->map(fn ($item) => [
                'id' => $item->id,
                'start_time' => Carbon::parse($item->start_time)->format('H:i'),
                'end_time' => Carbon::parse($item->end_time)->format('H:i'),
            ])->values(),
        ]);
    }

    /**
     * Book lessons on behalf of a student (admin version of the mobile API flow).
     */
    public function storeOrder(StoreOrderRequest $request, Student $student, OrderService $orderService): JsonResponse
    {
        $validated = $request->validated();

        $packageQuery = Package::query()->where('active', true);

        if ($request->user()?->isStudent()) {
            $packageQuery->visibleToPupils();
        }

        $package = $packageQuery->findOrFail($validated['package_id']);

        if (! $student->instructor_id) {
            return response()->json([
                'message' => 'Student must have an assigned instructor to book lessons.',
            ], 422);
        }

        $paymentMode = PaymentMode::from($validated['payment_mode']);
        $cashNote = $validated['cash_note'] ?? null;

        if (! empty($validated['calendar_item_id'])) {
            $calendarItem = CalendarItem::with('calendar')->findOrFail($validated['calendar_item_id']);
            $result = $orderService->bookLessonsFromCalendarItem(
                $student,
                $package,
                $paymentMode,
                $calendarItem,
                source: OrderSource::CRM,
                bookedBy: $request->user(),
                cashNote: $cashNote
            );
        } else {
            $result = $orderService->bookLessons(
                $student,
                $package,
                $paymentMode,
                $validated['first_lesson_date'],
                $validated['start_time'],
                $validated['end_time'],
                source: OrderSource::CRM,
                bookedBy: $request->user(),
                cashNote: $cashNote
            );
        }

        return response()->json([
            'message' => $paymentMode === PaymentMode::CASH
                ? 'Cash order created. The student has been emailed their booking confirmation.'
                : 'Order created. A payment link has been emailed to the student.',
            'order' => $result['order'],
        ], 201);
    }

    /**
     * Sign off a lesson as completed, triggering payout and notifications.
     */
    public function signOffLesson(Student $student, Lesson $lesson): JsonResponse
    {
        $data = request()->validate([
            'summary' => 'required|string|max:5000',
            'alternative_payment_confirmed' => 'sometimes|boolean',
        ]);

        // Verify lesson belongs to this student (via order)
        $lessonBelongsToStudent = $student->orders()
            ->whereHas('lessons', fn ($q) => $q->where('id', $lesson->id))
            ->exists();

        if (! $lessonBelongsToStudent) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        // Lesson must be pending
        if ($lesson->isCompleted()) {
            return response()->json(['message' => 'This lesson has already been completed.'], 422);
        }

        // Checked before the alternative payment step, which voids the Stripe invoice
        if ($lesson->isBanked()) {
            return response()->json([
                'message' => "This lesson is waiting to be rebooked, so it can't be signed off yet.",
            ], 422);
        }

        if (! $lesson->hasStarted()) {
            $startsAt = $lesson->date->format('j M Y').($lesson->start_time ? ' at '.$lesson->start_time->format('H:i') : '');

            return response()->json([
                'message' => "This lesson can't be signed off until it has started ({$startsAt}).",
            ], 422);
        }

        $instructor = $lesson->instructor;

        if (! $instructor) {
            return response()->json(['message' => 'No instructor assigned to this lesson.'], 422);
        }

        // Unpaid lesson of a pupil with alternative payments on: void the invoice and
        // record the payment now, so a Stripe failure is shown instead of lost in the job.
        $this->alternativePaymentService->prepareSignOff(
            $lesson,
            request()->user(),
            request()->boolean('alternative_payment_confirmed')
        );

        // Dispatch sign-off job for async processing
        ProcessLessonSignOffJob::dispatch($lesson, $instructor, $data['summary']);

        return response()->json([
            'message' => 'Lesson sign-off is being processed.',
        ]);
    }

    /**
     * Resend the invoice email for a lesson payment.
     */
    public function resendLessonInvoice(Student $student, Lesson $lesson, ResendLessonInvoiceAction $resendInvoice): JsonResponse
    {
        $lessonBelongsToStudent = $student->orders()
            ->whereHas('lessons', fn ($q) => $q->where('id', $lesson->id))
            ->exists();

        if (! $lessonBelongsToStudent) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        if ($lesson->status === LessonStatus::CANCELLED) {
            return response()->json(['message' => 'This lesson has been cancelled, so its invoice cannot be resent.'], 422);
        }

        $lessonPayment = $lesson->lessonPayment;

        if (! $lessonPayment || ! $lessonPayment->stripe_invoice_id) {
            return response()->json(['message' => 'No invoice exists for this lesson.'], 422);
        }

        if ($lessonPayment->isPaid()) {
            return response()->json(['message' => 'This lesson has already been paid.'], 422);
        }

        if ($lessonPayment->hasInvoiceCancelled()) {
            return response()->json(['message' => 'This invoice was cancelled because it was still unpaid a week after the lesson.'], 422);
        }

        $result = $resendInvoice($lessonPayment);

        if (! $result['success']) {
            return response()->json(['message' => $result['error'] ?? 'Failed to resend invoice.'], 500);
        }

        return response()->json(['message' => 'Invoice email has been resent.']);
    }

    /**
     * Put a lesson kept to rebook later back in the diary at a new date and time.
     */
    public function rebookBankedLesson(RebookBankedLessonRequest $request, Student $student, Lesson $lesson): JsonResponse
    {
        if ($lesson->order?->student_id !== $student->id) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        $lesson = $this->instructorService->rebookBankedLesson(
            $lesson,
            $request->validated('date'),
            $request->validated('start_time'),
            $request->validated('end_time'),
            $request->user(),
            $student->instructor,
        );

        return response()->json([
            'message' => 'Lesson rebooked for '.$lesson->date->format('D j M Y').'. The pupil has been emailed.',
        ]);
    }

    /**
     * Cancel a lesson kept to rebook later. A paid one goes to Head Office to refund.
     */
    public function cancelBankedLesson(CancelBankedLessonRequest $request, Student $student, Lesson $lesson): JsonResponse
    {
        if ($lesson->order?->student_id !== $student->id) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        if (! $lesson->order->canBeCancelledBy($request->user())) {
            return response()->json(['message' => Order::HEAD_OFFICE_RESCHEDULE_ONLY_MESSAGE], 403);
        }

        try {
            $result = $this->instructorService->cancelBankedLesson(
                $lesson,
                $request->reasonCode(),
                $request->validated('reason'),
                $request->user(),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => $result['refund_required_count'] > 0
                ? 'Lesson cancelled. Head Office has been asked to refund the pupil.'
                : 'Lesson cancelled. The pupil has been notified.',
            'cancelled_count' => $result['cancelled_count'],
            'refund_required_count' => $result['refund_required_count'],
        ]);
    }

    /**
     * Owner only: delete a signed-off or past lesson that never took place.
     * Refused when Stripe money is tied to it; a cash or alternative-method
     * paid one goes to Head Office to review. Nothing is refunded.
     */
    public function deleteSignedOffLesson(CancelBankedLessonRequest $request, Student $student, Lesson $lesson): JsonResponse
    {
        if ($lesson->order?->student_id !== $student->id) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        try {
            $result = $this->instructorService->deleteSignedOffLesson(
                $lesson,
                $request->reasonCode(),
                $request->validated('reason'),
                $request->user(),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $message = 'Lesson deleted.';
        if ($result['refund_required_count'] > 0) {
            $message .= ' Head Office has been emailed to review the payment.';
        }

        return response()->json([
            'message' => $message,
            'cancelled_count' => $result['cancelled_count'],
            'refund_required_count' => $result['refund_required_count'],
        ]);
    }

    /**
     * Owner only: a past lesson that never took place (and wasn't signed off)
     * goes back to the pupil as an unscheduled lesson with their current
     * instructor. Payment is untouched and the old instructor isn't paid.
     */
    public function returnLessonToPupil(Student $student, Lesson $lesson, SendLessonToRebookAction $sendLessonToRebook): JsonResponse
    {
        if ($lesson->order?->student_id !== $student->id) {
            return response()->json(['message' => 'Lesson not found for this student.'], 404);
        }

        if ($lesson->status !== LessonStatus::PENDING || $lesson->isBanked() || ! $lesson->hasStarted()) {
            return response()->json(['message' => 'Only a past lesson that hasn\'t been signed off can be returned to the pupil.'], 422);
        }

        if (! $student->instructor) {
            return response()->json(['message' => 'This pupil has no instructor to return the lesson to.'], 422);
        }

        try {
            $sendLessonToRebook(
                $lesson,
                LessonCancellationReason::InstructorUnavailable,
                'Lesson did not take place — returned to the pupil by Head Office',
                $student->instructor,
                request()->user(),
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => "Lesson returned to the pupil as an unscheduled lesson with {$student->instructor->name}.",
        ]);
    }

    /**
     * Get activity logs for a student.
     */
    public function activityLogs(Student $student): JsonResponse
    {
        $query = $student->activityLogs()->recent();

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
     * Get pickup points for a student.
     */
    public function pickupPoints(Student $student): JsonResponse
    {
        $pickupPoints = app(GetStudentPickupPointsAction::class)($student);

        return response()->json([
            'pickup_points' => $pickupPoints,
        ]);
    }

    /**
     * Store a new pickup point for a student.
     */
    public function storePickupPoint(Student $student, StorePickupPointRequest $request): JsonResponse
    {
        $pickupPoint = app(CreatePickupPointAction::class)($student, $request->validated());

        return response()->json([
            'pickup_point' => $pickupPoint,
        ], 201);
    }

    /**
     * Update a pickup point for a student.
     */
    public function updatePickupPoint(Student $student, StudentPickupPoint $pickupPoint, UpdatePickupPointRequest $request): JsonResponse
    {
        if ($pickupPoint->student_id !== $student->id) {
            return response()->json(['message' => 'Pickup point not found for this student.'], 404);
        }

        $pickupPoint = app(UpdatePickupPointAction::class)($pickupPoint, $request->validated());

        return response()->json([
            'pickup_point' => $pickupPoint,
        ]);
    }

    /**
     * Delete a pickup point for a student.
     */
    public function deletePickupPoint(Student $student, StudentPickupPoint $pickupPoint): JsonResponse
    {
        if ($pickupPoint->student_id !== $student->id) {
            return response()->json(['message' => 'Pickup point not found for this student.'], 404);
        }

        app(DeletePickupPointAction::class)($pickupPoint);

        return response()->json([
            'message' => 'Pickup point deleted successfully.',
        ]);
    }

    /**
     * Set a pickup point as default for a student.
     */
    public function setDefaultPickupPoint(Student $student, StudentPickupPoint $pickupPoint): JsonResponse
    {
        if ($pickupPoint->student_id !== $student->id) {
            return response()->json(['message' => 'Pickup point not found for this student.'], 404);
        }

        $pickupPoint = app(SetDefaultPickupPointAction::class)($pickupPoint);

        return response()->json([
            'pickup_point' => $pickupPoint,
        ]);
    }

    /**
     * Reset a student's password (admin action).
     */
    public function updatePassword(AdminResetPasswordRequest $request, Student $student): JsonResponse
    {
        if (! $student->user_id) {
            return response()->json(['message' => 'Student does not have a user account.'], 422);
        }

        (new AdminResetPasswordAction)($student->user, $request->validated('password'));

        return response()->json([
            'message' => 'Password has been reset successfully.',
        ]);
    }

    /**
     * Update the status of a student.
     */
    public function updateStatus(Student $student, UpdateStudentStatusRequest $request): JsonResponse
    {
        $student = app(UpdateStudentStatusAction::class)($student, $request->validated());

        return response()->json([
            'student' => $student,
            'message' => 'Student status updated successfully.',
        ]);
    }

    /**
     * Turn cash payments on or off for a pupil (full-access owners only).
     */
    public function updateCashPayments(UpdateStudentCashPaymentsRequest $request, Student $student): JsonResponse
    {
        $enabled = $request->boolean('cash_payments_enabled');
        $student = $this->studentService->setCashPayments($student, $enabled, $request->user());

        return response()->json([
            'cash_payments_enabled' => $student->cash_payments_enabled,
            'can_book_cash' => CashBookings::allowedFor($request->user(), $student),
            'message' => $enabled ? 'Alternative payments turned on.' : 'Alternative payments turned off.',
        ]);
    }

    /**
     * Soft-delete a learner profile so it no longer appears in admin listings.
     *
     * Orders, lessons, and invoices are kept. The linked login is locked.
     */
    public function destroy(DeleteStudentProfileRequest $request, Student $student): JsonResponse
    {
        $this->studentService->deleteProfile($student, $request->user());

        return response()->json([
            'message' => 'Learner profile has been deleted.',
        ]);
    }

    /**
     * Remove a student from their assigned instructor.
     */
    public function removeStudent(Student $student): JsonResponse
    {
        if (! $student->instructor_id) {
            return response()->json(['message' => 'Student is not assigned to an instructor.'], 422);
        }

        $student = app(RemoveStudentFromInstructorAction::class)($student);

        return response()->json([
            'student' => $student,
            'message' => 'Student has been removed from the instructor.',
        ]);
    }

    /**
     * Resend the app login invite to a student.
     */
    public function resendInvite(Student $student): JsonResponse
    {
        if (! $student->user_id) {
            return response()->json(['message' => 'Student does not have a user account.'], 422);
        }

        if (! $student->instructor_id) {
            return response()->json(['message' => 'Student is not assigned to an instructor.'], 422);
        }

        $this->studentService->resendInvite($student);

        return response()->json([
            'message' => 'Invite has been resent.',
        ]);
    }

    /**
     * Get checklist items for a student (lazy-seeds defaults on first access).
     */
    public function checklist(Student $student): JsonResponse
    {
        $items = app(GetStudentChecklistAction::class)($student);

        return response()->json([
            'checklist_items' => $items,
        ]);
    }

    /**
     * Toggle a checklist item's checked state.
     */
    public function toggleChecklistItem(Student $student, StudentChecklistItem $checklistItem): JsonResponse
    {
        if ($checklistItem->student_id !== $student->id) {
            return response()->json(['message' => 'Checklist item not found for this student.'], 404);
        }

        $data = request()->validate([
            'is_checked' => 'required|boolean',
            'date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $checklistItem = app(ToggleChecklistItemAction::class)($checklistItem, $data);

        return response()->json([
            'checklist_item' => $checklistItem,
        ]);
    }
}
