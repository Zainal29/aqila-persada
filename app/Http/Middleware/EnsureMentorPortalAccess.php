<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMentorPortalAccess
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->hasRole('mentor') || $user->mentorProfile()->exists()) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
            abort(403, 'Hanya akun mentor yang dapat mengakses halaman ini.');
        }

        return redirect()
            ->route('mentor.profile')
            ->with('warning', 'Ajukan profil mentor terlebih dahulu untuk mengakses Portal Mentor.');
    }
}
