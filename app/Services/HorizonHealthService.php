<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * Whether Horizon is processing queues, for the external monitor at /health/horizon.
 *
 * A Horizon master keeps refreshing a short-lived Redis record while it runs, so a master
 * that died, or never started (supervisord pointing at a removed PHP binary), drops out of
 * the repository within seconds. This is the same reading `php artisan horizon:status` gives.
 */
class HorizonHealthService
{
    public const STATUS_RUNNING = 'running';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_UNREACHABLE = 'unreachable';

    public function __construct(protected MasterSupervisorRepository $masters) {}

    /**
     * @return array{status: string, masters: int}
     */
    public function check(): array
    {
        try {
            $masters = collect($this->masters->all());
        } catch (Throwable $e) {
            Log::warning('HorizonHealthService::check could not read Horizon state', ['error' => $e->getMessage()]);

            return ['status' => self::STATUS_UNREACHABLE, 'masters' => 0];
        }

        $status = match (true) {
            $masters->isEmpty() => self::STATUS_INACTIVE,
            $masters->every(fn (object $master): bool => $master->status === 'paused') => self::STATUS_PAUSED,
            default => self::STATUS_RUNNING,
        };

        return ['status' => $status, 'masters' => $masters->count()];
    }
}
