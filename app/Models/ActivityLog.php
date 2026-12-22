<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'description', 'ip', 'actor_username', 'route_name', 'http_method', 'status_code'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const ACTIONS = [
        'created' => 'Menambah', 'updated' => 'Mengubah', 'deleted' => 'Menghapus',
        'restored' => 'Memulihkan', 'viewed' => 'Mengakses', 'submitted' => 'Menjalankan aksi',
        'request_failed' => 'Aksi gagal', 'access_denied' => 'Akses ditolak',
        'login' => 'Login berhasil', 'login_failed' => 'Login gagal', 'logout' => 'Logout',
        'password_changed' => 'Ganti kata sandi', 'password_failed' => 'Ganti kata sandi gagal',
        'command_started' => 'Command dimulai', 'command' => 'Command selesai', 'command_failed' => 'Command gagal',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'status_code' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Catat satu aktivitas pengguna. Tidak melakukan apa pun bila tidak ada
     * pengguna yang login (mis. saat seeder dijalankan).
     */
    public static function record(string $action, Model $subject, ?string $description = null): ?self
    {
        if (! auth()->hasUser()) {
            return null;
        }

        return static::writeEvent($action, $description ?? class_basename($subject).' #'.$subject->getKey(), auth()->user(), $subject);
    }

    public static function writeEvent(string $action, string $description, ?User $actor = null, ?Model $subject = null, ?string $attemptedUsername = null, ?int $statusCode = null): self
    {
        $request = app()->bound('request') ? request() : null;
        $route = $request?->route();
        $username = self::usernameSnapshot($attemptedUsername ?? $actor?->username);

        return static::query()->create([
            'user_id' => $actor?->getKey(),
            'actor_username' => $username,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'description' => Str::limit($description, 255, ''),
            'ip' => ($route || $statusCode !== null) ? $request?->ip() : null,
            'route_name' => $route ? $route->getName() : null,
            'http_method' => ($route || $statusCode !== null) ? $request?->method() : null,
            'status_code' => $statusCode,
        ]);
    }

    public static function usernameSnapshot(?string $username): ?string
    {
        if ($username === null) {
            return null;
        }

        return Str::limit(trim((string) preg_replace('/[\p{C}]+/u', '', mb_substr($username, 0, 255))), 255, '');
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst($this->action);
    }
}
