<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, LogsActivity;

    public const DDC_CLASSES = [
        '000' => 'Karya Umum', '100' => 'Filsafat & Psikologi', '200' => 'Agama',
        '300' => 'Ilmu Sosial', '400' => 'Bahasa', '500' => 'Sains & Matematika',
        '600' => 'Teknologi & Terapan', '700' => 'Seni & Olahraga', '800' => 'Sastra',
        '900' => 'Sejarah & Geografi', 'UNK' => 'Belum Diklasifikasikan',
    ];

    public function scopeDdcClasses(Builder $query): Builder
    {
        return $query->whereIn('code', array_map('strval', array_keys(self::DDC_CLASSES)));
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function activityLabel(): string
    {
        return $this->code.' — '.$this->name;
    }
}
