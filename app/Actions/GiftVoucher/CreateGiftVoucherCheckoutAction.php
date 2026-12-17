<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\GiftVoucherPurchaseStatus;
use App\Models\GiftVoucherPurchase;
use App\Services\StripeService;
use App\Support\GiftVouchers;
use Illuminate\Validation\ValidationException;

class CreateGiftVoucherCheckoutAction
{
    public function __construct(
        protected StripeService $stripeService,
    ) {}

    /**
     * Start a voucher purchase: record the buyer's details and open a Stripe
     * Checkout session for the chosen amount's Stripe price. Nothing is
     * created beyond this pending purchase until Stripe confirms payment, so
     * an abandoned or failed payment leaves no voucher and the buyer can try
     * again.
     *
     * @param  array{amount_pence: int, buyer_name: string, buyer_email: string, send_as_gift?: bool, recipient_name?: string|null, recipient_email?: string|null, message?: string|null}  $data
     * @return array{purchase: GiftVoucherPurchase, checkout_url: string}
     *
     * @throws ValidationException
     */
    public function __invoke(array $data): array
    {
        $amountPence = (int) $data['amount_pence'];
        $priceId = GiftVouchers::priceIdFor($amountPence);

        if (! $priceId || ! $this->stripeService->isValidGiftVoucherPrice($priceId, $amountPence)) {
            throw ValidationException::withMessages([
                'amount_pence' => 'This voucher amount is not available right now. Please choose another amount.',
            ]);
        }

        $sendAsGift = (bool) ($data['send_as_gift'] ?? false);

        $purchase = GiftVoucherPurchase::create([
            'amount_pence' => $amountPence,
            'stripe_price_id' => $priceId,
            'buyer_name' => trim($data['buyer_name']),
            'buyer_email' => strtolower(trim($data['buyer_email'])),
            'send_as_gift' => $sendAsGift,
            'recipient_name' => $sendAsGift ? trim((string) ($data['recipient_name'] ?? '')) : null,
            'recipient_email' => $sendAsGift ? strtolower(trim((string) ($data['recipient_email'] ?? ''))) : null,
            'message' => $sendAsGift ? GiftVouchers::cleanMessage($data['message'] ?? null) : null,
            'status' => GiftVoucherPurchaseStatus::Pending,
        ]);

        $result = $this->stripeService->createGiftVoucherCheckoutSession(
            $priceId,
            $purchase->buyer_email,
            'DRIVE gift voucher '.GiftVouchers::formatPence($amountPence)." — {$purchase->buyer_name}",
            [
                'type' => GiftVouchers::STRIPE_METADATA_TYPE,
                'gift_voucher_purchase_id' => $purchase->id,
                'amount_pence' => $amountPence,
                'buyer_email' => $purchase->buyer_email,
                'send_as_gift' => $sendAsGift ? 'yes' : 'no',
                'environment' => config('app.env'),
            ],
            route('gift-vouchers.success').'?session_id={CHECKOUT_SESSION_ID}',
            route('gift-vouchers.show', ['cancelled' => 1]),
        );

        if (! $result['success']) {
            $purchase->update(['status' => GiftVoucherPurchaseStatus::Expired, 'expired_at' => now()]);

            throw ValidationException::withMessages([
                'payment' => 'We could not start the payment. Please try again.',
            ]);
        }

        $purchase->update(['stripe_checkout_session_id' => $result['session_id']]);

        return ['purchase' => $purchase, 'checkout_url' => (string) $result['url']];
    }
}
