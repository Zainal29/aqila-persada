<?php

use App\Http\Middleware\EnsureMentorPortalAccess;
use App\Http\Middleware\EnsureStudentPortalAccess;
use App\Http\Middleware\EnsureWebPortalAccess;
use App\Http\Middleware\VerifyXenditWebhookToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::prefix('webhooks')
                ->name('webhooks.')
                ->group(base_path('routes/webhooks.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'portal.web' => EnsureWebPortalAccess::class,
            'portal.student' => EnsureStudentPortalAccess::class,
            'portal.mentor' => EnsureMentorPortalAccess::class,
        ]);

        // Memastikan token dicek sebelum throttle (ikut aman meski nanti pakai api/SubstituteBindings)
        $middleware->prependToPriorityList(
            before: ThrottleRequests::class,
            prepend: VerifyXenditWebhookToken::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'webhooks/*') || $request->expectsJson(),
        );
    })->create();
