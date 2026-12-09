<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;

/**
 * Token-protected replacement for the Laravel scheduler.
 *
 * Free shared hosts such as InfinityFree do not provide cron jobs, so the
 * hourly recurrence generation and daily export cleanup can be triggered by
 * an external uptime/cron service (or manually) through this endpoint.
 */
class ScheduledTaskController extends Controller
{
    public function run(string $token): JsonResponse
    {
        $expected = (string) config('app.scheduler_token');

        abort_if($expected === '' || ! hash_equals($expected, $token), 404);

        Artisan::call('pfm:process-recurrences');
        $recurrences = trim(Artisan::output());

        Artisan::call('pfm:cleanup-expired-exports');
        $exports = trim(Artisan::output());

        return response()->json([
            'ok' => true,
            'recurrences' => $recurrences,
            'exports' => $exports,
        ]);
    }
}
