<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PushNotificationStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SanitiseLocalDatabase extends Command
{
    /**
     * Hosts treated as this machine. The command refuses any other database host.
     *
     * @var list<string>
     */
    private const LOCAL_HOSTS = ['127.0.0.1', 'localhost', '::1'];

    /**
     * @var string
     */
    protected $signature = 'db:sanitise-local
        {--dry-run : Show what would be cleared without changing anything}';

    /**
     * @var string
     */
    protected $description = 'Run after loading a production copy locally: clears queued and failed jobs, cancels pending pushes and removes push, app login, password reset, remember-me and HMRC tokens, so nothing local can reach real users. Local environment and local database host only. Safe to re-run.';

    public function handle(): int
    {
        $connection = config('database.default');
        $host = (string) config("database.connections.{$connection}.host");
        $database = (string) config("database.connections.{$connection}.database");

        if (! app()->environment('local')) {
            $this->error('Refused: APP_ENV is "'.app()->environment().'". This command only runs with APP_ENV=local.');

            return self::FAILURE;
        }

        if (! in_array($host, self::LOCAL_HOSTS, true)) {
            $this->error("Refused: the database host is \"{$host}\". This command only runs against a database on this machine.");

            return self::FAILURE;
        }

        $this->info("Database: {$database} on {$host}");

        $steps = $this->steps();

        $this->table(['What', 'Rows'], array_map(
            fn (array $step): array => [$step['label'], $step['count']()],
            $steps,
        ));

        if ($this->option('dry-run')) {
            $this->warn('Dry run. Nothing was changed.');

            return self::SUCCESS;
        }

        $cleared = DB::transaction(fn (): array => array_map(
            fn (array $step): array => [$step['label'], $step['run']()],
            $steps,
        ));

        $this->table(['What', 'Rows cleared'], $cleared);
        $this->info('Done. Nothing local can push, email through the queue or call HMRC for real users.');

        Log::info('Local database sanitised', [
            'database' => $database,
            'cleared' => array_combine(array_column($cleared, 0), array_column($cleared, 1)),
        ]);

        return self::SUCCESS;
    }

    /**
     * Each step: a label, how many rows it affects now, and the change.
     *
     * @return list<array{label: string, count: callable(): int, run: callable(): int}>
     */
    private function steps(): array
    {
        return [
            [
                'label' => 'Queued jobs (deleted)',
                'count' => fn (): int => DB::table('jobs')->count(),
                'run' => fn (): int => DB::table('jobs')->delete(),
            ],
            [
                'label' => 'Failed jobs (deleted)',
                'count' => fn (): int => DB::table('failed_jobs')->count(),
                'run' => fn (): int => DB::table('failed_jobs')->delete(),
            ],
            [
                'label' => 'Job batches (deleted)',
                'count' => fn (): int => DB::table('job_batches')->count(),
                'run' => fn (): int => DB::table('job_batches')->delete(),
            ],
            [
                'label' => 'Pending push notifications (marked cancelled)',
                'count' => fn (): int => $this->pendingPushes()->count(),
                'run' => fn (): int => $this->pendingPushes()->update([
                    'status' => PushNotificationStatus::CANCELLED->value,
                    'updated_at' => now(),
                ]),
            ],
            [
                'label' => 'User push tokens (cleared)',
                'count' => fn (): int => DB::table('users')->whereNotNull('expo_push_token')->count(),
                'run' => fn (): int => DB::table('users')->whereNotNull('expo_push_token')->update(['expo_push_token' => null]),
            ],
            [
                'label' => 'App login tokens (deleted)',
                'count' => fn (): int => DB::table('personal_access_tokens')->count(),
                'run' => fn (): int => DB::table('personal_access_tokens')->delete(),
            ],
            [
                'label' => 'Password reset tokens (deleted)',
                'count' => fn (): int => DB::table('password_reset_tokens')->count(),
                'run' => fn (): int => DB::table('password_reset_tokens')->delete(),
            ],
            [
                'label' => 'Remember-me tokens (cleared)',
                'count' => fn (): int => DB::table('users')->whereNotNull('remember_token')->count(),
                'run' => fn (): int => DB::table('users')->whereNotNull('remember_token')->update(['remember_token' => null]),
            ],
            [
                'label' => 'HMRC tokens (deleted, fingerprints cascade)',
                'count' => fn (): int => DB::table('hmrc_tokens')->count(),
                'run' => fn (): int => DB::table('hmrc_tokens')->delete(),
            ],
        ];
    }

    private function pendingPushes(): Builder
    {
        return DB::table('push_notifications')->where('status', PushNotificationStatus::PENDING->value);
    }
}
