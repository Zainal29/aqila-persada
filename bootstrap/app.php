<?php

use App\Http\Middleware\EnsureMentorPortalAccess;
use App\Http\Middleware\EnsureStudentPortalAccess;
use App\Http\Middleware\EnsureWebPortalAccess;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'portal.web' => EnsureWebPortalAccess::class,
            'portal.student' => EnsureStudentPortalAccess::class,
            'portal.mentor' => EnsureMentorPortalAccess::class,
        ]);
        $middleware->preventRequestForgery(except: [
            'webhooks/xendit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
