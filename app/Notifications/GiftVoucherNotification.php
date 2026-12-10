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
 * The branded gift voucher email with the code, value, any personal message
 * and how to redeem it. Sent to the recipient for a gift, otherwise to the
 * buyer; staff can resend it.
 */
class GiftVoucherNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use RendersTemplatedMail;

    public function __construct(
        public GiftVoucher $voucher,
        public string $recipientName,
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

        return $this->templatedMail(EmailTemplateKey::LearnerGiftVoucher, [
            'recipient_name' => $this->recipientName !== '' ? $this->recipientName : 'there',
            'buyer_name' => GiftVouchers::escapeForMarkdown($purchase?->buyer_name),
            'amount' => GiftVouchers::formatPence($this->voucher->amount_pence),
            'code' => $this->voucher->code,
            'message' => GiftVouchers::escapeForMarkdown($purchase?->message),
            'expires_on' => GiftVouchers::formatDate($this->voucher->expires_at),
            'onboarding_url' => route('onboarding.start'),
            'app_url' => (string) config('gift_vouchers.app_url'),
            'app_name' => config('app.name'),
            'is_gift' => (bool) $purchase?->send_as_gift,
        ]);
    }
}
