<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\GiftVoucherService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ReconcileGiftVoucherPurchases extends Command
{
    /**
     * @var string
     */
    protected $signature = 'gift-vouchers:reconcile';

    /**
     * @var string
     */
    protected $description = 'Create vouchers for paid Stripe sessions whose confirmation was missed, and retry unsent voucher emails';

    public function handle(GiftVoucherService $giftVoucherService): int
    {
        $result = $giftVoucherService->reconcilePending();

        if ($result['created'] > 0 || $result['emails_retried'] > 0) {
            Log::info('Reconciled gift voucher purchases', $result);
        }

        $this->info("Checked {$result['checked']} pending purchase(s); created {$result['created']} voucher(s); retried emails for {$result['emails_retried']}.");

        return Command::SUCCESS;
    }
}
