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
        $categories = [
            ['code' => '000', 'name' => 'Karya Umum', 'description' => 'Komputer, informasi, karya umum'],
            ['code' => '100', 'name' => 'Filsafat & Psikologi', 'description' => 'Filsafat, psikologi, etika'],
            ['code' => '200', 'name' => 'Agama', 'description' => 'Agama dan kepercayaan'],
            ['code' => '300', 'name' => 'Ilmu Sosial', 'description' => 'Sosial, ekonomi, hukum, pendidikan'],
            ['code' => '400', 'name' => 'Bahasa', 'description' => 'Bahasa dan linguistik'],
            ['code' => '500', 'name' => 'Sains & Matematika', 'description' => 'Matematika, fisika, biologi'],
            ['code' => '600', 'name' => 'Teknologi & Terapan', 'description' => 'Teknik, kesehatan, pertanian'],
            ['code' => '700', 'name' => 'Seni & Olahraga', 'description' => 'Seni, musik, olahraga'],
            ['code' => '800', 'name' => 'Sastra', 'description' => 'Sastra Indonesia dan asing'],
            ['code' => '900', 'name' => 'Sejarah & Geografi', 'description' => 'Sejarah, geografi, biografi'],
            ['code' => 'FKS', 'name' => 'Fiksi', 'description' => 'Novel, cerpen, komik'],
            ['code' => 'REF', 'name' => 'Referensi', 'description' => 'Kamus, ensiklopedia, buku pegangan'],
            ['code' => 'PKT', 'name' => 'Buku Paket', 'description' => 'Buku pelajaran/paket dari sekolah'],
            ['code' => 'PKK', 'name' => 'Paket Kejuruan', 'description' => 'Modul dan buku kejuruan'],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(['code' => $category['code']], $category);
        }
    }
}
