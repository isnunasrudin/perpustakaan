<?php

namespace App\Services;

use App\Models\Alumnus;
use App\Models\Classroom;
use App\Models\Major;
use Illuminate\Support\Str;

class RombelService
{
    /**
     * Kode jurusan lama pada data alumni SLiMS.
     *
     * @var array<string, string>
     */
    private const LEGACY_MAJOR_CODES = [
        'TBG' => 'TATABOGA',
        'OTKP' => 'OTOMATISASITATAKELOL',
        'TBS' => 'TATABUSANA',
        'MM' => 'MULTIMEDIA',
        'AKL' => 'AKUNTANSIKEUANGANLEM',
        'BDP' => 'BISNISDARINGDANPEMAS',
        'TKJ' => 'TKJ',
        'TKKR' => 'TKKR',
        'MPK' => 'MPK',
        'DKV' => 'DKV',
        'AKT' => 'AKT',
        'BDG' => 'BISNISDIGITAL',
        'KLN' => 'KLN',
    ];

    /**
     * Pisahkan akhiran rombel (1-3) dari nama siswa.
     *
     * @return array{name: string, rombel: int|null}
     */
    public function split(string $name): array
    {
        $name = trim($name);

        if (preg_match('/^(.*\S)\s+([1-3])$/u', $name, $matches) === 1) {
            return ['name' => trim($matches[1]), 'rombel' => (int) $matches[2]];
        }

        // Variasi tanpa spasi: "NAMA1" / "NAMA2".
        if (preg_match('/^(.*[^\d])([1-3])$/u', $name, $matches) === 1 && mb_strlen($matches[1]) >= 3) {
            return ['name' => trim($matches[1]), 'rombel' => (int) $matches[2]];
        }

        return ['name' => $name, 'rombel' => null];
    }

    /**
     * Kelas rombel untuk kelas dasar, mis. "XI TKJ" + 2 -> "XI TKJ 2".
     * Mengembalikan null pada dry-run bila kelas belum ada.
     */
    public function classroomFor(Classroom $base, int $rombel, bool $write): ?Classroom
    {
        // Sudah berupa kelas rombel yang sama (mis. "XI TKJ 2" + 2).
        if (preg_match('/\s+'.preg_quote((string) $rombel, '/').'\s*$/u', $base->name) === 1) {
            return $base;
        }

        $name = Str::limit(trim($base->name.' '.$rombel), 100, '');

        $existing = Classroom::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        if (! $write) {
            return new Classroom([
                'name' => $name,
                'grade_level' => $base->grade_level,
                'major_id' => $base->major_id,
                'is_active' => $base->is_active,
            ]);
        }

        return Classroom::query()->create([
            'name' => $name,
            'grade_level' => $base->grade_level,
            'major_id' => $base->major_id,
            'is_active' => $base->is_active,
        ]);
    }

    /**
     * Kelas dasar alumni: dari relasi class_id, atau cocokkan classroom_name.
     */
    public function baseClassroomFor(Alumnus $alumnus): ?Classroom
    {
        if ($alumnus->class_id) {
            return Classroom::query()->find($alumnus->class_id);
        }

        if (blank($alumnus->classroom_name)) {
            return null;
        }

        return Classroom::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($alumnus->classroom_name))])
            ->first();
    }

    /**
     * Kelas lama yang tidak ada di master (mis. "XI TBG") dibuat sebagai arsip
     * nonaktif agar rombel alumni tetap tercatat.
     */
    public function legacyClassroom(Alumnus $alumnus, bool $write): ?Classroom
    {
        $raw = mb_strtoupper(trim((string) $alumnus->classroom_name));

        if (preg_match('/^(X|XI|XII)\s+([A-Z]{2,5})\b/u', $raw, $matches) !== 1) {
            return null;
        }

        $grade = $matches[1];
        $code = $matches[2];
        $major = Major::query()->where('code', self::LEGACY_MAJOR_CODES[$code] ?? $code)->first();

        if ($major === null) {
            return null;
        }

        $name = $grade.' '.$code;

        $existing = Classroom::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $attributes = [
            'name' => $name,
            'grade_level' => ['X' => 10, 'XI' => 11, 'XII' => 12][$grade] ?? null,
            'major_id' => $major->id,
            'is_active' => false,
        ];

        return $write ? Classroom::query()->create($attributes) : new Classroom($attributes);
    }
}
