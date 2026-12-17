<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Actions\Student\Transfer\PreviewStudentTransferAction;
use App\Enums\TransferLessonDecision;
use App\Enums\TransferReason;
use App\Models\Instructor;
use App\Models\Lesson;
use App\Models\Student;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'destination_instructor_id' => ['required', 'integer', 'exists:instructors,id'],
            'reason' => ['required', 'string', Rule::enum(TransferReason::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lesson_decisions' => ['nullable', 'array'],
            'lesson_decisions.*' => ['required', Rule::enum(TransferLessonDecision::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Please select a student to transfer.',
            'student_id.exists' => 'Selected student could not be found.',
            'destination_instructor_id.required' => 'Please select a destination instructor.',
            'destination_instructor_id.exists' => 'Selected instructor could not be found.',
            'reason.required' => 'Please select a reason for the transfer.',
            'reason.enum' => 'Selected transfer reason is not valid.',
            'notes.max' => 'The explanation must be 1,000 characters or fewer.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $student = Student::find($this->input('student_id'));
            $destination = Instructor::find($this->input('destination_instructor_id'));

            if (! $student || ! $destination) {
                return;
            }

            if (! $student->instructor_id) {
                $validator->errors()->add(
                    'student_id',
                    'This student does not currently have an instructor — there is nothing to transfer.',
                );

                return;
            }

            if ($student->instructor_id === $destination->id) {
                $validator->errors()->add(
                    'destination_instructor_id',
                    'The destination instructor is the same as the current instructor.',
                );
            }

            if (! $destination->canReceiveTransfers()) {
                $validator->errors()->add(
                    'destination_instructor_id',
                    'Selected instructor has not completed Stripe onboarding and cannot receive payouts.',
                );
            }

            if ($destination->isMarkedFull()) {
                $validator->errors()->add(
                    'destination_instructor_id',
                    'Selected instructor is currently marked as Full and not accepting new learners.',
                );
            }

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $decisions = (array) $this->input('lesson_decisions', []);
            $undecided = app(PreviewStudentTransferAction::class)($student, $destination)['past_unsigned']
                ->reject(fn (Lesson $lesson): bool => isset($decisions[$lesson->id]));

            if ($undecided->isNotEmpty()) {
                $validator->errors()->add(
                    'lesson_decisions',
                    'Say whether each past lesson took place before moving the pupil.',
                );
            }
        });
    }

    /**
     * @return array<int, TransferLessonDecision>
     */
    public function lessonDecisions(): array
    {
        return collect((array) $this->validated('lesson_decisions', []))
            ->mapWithKeys(fn (string $decision, int|string $lessonId): array => [(int) $lessonId => TransferLessonDecision::from($decision)])
            ->all();
    }
}
