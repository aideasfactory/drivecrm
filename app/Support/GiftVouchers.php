<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Gift voucher rules: the fixed amounts and their Stripe prices, the code
 * alphabet and the personal message limit.
 */
class GiftVouchers
{
    /**
     * Code characters: capitals and digits without the easily confused
     * O/0 and I/1. Eight characters give 32^8 (about 1.1 trillion) codes.
     */
    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const CODE_LENGTH = 8;

    /**
     * Stripe metadata `type` on voucher Checkout sessions and payments.
     */
    public const STRIPE_METADATA_TYPE = 'gift_voucher';

    /**
     * @return list<int> every fixed voucher amount in pence
     */
    public static function amounts(): array
    {
        return array_map('intval', array_keys((array) config('gift_vouchers.prices', [])));
    }

    /**
     * The amounts that have a Stripe price configured and can be bought.
     *
     * @return array<int, string> amount in pence => Stripe price id
     */
    public static function offeredPrices(): array
    {
        return array_filter(
            (array) config('gift_vouchers.prices', []),
            fn (mixed $priceId): bool => is_string($priceId) && $priceId !== '',
        );
    }

    public static function priceIdFor(int $amountPence): ?string
    {
        return self::offeredPrices()[$amountPence] ?? null;
    }

    public static function messageMaxLength(): int
    {
        return (int) config('gift_vouchers.message_max_length', 500);
    }

    public static function generateCode(): string
    {
        $code = '';
        $max = strlen(self::CODE_ALPHABET) - 1;

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * A personal message as plain text: tags removed, line breaks kept,
     * trimmed. Stored like this so it is never treated as HTML.
     */
    public static function cleanMessage(?string $message): ?string
    {
        if ($message === null) {
            return null;
        }

        $clean = trim(strip_tags(str_replace(["\r\n", "\r"], "\n", $message)));

        return $clean === '' ? null : $clean;
    }

    /**
     * Escape plain text for the Markdown email templates so a message is
     * shown exactly as typed and can never add links, images or formatting.
     */
    public static function escapeForMarkdown(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $escaped = (string) preg_replace('/([\\\\`*_{}\[\]()#+\-.!<>|~])/', '\\\\$1', $text);

        return str_replace("\n", "  \n> ", $escaped);
    }

    public static function formatPence(int $pence): string
    {
        return '£'.number_format($pence / 100, 2);
    }
}
