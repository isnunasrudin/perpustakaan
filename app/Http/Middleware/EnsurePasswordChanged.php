<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Paksa pengguna mengganti kata sandi awal sebelum memakai aplikasi.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_if($user !== null && ! $user->is_active, 403, 'Akun Anda tidak aktif.');

        $isExempt = $request->routeIs('profile.*') || $request->routeIs('logout');

        if ($user?->must_change_password && ! $isExempt) {
            return redirect()->route('profile.edit')
                ->with('status', 'Demi keamanan, silakan ganti kata sandi awal Anda terlebih dahulu.');
        }

        return $next($request);
    }
}
