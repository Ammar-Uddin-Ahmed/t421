<?php

use App\Http\Middleware\EnsureAdultAccount;
use App\Http\Middleware\EnsureChildFeatureAllowed;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\EnsureGuardianConsent;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\KeepChildInKidsMode;
use App\Http\Middleware\KeepChildOnQaidaPlayer;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api', 'middleware' => ['api', 'auth:sanctum']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            EnsureGuardianConsent::class,
            // Child-only routing first, so a child goes straight to the Qaida player (it does nothing while the flag is off).
            KeepChildOnQaidaPlayer::class,
            KeepChildInKidsMode::class,
        ]);
        $middleware->api(append: [
            SetLocale::class,
            EnsureGuardianConsent::class,
        ]);
        $middleware->alias([
            'role' => EnsureRole::class,
            'feature' => EnsureFeatureEnabled::class,
            'child' => EnsureChildFeatureAllowed::class,
            'adult' => EnsureAdultAccount::class,
        ]);
        $middleware->preventRequestForgery(except: [
            'webhooks/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
