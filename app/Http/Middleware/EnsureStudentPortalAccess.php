<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentPortalAccess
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

        if ($user->hasRole('mentor') && ! $user->hasRole('siswa') && ! $user->studentOrders()->exists()) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->routeIs('student.materials.download', 'student.reports.qr')) {
                abort(403, 'Hanya akun siswa yang dapat mengakses halaman ini.');
            }

            return redirect()
                ->route('mentor.dashboard')
                ->with('warning', 'Akun mentor hanya dapat mengakses Portal Mentor.');
        }

        $isAffiliateOnly = $user->hasRole('afiliator')
            && ! $user->hasRole('siswa')
            && ! $user->studentOrders()->exists();

        if ($isAffiliateOnly && ! $request->routeIs('student.affiliate', 'affiliate.portal')) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire') || $request->routeIs('student.materials.download', 'student.reports.qr')) {
                abort(403, 'Hanya akun siswa yang dapat mengakses halaman ini.');
            }

            return redirect()
                ->route('student.affiliate')
                ->with('warning', 'Akun afiliator hanya dapat mengakses Portal Afiliator.');
        }

        return $next($request);
    }
}
