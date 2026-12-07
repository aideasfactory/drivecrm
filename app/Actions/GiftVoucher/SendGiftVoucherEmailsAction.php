<?php

declare(strict_types=1);

namespace App\Actions\GiftVoucher;

use App\Enums\CreditActorSource;
use App\Enums\GiftVoucherEventType;
use App\Models\GiftVoucher;
use App\Models\User;
use App\Notifications\GiftVoucherNotification;
use App\Notifications\GiftVoucherReceiptNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class SendGiftVoucherEmailsAction
{
    public function __construct(
        protected RecordGiftVoucherEventAction $recordEvent,
    ) {}

    /**
     * Send the emails for a newly paid voucher, once each: the voucher email
     * to the recipient (gift) or the buyer, and for a gift a receipt to the
     * buyer. Each is marked as sent on the voucher under a row lock so
     * repeated confirmations never send it twice. Emails are sent straight
     * away (not queued) so a failed send is logged and left unmarked, and
     * `gift-vouchers:reconcile` retries it.
     */
    public function __invoke(GiftVoucher $voucher): void
    {
        $this->sendOnce($voucher, 'voucher_emailed_at', fn (GiftVoucher $locked) => $this->sendVoucherEmail($locked, GiftVoucherEventType::VoucherEmailSent, CreditActorSource::System));

        if ($voucher->purchase?->send_as_gift) {
            $this->sendOnce($voucher, 'receipt_emailed_at', fn (GiftVoucher $locked) => $this->sendReceipt($locked, GiftVoucherEventType::ReceiptEmailSent, CreditActorSource::System));
        }
    }

    /**
     * Staff resend (GV-21): same templates, same code, recorded each time.
     *
     * @param  'voucher'|'receipt'  $email
     * @param  'recipient'|'buyer'|null  $to  Voucher email only: send to the buyer instead of the recipient.
     */
    public function resend(GiftVoucher $voucher, string $email, User $actor, ?string $to = null): string
    {
        return $email === 'receipt'
            ? $this->sendReceipt($voucher, GiftVoucherEventType::ReceiptEmailResent, CreditActorSource::Staff, $actor)
            : $this->sendVoucherEmail($voucher, GiftVoucherEventType::VoucherEmailResent, CreditActorSource::Staff, $actor, $to === 'buyer');
    }

    /**
     * @param  callable(GiftVoucher): string  $send
     */
    protected function sendOnce(GiftVoucher $voucher, string $column, callable $send): void
    {
        try {
            DB::transaction(function () use ($voucher, $column, $send): void {
                $locked = GiftVoucher::query()->whereKey($voucher->id)->lockForUpdate()->with('purchase')->first();

                if (! $locked || $locked->{$column} !== null) {
                    return;
                }

                $send($locked);

                $locked->update([$column => now()]);
            });
        } catch (\Throwable $e) {
            Log::error('Failed to send gift voucher email', ['gift_voucher_id' => $voucher->id, 'email' => $column, 'error' => $e->getMessage()]);
        }
    }

    protected function sendVoucherEmail(GiftVoucher $voucher, GiftVoucherEventType $event, CreditActorSource $source, ?User $actor = null, bool $toBuyer = false): string
    {
        $purchase = $voucher->purchase;
        $recipient = $toBuyer
            ? ['name' => $purchase->buyer_name, 'email' => $purchase->buyer_email]
            : $purchase->voucherRecipient();

        Notification::route('mail', $recipient['email'])->notifyNow(new GiftVoucherNotification($voucher, $recipient['name']));

        ($this->recordEvent)($voucher, $event, $source, $actor, metadata: ['to' => $recipient['email']]);

        return $recipient['email'];
    }

    protected function sendReceipt(GiftVoucher $voucher, GiftVoucherEventType $event, CreditActorSource $source, ?User $actor = null): string
    {
        $purchase = $voucher->purchase;

        Notification::route('mail', $purchase->buyer_email)->notifyNow(new GiftVoucherReceiptNotification($voucher));

        ($this->recordEvent)($voucher, $event, $source, $actor, metadata: ['to' => $purchase->buyer_email]);

        return $purchase->buyer_email;
    }
}
