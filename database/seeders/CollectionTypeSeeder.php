<?php

namespace Database\Seeders;

use App\Models\CollectionType;
use Illuminate\Database\Seeder;

class CollectionTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (CollectionType::DEFAULTS as $code => $name) {
            CollectionType::query()->firstOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
