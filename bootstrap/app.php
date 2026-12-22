<?php

use App\Exceptions\AccountNotActiveException;
use App\Exceptions\CreditRequestAlreadyDecidedException;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\TransferNotAllowedException;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (InsufficientFundsException $exception, Request $request) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], 409)
                : null;
        });

        $exceptions->render(function (AccountNotActiveException $exception, Request $request) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], 409)
                : null;
        });

        $exceptions->render(function (TransferNotAllowedException $exception, Request $request) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], 422)
                : null;
        });

        $exceptions->render(function (CreditRequestAlreadyDecidedException $exception, Request $request) {
            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $exception->getMessage()], 409)
                : null;
        });
    })->create();
