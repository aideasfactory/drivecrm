<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Models\LearnerCreditAccount;
use App\Models\LearnerCreditEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * The signed-in learner's gift credit: spendable balance, credit set aside
 * for a checkout in progress, and recent history.
 *
 * @mixin LearnerCreditAccount
 */
class LearnerCreditResource extends JsonResource
{
    /**
     * @param  LearnerCreditAccount  $resource
     * @param  Collection<int, LearnerCreditEntry>|null  $history
     */
    public function __construct($resource, protected ?Collection $history = null)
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
            'history' => $this->when(
                $this->history !== null,
                fn () => LearnerCreditEntryResource::collection($this->history),
            ),
        ];
    }
}
