<?php

namespace App\Models;

use App\Enums\Role;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\LogsActivity;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['slims_member_id', 'name', 'username', 'email', 'password', 'role', 'class_id', 'major_id', 'nis_nip', 'phone', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, SoftDeletes;

    protected function shouldLogUpdate(): bool
    {
        return array_diff(array_keys($this->getChanges()), ['last_login_at', 'remember_token', 'updated_at']) !== [];
    }

    protected function activityDescription(string $action): string
    {
        $verb = match (true) {
            $action === 'created' => 'Menambah',
            $action === 'deleted' => 'Menghapus',
            $action === 'restored' => 'Memulihkan',
            $this->wasChanged('password') => 'Mengubah kata sandi',
            $this->wasChanged('is_active') => $this->is_active ? 'Mengaktifkan' : 'Menonaktifkan',
            default => 'Mengubah data',
        };

        return $verb.' akun "'.$this->name.'"';
    }

    /**
     * @var array<int, string>
     */
    protected $appends = ['role_label', 'initials', 'is_staff'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class, 'class_id');
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->role?->label() ?? '—';
    }

    public function getInitialsAttribute(): string
    {
        return $this->initials();
    }

    public function getIsStaffAttribute(): bool
    {
        return (bool) $this->role?->isStaff();
    }

    public function loans(): MorphMany
    {
        return $this->morphMany(Loan::class, 'borrower');
    }

    public function fines(): MorphMany
    {
        return $this->morphMany(Fine::class, 'borrower');
    }

    public function isStaff(): bool
    {
        return $this->role->isStaff();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Inisial nama untuk avatar.
     */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2));

        return mb_strtoupper(implode('', $initials)) ?: '?';
    }
}
