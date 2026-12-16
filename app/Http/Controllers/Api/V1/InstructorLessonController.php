<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CancelBankedLessonRequest;
use App\Http\Requests\Api\V1\GetInstructorLessonsRangeRequest;
use App\Http\Requests\Api\V1\RebookBankedLessonRequest;
use App\Http\Requests\Api\V1\StoreLessonDeletionRequest;
use App\Http\Resources\V1\BankedLessonResource;
use App\Http\Resources\V1\InstructorDayLessonCollection;
use App\Http\Resources\V1\LessonDeletionRequestResource;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Order;
use App\Services\InstructorService;
use App\Services\LessonDeletionRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class InstructorLessonController extends Controller
{
    public function __construct(
        protected InstructorService $instructorService,
        protected LessonDeletionRequestService $lessonDeletionRequestService,
    ) {}

    /**
     * Return the authenticated instructor's lessons for a given date.
     */
    public function index(Request $request, string $date): InstructorDayLessonCollection
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! strtotime($date)) {
            throw ValidationException::withMessages([
                'date' => ['The date must be a valid date in Y-m-d format.'],
            ]);
        }

        $instructor = $this->authenticatedInstructor($request);

        $lessons = $this->instructorService->getDayLessons($instructor, $date);

        return new InstructorDayLessonCollection($lessons);
    }

    /**
     * Return the authenticated instructor's lessons across an inclusive
     * ?from=&to= range (week view, max 31 days).
     */
    public function range(GetInstructorLessonsRangeRequest $request): InstructorDayLessonCollection
    {
        $instructor = $this->authenticatedInstructor($request);

        $lessons = $this->instructorService->getLessonsInRange(
            $instructor,
            $request->validated('from'),
            $request->validated('to')
        );

        return new InstructorDayLessonCollection($lessons);
    }

    /**
     * Notify the student that the instructor is on their way.
     */
    public function notifyOnWay(Request $request, Lesson $lesson): JsonResponse
    {
        $instructor = $this->authenticatedInstructor($request);

        abort_unless($lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

        $this->instructorService->notifyStudentOnWay($instructor, $lesson);

        return response()->json([
            'message' => 'On-way notification sent successfully.',
        ]);
    }

    /**
     * Notify the student that the instructor has arrived.
     */
    public function notifyArrived(Request $request, Lesson $lesson): JsonResponse
    {
        $instructor = $this->authenticatedInstructor($request);

        abort_unless($lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

        $this->instructorService->notifyStudentArrived($instructor, $lesson);

        return response()->json([
            'message' => 'Arrived notification sent successfully.',
        ]);
    }

    /**
     * Update mileage for a completed lesson.
     */
    public function updateMileage(Request $request, Lesson $lesson): JsonResponse
    {
        $instructor = $this->authenticatedInstructor($request);

        abort_unless($lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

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
     * The authenticated instructor's lessons kept to rebook later, longest
     * waiting first. Each needs rebooking with POST lessons/{lesson}/rebook.
     */
    public function banked(Request $request): AnonymousResourceCollection
    {
        $lessons = $this->instructorService->getBankedLessons($this->authenticatedInstructor($request));

        return BankedLessonResource::collection($lessons);
    }

    /**
     * Put one of the instructor's banked lessons back in the diary.
     */
    public function rebook(RebookBankedLessonRequest $request, Lesson $lesson): JsonResponse
    {
        $instructor = $this->authenticatedInstructor($request);

        abort_unless($lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

        $lesson = $this->instructorService->rebookBankedLesson(
            $lesson,
            $request->validated('date'),
            $request->validated('start_time'),
            $request->validated('end_time'),
            $request->user(),
        );

        return response()->json([
            'message' => 'Lesson rebooked. The student has been emailed.',
            'lesson_id' => $lesson->id,
            'calendar_item_id' => $lesson->calendar_item_id,
            'date' => $lesson->date?->format('Y-m-d'),
            'start_time' => $lesson->start_time?->format('H:i'),
            'end_time' => $lesson->end_time?->format('H:i'),
        ]);
    }

    /**
     * Cancel one of the instructor's banked lessons. A paid one goes to Head
     * Office to refund the pupil.
     */
    public function cancelBanked(CancelBankedLessonRequest $request, Lesson $lesson): JsonResponse
    {
        $instructor = $this->authenticatedInstructor($request);

        abort_unless($lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

        if ($lesson->order?->canBeCancelledBy($request->user()) === false) {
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
            'message' => '1 lesson cancelled. The student has been notified.',
            'cancelled_count' => $result['cancelled_count'],
            'refund_required_count' => $result['refund_required_count'],
        ]);
    }

    /**
     * Ask Head Office to permanently delete one of the instructor's past
     * lessons (logged by mistake). The lesson stays, marked as deletion
     * pending, until an owner approves or rejects.
     */
    public function requestDeletion(StoreLessonDeletionRequest $request, Lesson $lesson): JsonResponse
    {
        $instructor = $request->user()->instructor;

        abort_unless($instructor && $lesson->instructor_id === $instructor->id, 403, 'This lesson does not belong to you.');

        try {
            $deletionRequest = $this->lessonDeletionRequestService->requestDeletion(
                $lesson,
                $instructor,
                $request->user(),
                $request->validated('reason'),
            );
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['lesson' => $e->getMessage()]);
        }

        return (new LessonDeletionRequestResource($deletionRequest))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Withdraw the instructor's pending deletion request for a lesson.
     */
    public function cancelDeletionRequest(Request $request, Lesson $lesson): JsonResponse
    {
        abort_unless($lesson->instructor_id === $request->user()->instructor?->id, 403, 'This lesson does not belong to you.');

        $deletionRequest = $this->lessonDeletionRequestService->getPendingRequest($lesson);

        if (! $deletionRequest) {
            return response()->json(['message' => 'No pending deletion request found for this lesson.'], 404);
        }

        try {
            $this->lessonDeletionRequestService->cancelRequest($deletionRequest);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['lesson' => $e->getMessage()]);
        }

        return response()->json(['message' => 'Deletion request cancelled.']);
    }

    /**
     * The signed-in user's instructor profile. A user without one (a pupil,
     * an owner, or an instructor login whose profile is missing) is refused
     * with a 403 instead of failing with a server error.
     */
    protected function authenticatedInstructor(Request $request): Instructor
    {
        $instructor = $request->user()?->instructor;

        abort_if($instructor === null, 403, 'Instructor profile not found.');

        return $instructor;
    }
}
