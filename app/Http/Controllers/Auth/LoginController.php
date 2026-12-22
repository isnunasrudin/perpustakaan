<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(TurnstileVerifier $turnstile): Response
    {
        return Inertia::render('Auth/Login', [
            'turnstileEnabled' => $turnstile->enabled(),
            'turnstileSiteKey' => $turnstile->enabled() ? $turnstile->siteKey() : null,
        ]);
    }

    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        if ($turnstile->enabled()) {
            $request->attributes->set('sip.audit.login_failure_reason', 'Verifikasi Cloudflare Turnstile gagal atau belum diselesaikan');
            $data = $request->validate(['turnstile_token' => ['required', 'string', 'max:2048']], [
                'turnstile_token.required' => 'Selesaikan verifikasi keamanan terlebih dahulu.',
            ]);

            if (! $turnstile->verify($data['turnstile_token'], $request->ip())) {
                throw ValidationException::withMessages(['turnstile_token' => 'Verifikasi keamanan gagal. Silakan coba lagi.']);
            }

            $request->attributes->remove('sip.audit.login_failure_reason');
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt([...$credentials, 'is_active' => true], $remember)) {
            throw ValidationException::withMessages([
                'username' => 'Nama pengguna atau kata sandi salah, atau akun Anda tidak aktif.',
            ]);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();

        $default = $user->isStaff() ? route('dashboard') : route('my.loans');

        return redirect()->intended($default);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari sistem.');
    }
}
