<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\HorizonHealthService;
use Illuminate\Http\JsonResponse;

/**
 * External dead-man switch for Horizon, polled by Icinga. Kept apart from the main health
 * check so a stopped queue worker does not take the web servers out of the load balancer,
 * and outside in-app alerting because a dead Horizon cannot send its own alert.
 * 503 when no master is running, every master is paused, or Redis cannot be read.
 */
class HorizonHealthController extends Controller
{
    /**
     * Check whether Horizon is processing queues.
     *
     * For external monitoring. `status` is `running` while a Horizon master is up, `inactive` when
     * none is, `paused` when every master is paused, and `unreachable` when Horizon's state in
     * Redis cannot be read. Anything but `running` answers 503.
     *
     * @unauthenticated
     *
     * @response 200 {"status": "running", "masters": 1}
     * @response 503 {"status": "inactive", "masters": 0}
     */
    public function __invoke(HorizonHealthService $horizon): JsonResponse
    {
        $result = $horizon->check();

        return response()->json($result, $result['status'] === HorizonHealthService::STATUS_RUNNING ? 200 : 503);
    }
}
