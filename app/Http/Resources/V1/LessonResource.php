<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Support\LessonDeletionFlags;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Expects the flat array structure returned by GetStudentLessonsAction.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this['id'],
            'student_lesson_number' => $this['student_lesson_number'],
            'is_practical_test' => $this['is_practical_test'] ?? false,
            'order_id' => $this['order_id'],
            'instructor_name' => $this['instructor_name'],
            'instructor_avatar' => $this['instructor_avatar'],
            'package_name' => $this['package_name'],
            'date' => $this['date'],
            'start_time' => $this['start_time'],
            'end_time' => $this['end_time'],
            'status' => $this['status'],
            // Lesson start time (UK) reached: sign-off opens then (same rule as the CRM and the sign-off endpoint).
            'has_started' => $this['has_started'],
            'is_provisional' => $this['is_provisional'],
            'is_banked' => $this['is_banked'],
            'banked_at' => $this['banked_at'],
            'banked_expires_at' => $this['banked_expires_at'],
            'provisional_handled_by' => $this['provisional_handled_by'],
            'completed_at' => $this['completed_at'],
            'cancelled_at' => $this['cancelled_at'],
            'cancellation_reason_label' => $this['cancellation_reason_label'],
            'cancellation_reason' => $this['cancellation_reason'],
            'card_status' => $this['card_status'],
            'has_reflective_log' => $this['has_reflective_log'],
            'resources_count' => $this['resources_count'],
            'payment_status' => $this['payment_status'],
            'payment_mode' => $this['payment_mode'],
            'payment_method' => $this['payment_method'] ?? null,
            'is_alternative_payment' => $this['is_alternative_payment'] ?? false,
            'booked_by_head_office' => $this['booked_by_head_office'],
            // Same rule as Order::canBeCancelledBy(): instructors can only rearrange Head Office bookings.
            'can_cancel' => ! ($request->user()?->isInstructor() === true && $this['booked_by_head_office']),
            'payment_breakdown' => $this['payment_breakdown'],
            'alternative_payment_allowed' => $this['alternative_payment_allowed'],
            'can_confirm_alternative_payment' => $this['can_confirm_alternative_payment'],
            'can_sign_off_with_alternative_payment' => $this['can_sign_off_with_alternative_payment'],
            'can_mark_alternative_payment_paid' => $this['can_mark_alternative_payment_paid'] ?? false,
            'paid_by_alternative_method' => $this['paid_by_alternative_method'],
            ...LessonDeletionFlags::build(
                $this['deletion_request'] ?? null,
                $this['deletion_blocker'] ?? null,
                $this['instructor_id'] ?? null,
                $request->user(),
            ),
        ];
    }
}
