<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\EmailTemplateKey;
use App\Mail\RendersTemplatedMail;
use App\Models\GiftVoucher;
use App\Support\GiftVouchers;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Receipt to the buyer of a voucher sent as a gift: amount paid, who it was
 * sent to and that it has been sent.
 */
class GiftVoucherReceiptNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RendersTemplatedMail;

    public function __construct(
        public GiftVoucher $voucher,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $purchase = $this->voucher->purchase;

        return $this->templatedMail(EmailTemplateKey::LearnerGiftVoucherReceipt, [
            'buyer_name' => $purchase?->buyer_name ?: 'there',
            'recipient_name' => GiftVouchers::escapeForMarkdown($purchase?->recipient_name ?: $purchase?->buyer_name),
            'recipient_email' => GiftVouchers::escapeForMarkdown($purchase?->recipient_email ?: $purchase?->buyer_email),
            'amount' => GiftVouchers::formatPence($this->voucher->amount_pence),
            'purchase_date' => $this->voucher->purchased_at?->timezone(config('app.timezone'))->format('j F Y'),
            'stripe_reference' => $this->voucher->stripe_payment_intent_id ?? $this->voucher->stripe_checkout_session_id,
            'app_name' => config('app.name'),
        ]);
    }
}
