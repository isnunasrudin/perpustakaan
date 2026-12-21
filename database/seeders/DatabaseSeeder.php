<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal aplikasi.
     *
     * Akun administrator bawaan: admin / password
     * WAJIB diganti sebelum aplikasi dipakai di lingkungan nyata.
     */
    public function run(): void
    {
        $this->call(SettingsSeeder::class);
        $this->call(CategorySeeder::class);
        $this->call(CollectionTypeSeeder::class);
        $this->call(LoanRuleSeeder::class);

        User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrator Perpustakaan',
                'email' => 'admin@perpus.local',
                'password' => 'password',
                'role' => Role::Admin,
                'is_active' => true,
            ],
        );
    }
}
