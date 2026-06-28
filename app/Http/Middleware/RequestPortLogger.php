<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class RequestPortLogger
{
    public function handle(Request $request, Closure $next): Response
    {
        $port = $request->getPort();
        $host = $request->getHost();
        $method = $request->method();
        $uri = $request->getRequestUri();

        // Log::error("Request started on port {$port}", [
        //     'method' => $method,
        //     'uri' => $uri,
        //     'host' => $host,
        //     'port' => $port,
        // ]);

        try {
            $response = $next($request);

            // Log::error("Request ended on port {$port}", [
            //     'method' => $method,
            //     'uri' => $uri,
            //     'host' => $host,
            //     'port' => $port,
            //     'status' => $response->getStatusCode(),
            // ]);

            return $response;
        } catch (\Throwable $exception) {
            Log::error("Request failed on port {$port}", [
                'method' => $method,
                'uri' => $uri,
                'host' => $host,
                'port' => $port,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
