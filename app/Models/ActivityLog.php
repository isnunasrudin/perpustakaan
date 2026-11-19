<?php

namespace App\Models;

use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'description', 'ip'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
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

        return static::query()->create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'description' => $description ?? class_basename($subject).' #'.$subject->getKey(),
            'ip' => request()->ip(),
        ]);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Menambah',
            'updated' => 'Mengubah',
            'deleted' => 'Menghapus',
            default => ucfirst($this->action),
        };
    }
}
