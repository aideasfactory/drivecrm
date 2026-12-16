<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreditCheckoutPreviewRequest;
use App\Http\Requests\Api\V1\RedeemGiftVoucherRequest;
use App\Http\Resources\V1\CreditCheckoutPreviewResource;
use App\Http\Resources\V1\LearnerCreditResource;
use App\Models\Package;
use App\Models\SlotOffer;
use App\Models\Student;
use App\Services\LearnerCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Gift credit for the signed-in learner (GV-07, GV-10, GV-28, GV-29).
 * Identity comes from the token; instructors never reach these routes.
 */
class StudentCreditController extends Controller
{
    public function __construct(
        protected LearnerCreditService $learnerCreditService,
    ) {}

    /**
     * Current balance, when it expires, and history.
     */
    public function show(Request $request): LearnerCreditResource|JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return $this->studentNotFound();
        }

        return new LearnerCreditResource(
            $this->learnerCreditService->getAccount($student),
            $this->learnerCreditService->getHistory($student),
            $this->learnerCreditService->getExpiringCredit($student),
        );
    }

    /**
     * Claim a voucher code onto the learner's balance. Failures return
     * `reason`: not_found (404), already_claimed (409), cancelled (410),
     * expired (410) or too_many_attempts (429, with `retry_after_seconds`).
     */
    public function redeem(RedeemGiftVoucherRequest $request): JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return $this->studentNotFound();
        }

        $voucher = $this->learnerCreditService->redeem(
            $student,
            $request->validated('code'),
            (string) $request->ip(),
        );

        return response()->json([
            'message' => 'Gift voucher added to your credit.',
            'claimed_pence' => $voucher->creditLot?->original_pence ?? $voucher->amount_pence,
            'expires_at' => $voucher->expires_at?->toIso8601String(),
            'credit' => new LearnerCreditResource(
                $this->learnerCreditService->getAccount($student),
                $this->learnerCreditService->getHistory($student, limit: 20),
                $this->learnerCreditService->getExpiringCredit($student),
            ),
        ]);
    }

    /**
     * Pay-in-full preview for a package or an open lesson offer.
     */
    public function preview(CreditCheckoutPreviewRequest $request): CreditCheckoutPreviewResource|JsonResponse
    {
        $student = $this->student($request);

        if (! $student) {
            return $this->studentNotFound();
        }

        $useCredit = $request->boolean('use_credit', true);

        if ($request->filled('slot_offer_id')) {
            $offer = SlotOffer::query()->with('package')->findOrFail($request->integer('slot_offer_id'));

            if (! $offer->isOpen() || $offer->instructor_id !== $student->instructor_id || ! $offer->package?->active) {
                return response()->json(['message' => 'This short-notice lesson is no longer available.'], 422);
            }

            $package = $offer->package;
        } else {
            $package = Package::query()->where('active', true)->visibleToPupils()->find($request->integer('package_id'));

            if (! $package) {
                return response()->json(['message' => 'This package is not available.'], 422);
            }
        }

        return new CreditCheckoutPreviewResource(
            $this->learnerCreditService->previewPackage($student, $package, $useCredit),
        );
    }

    protected function student(Request $request): ?Student
    {
        return $request->user()->student;
    }

    protected function studentNotFound(): JsonResponse
    {
        return response()->json([
            'message' => 'Student profile not found for the authenticated user.',
        ], 404);
    }
}
