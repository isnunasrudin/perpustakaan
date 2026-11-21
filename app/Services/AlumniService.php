<?php

namespace App\Services;

use App\Enums\LoanStatus;
use App\Exceptions\CirculationException;
use App\Models\Alumnus;
use App\Models\Classroom;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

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
        bool $allowActiveLoans = false,
        ?string $name = null,
    ): Alumnus {
        if (! $allowActiveLoans && $user->loans()->where('status', LoanStatus::Dipinjam->value)->exists()) {
            throw new CirculationException('Anggota "'.$user->name.'" masih memiliki pinjaman aktif. Kembalikan atau tandai hilang terlebih dahulu.');
        }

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

    /**
     * Pindahkan seluruh siswa pada satu kelas. Anggota yang masih meminjam
     * dilewati dan dilaporkan.
     *
     * @return array{transferred: int, skipped: int}
     */
    public function transferClassroom(Classroom $classroom, ?int $graduationYear = null): array
    {
        $transferred = 0;
        $skipped = 0;

        $classroom->users()
            ->where('role', 'siswa')
            ->orderBy('name')
            ->each(function (User $user) use ($classroom, $graduationYear, &$transferred, &$skipped): void {
                try {
                    $this->transfer($user, $graduationYear, 'Lulus dari '.$classroom->name);
                    $transferred++;
                } catch (CirculationException) {
                    $skipped++;
                }
            });

        return ['transferred' => $transferred, 'skipped' => $skipped];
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
