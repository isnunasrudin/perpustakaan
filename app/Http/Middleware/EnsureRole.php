<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Batasi akses rute berdasarkan peran pengguna.
     *
     * Contoh pemakaian: ->middleware('role:admin,pustakawan')
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);

        if (! $user->is_active) {
            abort(403, 'Akun Anda tidak aktif.');
        }

        $allowed = array_filter(
            array_map(fn (string $role): ?Role => Role::tryFrom($role), $roles),
        );

        abort_unless(in_array($user->role, $allowed, true), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}
