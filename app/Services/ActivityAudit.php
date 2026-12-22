<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Input\InputInterface;
use Throwable;

class ActivityAudit
{
    public function login(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->authentication('login', 'Autentikasi berhasil', $event->user);
        }
    }

    public function failed(Failed $event): void
    {
        $username = $event->credentials['username'] ?? null;
        $this->authentication('login_failed', 'Autentikasi gagal: kredensial salah atau akun tidak aktif', null, is_string($username) ? $username : null);
    }

    public function logout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->authentication('logout', 'Keluar dari sistem', $event->user);
        }
    }

    private function authentication(string $action, string $description, ?User $actor = null, ?string $username = null): void
    {
        $request = app()->bound('request') ? request() : null;
        if ($request?->route()) {
            $events = $request->attributes->get('sip.audit.authentication', []);
            $events[] = [$action, $description, $actor, $username];
            $request->attributes->set('sip.audit.authentication', $events);

            return;
        }

        $this->write($action, $description, $actor, $actor, $username);
    }

    public function requestHandled(RequestHandled $event): void
    {
        try {
            $this->auditRequest($event);
        } catch (Throwable $exception) {
            Log::error('Gagal memproses audit permintaan', [
                'route_name' => $event->request->route()?->getName(),
                'status_code' => $event->response->getStatusCode(),
                'exception_type' => $exception::class,
            ]);
        }
    }

    private function auditRequest(RequestHandled $event): void
    {
        $request = $event->request;
        $status = $event->response->getStatusCode();
        $route = $request->route();
        if ($request->is('up') || $request->routeIs('boost.*') || ($route === null && $status < 400)) {
            return;
        }

        $actor = $request->hasSession() ? $request->user() : null;
        $actor = $actor instanceof User ? $actor : null;
        $authentication = $request->attributes->get('sip.audit.authentication', []);
        foreach ($authentication as [$action, $description, $user, $username]) {
            $this->write($action, $description, $user, $user, $username, $status);
        }

        $name = $route?->getName() ?? 'rute tidak dikenal';
        if ($request->routeIs('login.store')) {
            if ($authentication === []) {
                $this->write('login_failed', $status === 429 ? 'Autentikasi dibatasi: terlalu banyak percobaan' : $request->attributes->get('sip.audit.login_failure_reason', 'Permintaan login gagal atau tidak diproses'), null, null, $this->attemptedUsername($request), $status);
            }

            return;
        }
        if ($request->routeIs('logout') && $authentication !== []) {
            return;
        }

        $subject = collect($route?->parameters() ?? [])->first(fn (mixed $parameter): bool => $parameter instanceof Model);
        $denied = in_array($status, [401, 403, 419, 429], true)
            || ($status >= 300 && $status < 400 && $actor === null && in_array('auth', $route?->gatherMiddleware() ?? [], true))
            || ($status >= 300 && $status < 400 && $actor?->must_change_password && in_array('password.changed', $route?->gatherMiddleware() ?? [], true) && ! $request->routeIs('profile.*', 'logout'));
        $failed = $status >= 400 || (! $request->isMethodSafe() && $request->hasSession() && $request->session()->has('errors'));

        $action = match (true) {
            $denied => 'access_denied',
            $request->routeIs('profile.update') => $failed ? 'password_failed' : 'password_changed',
            $failed => 'request_failed',
            $request->isMethodSafe() => 'viewed',
            default => 'submitted',
        };
        $operation = match ($name) {
            'circulation.store' => 'Catat peminjaman',
            'circulation.return' => 'Catat pengembalian',
            'circulation.extend', 'my.loans.extend' => 'Perpanjang pinjaman',
            'circulation.lost' => 'Catat buku hilang',
            'fines.pay' => 'Bayar denda',
            'fines.waive' => 'Bebaskan denda',
            'members.import' => 'Impor anggota',
            'books.import' => 'Impor buku',
            'alumni.transfer', 'alumni.bulk' => 'Pindahkan anggota ke alumni',
            'classrooms.promote', 'classrooms.promote-all' => 'Naikkan kelas siswa',
            'settings.backup' => 'Cadangkan database',
            'reports.export' => 'Ekspor laporan CSV',
            'reports.pdf' => 'Unduh laporan PDF',
            'print.cards' => 'Cetak kartu anggota',
            'print.labels' => 'Cetak label buku',
            'users.reset-password', 'members.reset-password' => 'Reset kata sandi akun',
            default => $name,
        };
        $description = match ($action) {
            'access_denied' => 'Akses ditolak',
            'request_failed' => 'Permintaan gagal',
            'password_changed' => 'Mengubah kata sandi sendiri',
            'password_failed' => 'Gagal mengubah kata sandi sendiri',
            'viewed' => 'Mengakses halaman/layanan',
            default => 'Menjalankan aksi',
        };

        $this->write($action, $description.' — '.$operation, $actor, $subject, null, $status);
    }

    public function commandStarting(CommandStarting $event): void
    {
        if (str_starts_with($event->command, 'sip:')) {
            $this->write('command_started', 'Memulai command '.$event->command.$this->commandMode($event->input), $this->commandActor());
        }
    }

    public function commandFinished(CommandFinished $event): void
    {
        if (str_starts_with($event->command, 'sip:')) {
            $this->write($event->exitCode === 0 ? 'command' : 'command_failed', 'Command '.$event->command.$this->commandMode($event->input).' selesai (exit '.$event->exitCode.')', $this->commandActor());
        }
    }

    private function commandMode(InputInterface $input): string
    {
        if (! $input->hasOption('write')) {
            return '';
        }

        return $input->getOption('write') ? ' [write]' : ' [dry-run]';
    }

    private function commandActor(): ?User
    {
        return auth()->hasUser() && auth()->user() instanceof User ? auth()->user() : null;
    }

    private function attemptedUsername(Request $request): ?string
    {
        $username = $request->input('username');

        return is_string($username) ? $username : null;
    }

    private function write(string $action, string $description, ?User $actor = null, ?Model $subject = null, ?string $username = null, ?int $status = null): void
    {
        try {
            ActivityLog::writeEvent($action, $description, $actor, $subject, $username, $status);
        } catch (Throwable $exception) {
            Log::error('Gagal menyimpan audit aktivitas', [
                'action' => $action,
                'description' => $description,
                'user_id' => $actor?->getKey(),
                'actor_username' => ActivityLog::usernameSnapshot($username ?? $actor?->username),
                'route_name' => app()->bound('request') ? request()->route()?->getName() : null,
                'ip' => $status !== null && app()->bound('request') ? request()->ip() : null,
                'status_code' => $status,
                'exception_type' => $exception::class,
            ]);
        }
    }
}
