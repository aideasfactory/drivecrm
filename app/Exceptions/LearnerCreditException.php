<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Support\GiftVouchers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * A gift voucher or credit request that cannot go ahead, with a stable
 * machine-readable reason for the app (e.g. `not_found`, `already_claimed`,
 * `cancelled`, `expired`, `too_many_attempts`, `credit_balance_changed`,
 * `credit_not_allowed_weekly`).
 */
class LearnerCreditException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        string $message,
        public readonly string $reason,
        public readonly int $status = 422,
        public readonly array $extra = [],
    ) {
        parent::__construct($message);
    }

    public static function notFound(): self
    {
        return new self("We couldn't find that voucher code. Check it and try again.", 'not_found', 404);
    }

    public static function alreadyClaimed(): self
    {
        return new self('This voucher code has already been claimed.', 'already_claimed', 409);
    }

    public static function cancelled(): self
    {
        return new self('This voucher has been cancelled and can no longer be used.', 'cancelled', 410);
    }

    public static function expired(?\DateTimeInterface $expiredAt = null): self
    {
        $when = $expiredAt ? ' on '.GiftVouchers::formatDate($expiredAt) : '';

        return new self("This voucher expired{$when} and can no longer be used.", 'expired', 410);
    }

    public static function tooManyAttempts(int $retryAfterSeconds): self
    {
        return new self(
            'Too many attempts. Please try again in '.max(1, (int) ceil($retryAfterSeconds / 60)).' minute(s).',
            'too_many_attempts',
            429,
            ['retry_after_seconds' => $retryAfterSeconds],
        );
    }

    public static function balanceChanged(int $expectedPence, int $actualPence): self
    {
        return new self(
            'Your credit balance has changed. Please refresh and try again.',
            'credit_balance_changed',
            409,
            ['expected_credit_pence' => $expectedPence, 'credit_to_apply_pence' => $actualPence],
        );
    }

    public static function weeklyNotAllowed(): self
    {
        return new self('Credit can only be used when paying in full.', 'credit_not_allowed_weekly', 422);
    }

    public static function notSelfService(): self
    {
        return new self('Credit can only be used on bookings the learner makes themselves.', 'credit_not_allowed', 422);
    }

    public function render(Request $request): ?JsonResponse
    {
        if (! $request->expectsJson() && ! $request->is('api/*')) {
            return null;
        }

        return response()->json([
            'message' => $this->getMessage(),
            'reason' => $this->reason,
            ...$this->extra,
        ], $this->status, $this->status === 429 ? ['Retry-After' => (string) ($this->extra['retry_after_seconds'] ?? 60)] : []);
    }
}
