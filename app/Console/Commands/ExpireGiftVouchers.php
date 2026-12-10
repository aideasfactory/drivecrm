<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\GiftVoucherService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireGiftVouchers extends Command
{
    /**
     * @var string
     */
    protected $signature = 'gift-vouchers:expire';

    /**
     * @var string
     */
    protected $description = 'Expire unclaimed gift vouchers and learner credit past their 12-month end date';

    public function handle(GiftVoucherService $giftVoucherService): int
    {
        $result = $giftVoucherService->expireLapsed();

        if ($result['vouchers'] > 0 || $result['accounts'] > 0) {
            Log::info('Expired gift vouchers and learner credit', $result);
        }

        $this->info(sprintf(
            'Expired %d unclaimed voucher(s) (£%s) and credit on %d account(s) (£%s).',
            $result['vouchers'],
            number_format($result['voucher_pence'] / 100, 2),
            $result['accounts'],
            number_format($result['credit_pence'] / 100, 2),
        ));

        return Command::SUCCESS;
    }
}
