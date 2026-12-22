<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'slims_member_id', 'user_id', 'name', 'username', 'nis_nip', 'class_id', 'major_id',
    'classroom_name', 'phone', 'graduation_year', 'transferred_at', 'notes',
])]
class Alumnus extends Model
{
    use LogsActivity;

    /**
     * @var array<int, string>
     */
    protected $appends = ['role_label', 'classroom_label'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transferred_at' => 'datetime',
            'graduation_year' => 'integer',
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

    public function loans(): MorphMany
    {
        return $this->morphMany(Loan::class, 'borrower');
    }

    public function fines(): MorphMany
    {
        return $this->morphMany(Fine::class, 'borrower');
    }

    /**
     * Alumni tidak punya peran login; perhitungan denda memakai aturan siswa.
     */
    public function getRoleAttribute(): Role
    {
        return Role::Siswa;
    }

    public function getRoleLabelAttribute(): string
    {
        return 'Alumni';
    }

    public function getClassroomLabelAttribute(): ?string
    {
        return $this->classroom?->name ?? $this->classroom_name;
    }
}
