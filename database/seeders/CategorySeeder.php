<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Kategori dasar mengikuti klasifikasi DDC + kategori praktis.
     */
    public function run(): void
    {
        foreach (Category::DDC_CLASSES as $code => $name) {
            Category::query()->firstOrCreate(['code' => (string) $code], ['name' => $name]);
        }
    }
}
