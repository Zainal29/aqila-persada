<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\XenditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyXenditWebhookToken
{
    public function __construct(
        private readonly XenditService $xenditService,
    ) {}

    /**
     * Validasi header x-callback-token memakai hash_equals() sebelum menyentuh payload/DB.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->xenditService->verifyCallbackToken($request->header('x-callback-token'))) {
            return response()->json(['message' => 'Token callback tidak valid.'], 403);
        }

        return $next($request);
    }
}
