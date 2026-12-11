<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\LessonDetailResource;
use App\Models\Lesson;
use App\Models\Student;
use App\Services\AlternativePaymentService;
use App\Services\LessonSignOffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LessonAlternativePaymentController extends Controller
{
    public function __construct(
        protected AlternativePaymentService $alternativePaymentService,
        protected LessonSignOffService $lessonSignOffService,
    ) {}

    /**
     * Mark an unpaid alternative-payment lesson as paid without signing it off.
     *
     * Only the pupil's assigned instructor can call this mobile endpoint.
     */
    public function markPaid(Request $request, Student $student, int $lessonId): JsonResponse
    {
        Gate::authorize('signOff', [Lesson::class, $student]);

        $lesson = Lesson::query()
            ->whereHas('order', fn ($query) => $query->where('student_id', $student->id))
            ->findOrFail($lessonId);

        $outcome = $this->alternativePaymentService->markLessonPaid($lesson, $request->user());

        $updatedLesson = $this->lessonSignOffService->getLessonDetail($student, $lesson->id);

        $message = $outcome === 'card'
            ? 'This lesson has already been paid by card.'
            : 'Lesson marked as paid.';

        return (new LessonDetailResource($updatedLesson))
            ->additional(['message' => $message])
            ->response();
    }
}
