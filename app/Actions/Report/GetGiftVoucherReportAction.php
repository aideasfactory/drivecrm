<?php

declare(strict_types=1);

namespace App\Actions\Report;

use App\Enums\GiftVoucherEventType;
use App\Enums\GiftVoucherStatus;
use App\Enums\LearnerCreditEntryType;
use App\Models\GiftVoucher;
use App\Models\GiftVoucherEvent;
use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class GetGiftVoucherReportAction
{
    /**
     * Voucher sales and credit for a date range (Europe/London days, both
     * ends included): value sold (card and Klarna via Stripe), refunded,
     * claimed, spent, restored, added by hand and expired (unclaimed vouchers
     * plus lapsed learner credit: value DRIVE keeps). Outstanding credit is a
     * snapshot as of now — money owed to learners (unclaimed vouchers plus
     * learner balances, including credit set aside for checkouts), not
     * earned revenue.
     *
     * @return array{
     *     from: string,
     *     to: string,
     *     totals: array{sold_count: int, sold_pence: int, refunded_pence: int, claimed_pence: int, spent_pence: int, restored_pence: int, manual_added_pence: int, expired_pence: int, outstanding_unclaimed_pence: int, outstanding_balances_pence: int, outstanding_total_pence: int},
     *     rows: Collection<int, array<string, mixed>>,
     *     generated_at: string
     * }
     */
    public function __invoke(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $start = $from->timezone('Europe/London')->startOfDay()->utc();
        $end = $to->timezone('Europe/London')->endOfDay()->utc();

        $sold = GiftVoucher::query()
            ->whereBetween('purchased_at', [$start, $end])
            ->with(['purchase', 'claimedBy'])
            ->orderBy('purchased_at')
            ->get();

        $entrySum = fn (LearnerCreditEntryType $type): int => (int) LearnerCreditEntry::query()
            ->where('type', $type)
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount_pence');

        $unclaimed = (int) GiftVoucher::query()
            ->where('status', GiftVoucherStatus::Unclaimed)
            ->sum('remaining_pence');

        $balances = (int) LearnerCreditAccount::query()->sum('available_pence')
            + (int) LearnerCreditAccount::query()->sum('reserved_pence');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totals' => [
                'sold_count' => $sold->count(),
                'sold_pence' => (int) $sold->sum('amount_pence'),
                'refunded_pence' => (int) GiftVoucherEvent::query()
                    ->where('type', GiftVoucherEventType::Refunded)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('amount_pence'),
                'claimed_pence' => $entrySum(LearnerCreditEntryType::Claimed),
                'spent_pence' => $entrySum(LearnerCreditEntryType::Spent),
                'restored_pence' => $entrySum(LearnerCreditEntryType::Restored),
                'manual_added_pence' => $entrySum(LearnerCreditEntryType::ManualAdded),
                'expired_pence' => $entrySum(LearnerCreditEntryType::Expired) + (int) GiftVoucherEvent::query()
                    ->where('type', GiftVoucherEventType::Expired)
                    ->whereBetween('created_at', [$start, $end])
                    ->sum('amount_pence'),
                'outstanding_unclaimed_pence' => $unclaimed,
                'outstanding_balances_pence' => $balances,
                'outstanding_total_pence' => $unclaimed + $balances,
            ],
            'rows' => $sold->map(fn (GiftVoucher $voucher): array => [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'purchased_at' => $voucher->purchased_at?->toIso8601String(),
                'amount_pence' => $voucher->amount_pence,
                'remaining_pence' => $voucher->remaining_pence,
                'refunded_pence' => $voucher->refunded_pence,
                'expired_pence' => $voucher->expired_pence,
                'expires_at' => $voucher->expires_at?->toIso8601String(),
                'status' => $voucher->status->value,
                'status_label' => $voucher->status->label(),
                'buyer_name' => $voucher->purchase?->buyer_name,
                'buyer_email' => $voucher->purchase?->buyer_email,
                'recipient_name' => $voucher->purchase?->recipient_name,
                'learner_name' => $voucher->claimedBy ? trim($voucher->claimedBy->first_name.' '.$voucher->claimedBy->surname) : null,
                'stripe_reference' => $voucher->stripe_payment_intent_id ?? $voucher->stripe_checkout_session_id,
            ])->values(),
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
