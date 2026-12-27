<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebPortalAccess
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

        if ($user->hasAnyRole(['pemilik', 'staf_jaga', 'staf_konten'])) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->routeIs('student.materials.download', 'student.reports.qr')) {
                abort(403, 'Akun admin hanya dapat mengakses panel Filament.');
            }

            if ($user->isBlocked()) {
                return redirect()->route('dashboard');
            }

            return redirect()->to('/admin');
        }

        return $next($request);
    }
}
