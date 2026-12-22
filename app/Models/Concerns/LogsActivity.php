<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;

/**
 * Mencatat pembuatan, perubahan, dan penghapusan model ke tabel activity_logs.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (self $model) => ActivityLog::record('created', $model, $model->activityDescription('created')));
        static::updated(function (self $model): void {
            if ($model->shouldLogUpdate()) {
                ActivityLog::record('updated', $model, $model->activityDescription('updated'));
            }
        });
        static::deleted(fn (self $model) => ActivityLog::record('deleted', $model, $model->activityDescription('deleted')));
        if (method_exists(static::class, 'restored')) {
            static::restored(fn (self $model) => ActivityLog::record('restored', $model, $model->activityDescription('restored')));
        }
    }

    protected function shouldLogUpdate(): bool
    {
        return true;
    }

    /**
     * Label pendek untuk mengenali objek di log aktivitas.
     */
    public function activityLabel(): string
    {
        return (string) ($this->name ?? $this->title ?? $this->inventory_code ?? '#'.$this->getKey());
    }

    /**
     * Nama objek dalam Bahasa Indonesia untuk pesan log.
     */
    protected function activitySubject(): string
    {
        return match (class_basename($this)) {
            'Major' => 'jurusan',
            'Classroom' => 'kelas',
            'Category' => 'kelas DDC',
            'CollectionType' => 'jenis koleksi',
            'Book' => 'buku',
            'BookCopy' => 'eksemplar',
            'User' => 'akun',
            'Loan' => 'peminjaman',
            'LoanExtension' => 'perpanjangan pinjaman',
            'Fine' => 'denda',
            'Alumnus' => 'alumni',
            'LoanRule' => 'aturan pinjam',
            default => strtolower(class_basename($this)),
        };
    }

    protected function activityDescription(string $action): string
    {
        $verb = match ($action) {
            'created' => 'Menambah',
            'updated' => 'Mengubah',
            'deleted' => 'Menghapus',
            'restored' => 'Memulihkan',
            default => ucfirst($action),
        };

        return $verb.' '.$this->activitySubject().' "'.$this->activityLabel().'"';
    }
}
