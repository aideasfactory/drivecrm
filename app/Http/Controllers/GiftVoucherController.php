<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\GiftVoucherStatus;
use App\Http\Requests\GiftVoucher\AddManualCreditRequest;
use App\Http\Requests\GiftVoucher\CancelGiftVoucherRequest;
use App\Http\Requests\GiftVoucher\RefundGiftVoucherRequest;
use App\Http\Requests\GiftVoucher\ResendGiftVoucherEmailRequest;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherEvent;
use App\Models\LearnerCreditAllocation;
use App\Models\LearnerCreditEntry;
use App\Models\LearnerCreditLot;
use App\Models\Student;
use App\Services\GiftVoucherService;
use App\Services\LearnerCreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRM Gift Vouchers area (GV-19 to GV-23, GV-31). Same access as Discount
 * Codes; adding credit by hand is owner-only (route middleware + request).
 */
class GiftVoucherController extends Controller
{
    public function __construct(
        protected GiftVoucherService $giftVoucherService,
        protected LearnerCreditService $learnerCreditService,
    ) {}

    public function index(Request $request): Response
    {
        $status = GiftVoucherStatus::tryFrom((string) $request->query('status'));
        $search = is_string($request->query('search')) ? $request->query('search') : null;

        $vouchers = $this->giftVoucherService->search($search, $status);

        return Inertia::render('GiftVouchers/Index', [
            'vouchers' => $vouchers->through(fn (GiftVoucher $voucher): array => $this->present($voucher)),
            'filters' => ['search' => $search, 'status' => $status?->value],
            'statuses' => collect(GiftVoucherStatus::cases())
                ->map(fn (GiftVoucherStatus $s): array => ['value' => $s->value, 'label' => $s->label()])
                ->values(),
        ]);
    }

    public function show(GiftVoucher $giftVoucher): Response
    {
        $giftVoucher->load(['purchase', 'claimedBy:id,first_name,surname,email', 'cancelledBy:id,name', 'events.actor:id,name']);

        $spends = $giftVoucher->creditLot
            ? LearnerCreditAllocation::query()
                ->where('learner_credit_lot_id', $giftVoucher->creditLot->id)
                ->with('order:id,package_name,status,created_at')
                ->latest('id')
                ->get()
                ->map(fn (LearnerCreditAllocation $allocation): array => [
                    'order_id' => $allocation->order_id,
                    'package' => $allocation->order?->package_name,
                    'amount_pence' => $allocation->amount_pence,
                    'restored_pence' => $allocation->restored_pence,
                    'status' => $allocation->status->value,
                    'created_at' => $allocation->created_at?->toIso8601String(),
                ])
            : collect();

        $history = LearnerCreditEntry::query()
            ->where('gift_voucher_id', $giftVoucher->id)
            ->with(['actor:id,name', 'giftVoucher:id,code'])
            ->latest('id')
            ->get()
            ->map(fn (LearnerCreditEntry $entry): array => $this->presentEntry($entry));

        return Inertia::render('GiftVouchers/Show', [
            'voucher' => [
                ...$this->present($giftVoucher),
                'refunded_pence' => $giftVoucher->refunded_pence,
                'unspent_pence' => $this->giftVoucherService->unspentPence($giftVoucher),
                'message' => $giftVoucher->purchase?->message,
                'send_as_gift' => (bool) $giftVoucher->purchase?->send_as_gift,
                'claimed_at' => $giftVoucher->claimed_at?->toIso8601String(),
                'cancelled_at' => $giftVoucher->cancelled_at?->toIso8601String(),
                'cancelled_by' => $giftVoucher->cancelledBy?->name,
                'cancellation_reason' => $giftVoucher->cancellation_reason,
                'expired_at' => $giftVoucher->expired_at?->toIso8601String(),
                'voucher_emailed_at' => $giftVoucher->voucher_emailed_at?->toIso8601String(),
                'receipt_emailed_at' => $giftVoucher->receipt_emailed_at?->toIso8601String(),
            ],
            'events' => $giftVoucher->events->sortByDesc('id')->values()->map(fn (GiftVoucherEvent $event): array => [
                'id' => $event->id,
                'type' => $event->type->value,
                'label' => $event->type->label(),
                'amount_pence' => $event->amount_pence,
                'actor' => $event->actor?->name ?? ucfirst($event->actor_source->value),
                'reason' => $event->reason,
                'stripe_reference' => $event->stripe_reference,
                'to' => $event->metadata['to'] ?? null,
                'created_at' => $event->created_at?->toIso8601String(),
            ]),
            'spends' => $spends,
            'creditHistory' => $history,
        ]);
    }

    public function resend(ResendGiftVoucherEmailRequest $request, GiftVoucher $giftVoucher): RedirectResponse
    {
        $to = $this->giftVoucherService->resend($giftVoucher, $request->validated('email'), $request->user(), $request->validated('to'));

        return back()->with('success', "Email resent to {$to}.");
    }

    public function cancel(CancelGiftVoucherRequest $request, GiftVoucher $giftVoucher): RedirectResponse
    {
        $this->giftVoucherService->cancelVoucher($giftVoucher, $request->validated('reason'), $request->user());

        return back()->with('success', 'Voucher cancelled.');
    }

    public function refund(RefundGiftVoucherRequest $request, GiftVoucher $giftVoucher): RedirectResponse
    {
        $this->giftVoucherService->refundVoucher($giftVoucher, (int) $request->validated('amount_pence'), $request->validated('reason'), $request->user());

        return back()->with('success', 'Refund sent to Stripe.');
    }

    /**
     * A learner's credit balance and full history, for the pupil profile
     * (GV-10, GV-20). All owners, restricted owners (bookings team) included,
     * can view it; only full-access owners can add credit (GV-31).
     * Instructors never see credit.
     */
    public function learnerCredit(Request $request, Student $student): JsonResponse
    {
        abort_unless($request->user()?->isOwner(), 403);

        $account = $this->learnerCreditService->getAccount($student);

        return response()->json([
            'balance_pence' => (int) $account->available_pence,
            'reserved_pence' => (int) $account->reserved_pence,
            'can_add_credit' => $request->user()->hasFullOwnerAccess(),
            'expiring' => $this->learnerCreditService->getExpiringCredit($student)
                ->map(fn (LearnerCreditLot $lot): array => [
                    'amount_pence' => (int) $lot->remaining_pence,
                    'expires_at' => $lot->expires_at?->toIso8601String(),
                    'source_label' => $lot->source->label(),
                    'voucher_code' => $lot->giftVoucher?->code,
                ])
                ->values(),
            'history' => $this->learnerCreditService->getHistory($student, learnerFacing: false, limit: 200)
                ->map(fn (LearnerCreditEntry $entry): array => $this->presentEntry($entry))
                ->values(),
        ]);
    }

    /**
     * GV-31: owner adds credit by hand, with a reason.
     */
    public function addCredit(AddManualCreditRequest $request, Student $student): JsonResponse
    {
        $account = $this->learnerCreditService->addManualCredit(
            $student,
            (int) $request->validated('amount_pence'),
            $request->validated('reason'),
            $request->user(),
        );

        return response()->json([
            'message' => 'Credit added.',
            'balance_pence' => (int) $account->available_pence,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(GiftVoucher $voucher): array
    {
        $purchase = $voucher->purchase;
        $learner = $voucher->claimedBy;

        return [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'amount_pence' => $voucher->amount_pence,
            'remaining_pence' => $voucher->remaining_pence,
            'status' => $voucher->status->value,
            'status_label' => $voucher->status->label(),
            'buyer_name' => $purchase?->buyer_name,
            'buyer_email' => $purchase?->buyer_email,
            'recipient_name' => $purchase?->send_as_gift ? $purchase->recipient_name : null,
            'recipient_email' => $purchase?->send_as_gift ? $purchase->recipient_email : null,
            'purchased_at' => $voucher->purchased_at?->toIso8601String(),
            'expires_at' => $voucher->expires_at?->toIso8601String(),
            'expired_pence' => $voucher->expired_pence,
            'stripe_reference' => $voucher->stripe_payment_intent_id ?? $voucher->stripe_checkout_session_id,
            'learner' => $learner ? [
                'id' => $learner->id,
                'name' => trim($learner->first_name.' '.$learner->surname),
                'email' => $learner->email,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function presentEntry(LearnerCreditEntry $entry): array
    {
        return [
            'id' => $entry->id,
            'type' => $entry->type->value,
            'label' => $entry->type->label(),
            'direction' => $entry->type->direction(),
            'amount_pence' => $entry->amount_pence,
            'available_after_pence' => $entry->available_after_pence,
            'reserved_after_pence' => $entry->reserved_after_pence,
            'reason' => $entry->reason,
            'voucher_code' => $entry->giftVoucher?->code,
            'order_id' => $entry->order_id,
            'actor' => $entry->actor?->name ?? ucfirst($entry->actor_source->value),
            'created_at' => $entry->created_at?->toIso8601String(),
        ];
    }
}
