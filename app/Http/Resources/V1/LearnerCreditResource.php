<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditEntry;
use App\Models\LearnerCreditLot;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The signed-in learner's gift credit: spendable balance, credit set aside
 * for a checkout in progress, when each part of the balance expires, and
 * recent history.
 *
 * @mixin LearnerCreditAccount
 */
class LearnerCreditResource extends JsonResource
{
    /**
     * @param  LearnerCreditAccount  $resource
     * @param  Collection<int, LearnerCreditEntry>|null  $history
     * @param  Collection<int, LearnerCreditLot>|null  $expiring  spendable lots, soonest end date first
     */
    public function __construct($resource, protected ?Collection $history = null, protected ?Collection $expiring = null)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'balance_pence' => (int) $this->available_pence,
            'reserved_pence' => (int) $this->reserved_pence,
            'currency' => 'GBP',
            'next_expiry' => $this->when($this->expiring !== null, fn () => $this->nextExpiry()),
            'expiring' => $this->when(
                $this->expiring !== null,
                fn () => $this->expiring->map(fn (LearnerCreditLot $lot): array => [
                    'amount_pence' => (int) $lot->remaining_pence,
                    'expires_at' => $lot->expires_at?->toIso8601String(),
                    'source' => $lot->source->value,
                    'source_label' => $lot->source->label(),
                    'voucher_code' => $lot->giftVoucher?->code,
                ])->values(),
            ),
            'history' => $this->when(
                $this->history !== null,
                fn () => LearnerCreditEntryResource::collection($this->history),
            ),
        ];
    }

    /**
     * The soonest end date on the balance and how much expires then (all
     * credit ending that same day), or null when nothing on it expires.
     *
     * @return array{amount_pence: int, expires_at: string}|null
     */
    protected function nextExpiry(): ?array
    {
        $first = $this->expiring->first(fn (LearnerCreditLot $lot): bool => $lot->expires_at !== null);

        if (! $first) {
            return null;
        }

        $day = $first->expires_at->toDateString();

        return [
            'amount_pence' => (int) $this->expiring
                ->filter(fn (LearnerCreditLot $lot): bool => $lot->expires_at?->toDateString() === $day)
                ->sum('remaining_pence'),
            'expires_at' => $first->expires_at->toIso8601String(),
        ];
    }
}
