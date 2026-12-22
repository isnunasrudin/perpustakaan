<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Pustakawan = 'pustakawan';
    case Guru = 'guru';
    case Siswa = 'siswa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Pustakawan => 'Pustakawan',
            self::Guru => 'Guru / Karyawan',
            self::Siswa => 'Siswa',
        };
    }

    /**
     * Peran yang boleh mengakses area staf (pengelolaan perpustakaan).
     */
    public function isStaff(): bool
    {
        return in_array($this, [self::Admin, self::Pustakawan], true);
    }

    public function loanRuleRole(): self
    {
        return $this->isStaff() ? self::Guru : $this;
    }

    /**
     * Peran yang boleh meminjam buku.
     */
    public function canBorrow(): bool
    {
        return match ($this) {
            self::Admin, self::Pustakawan, self::Guru, self::Siswa => true,
        };
    }

    /**
     * @return array<int, self>
     */
    public static function staff(): array
    {
        return [self::Admin, self::Pustakawan];
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
