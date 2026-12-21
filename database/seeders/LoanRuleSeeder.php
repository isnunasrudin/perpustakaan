<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\LoanRule;
use Illuminate\Database\Seeder;

class LoanRuleSeeder extends Seeder
{
    /**
     * Aturan bawaan per peran (berlaku untuk semua kategori). Aturan khusus
     * kategori ditambahkan lewat menu "Aturan pinjam".
     */
    public function run(): void
    {
        foreach ([Role::Siswa, Role::Guru] as $role) {
            $values = LoanRule::FALLBACKS[$role->value];

            LoanRule::query()->updateOrCreate(
                ['role' => $role->value, 'category_id' => null, 'collection_type_id' => null],
                [
                    ...$values,
                    'is_active' => true,
                ],
            );
        }
    }
}
