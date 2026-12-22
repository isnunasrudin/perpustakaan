<?php

namespace App\Services;

use App\Models\Alumnus;
use App\Models\Classroom;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AlumniService
{
    /**
     * Pindahkan satu anggota menjadi alumni: salin identitas, alihkan seluruh
     * pinjaman & denda ke alumni, lalu hapus permanen baris user.
     */
    public function transfer(
        User $user,
        ?int $graduationYear = null,
        ?string $notes = null,
        bool $allowOutstanding = false,
        ?string $name = null,
    ): Alumnus {
        $this->requireOutstandingConfirmation(User::query()->where('id', $user->getKey()), $allowOutstanding);

        return DB::transaction(function () use ($user, $graduationYear, $notes, $name): Alumnus {
            $attributes = [
                'name' => $name ?? $user->name,
                'username' => $user->username,
                'nis_nip' => $user->nis_nip,
                'class_id' => $user->class_id,
                'major_id' => $user->major_id,
                'phone' => $user->phone,
                'graduation_year' => $graduationYear,
                'transferred_at' => now(),
                'notes' => $notes,
            ];

            $alumnus = filled($user->slims_member_id)
                ? Alumnus::query()->updateOrCreate(['slims_member_id' => $user->slims_member_id], $attributes)
                : Alumnus::query()->create($attributes);

            $this->reassign($user, $alumnus);

            $user->forceDelete();

            return $alumnus;
        });
    }

    public function requireOutstandingConfirmation(Builder $students, bool $confirmed): void
    {
        if ($confirmed) {
            return;
        }

        $count = $students->where(function (Builder $query): void {
            $query->whereHas('loans', fn (Builder $loans) => $loans->active())
                ->orWhereHas('fines', fn (Builder $fines) => $fines->unpaid());
        })->count();

        if ($count > 0) {
            throw ValidationException::withMessages([
                'confirm_outstanding' => $count.' siswa masih memiliki pinjaman aktif dan/atau denda belum lunas. Seluruh tanggungan akan tetap tercatat atas nama alumni dan dapat diselesaikan setelah kelulusan.',
            ]);
        }
    }

    public function transferClassroom(Classroom $classroom, ?int $graduationYear = null, bool $allowOutstanding = false): int
    {
        $students = User::query()->where('class_id', $classroom->id)->where('role', 'siswa');

        return DB::transaction(function () use ($students, $classroom, $graduationYear, $allowOutstanding): int {
            $this->requireOutstandingConfirmation(clone $students, $allowOutstanding);

            $transferred = 0;

            $students->chunkById(200, function ($members) use ($classroom, $graduationYear, $allowOutstanding, &$transferred): void {
                foreach ($members as $member) {
                    $this->transfer($member, $graduationYear, 'Lulus dari '.$classroom->name, allowOutstanding: $allowOutstanding);
                    $transferred++;
                }
            });

            return $transferred;
        });
    }

    private function reassign(User $user, Alumnus $alumnus): void
    {
        $attributes = [
            'borrower_type' => Alumnus::class,
            'borrower_id' => $alumnus->getKey(),
        ];

        Loan::query()
            ->where('borrower_type', User::class)
            ->where('borrower_id', $user->getKey())
            ->update($attributes);

        Fine::query()
            ->where('borrower_type', User::class)
            ->where('borrower_id', $user->getKey())
            ->update($attributes);
    }
}
