<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Same-host Cloudflare Tunnel: trust only the local proxy's original scheme.
        // Keep the actual deployment's trusted-proxy configuration if cloudflared is not local.
        $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_PROTO);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport(\App\Services\Api\ApiFailure::class);
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (!$request->is('api/v1/*')) return null;
            return \App\Services\Api\ApiFailure::response($e)
                ?? response()->json(['error'=>['code'=>'server_error','details'=>(object)[]]],500,['Cache-Control'=>'no-store, private']);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
