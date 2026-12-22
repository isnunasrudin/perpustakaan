<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class TurnstileVerifier
{
    public const ENDPOINT = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const TEST_SECRETS = [
        '1x0000000000000000000000000000000AA',
        '2x0000000000000000000000000000000AA',
        '3x0000000000000000000000000000000AA',
    ];

    public function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled');
    }

    public function siteKey(): ?string
    {
        $siteKey = trim((string) config('services.turnstile.site_key'));
        $secret = trim((string) config('services.turnstile.secret_key'));

        if ($siteKey === '' || $secret === '' || ($this->isTestSecret($secret) && ! app()->environment('local', 'testing'))) {
            return null;
        }

        return $siteKey;
    }

    public function verify(#[\SensitiveParameter] string $token, ?string $ip): bool
    {
        if ($this->siteKey() === null || $token === '' || strlen($token) > 2048) {
            return false;
        }

        $secret = (string) config('services.turnstile.secret_key');

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(10)->post(self::ENDPOINT, [
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (ConnectionException) {
            return false;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            return false;
        }

        if ($this->isTestSecret($secret)) {
            return app()->environment('local', 'testing');
        }

        $hostname = trim((string) config('services.turnstile.hostname')) ?: parse_url((string) config('app.url'), PHP_URL_HOST);
        $verifiedHostname = $response->json('hostname');
        if (! is_string($hostname) || $hostname === '' || ! is_string($verifiedHostname) || $response->json('action') !== 'login'
            || strcasecmp($verifiedHostname, $hostname) !== 0) {
            return false;
        }

        // Prevent concurrent redemption of the same token within this application.
        try {
            return Cache::add('turnstile:used:'.hash('sha256', $token), true, 300);
        } catch (Throwable) {
            return false;
        }
    }

    private function isTestSecret(#[\SensitiveParameter] string $secret): bool
    {
        return in_array($secret, self::TEST_SECRETS, true);
    }
}
