<?php

namespace App\Http\Middleware;

use Closure;

use Illuminate\Support\Facades\Log;

use Throwable;

class JopLogger
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
  
    public function handle($job, Closure $next)
    {
        Log::info('JOB STARTED', [
            'job' => get_class($job),
            'data' => $job,
        ]);

        try {

            $next($job);

            Log::info('JOB SUCCESS', [
                'job' => get_class($job),
            ]);

        } catch (Throwable $e) {

            Log::error('JOB FAILED', [
                'job' => get_class($job),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
