<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class CollectionType extends Model
{
    use HasFactory, LogsActivity;

    public const DEFAULT_CODE = 'UMM';

    public const DEFAULTS = [
        'UMM' => 'Umum', 'FKS' => 'Fiksi', 'REF' => 'Referensi',
        'PKT' => 'Buku Paket', 'PKK' => 'Paket Kejuruan',
        'AV' => 'Audio Visual', 'BI' => 'Bank Indonesia',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function loanRules(): HasMany
    {
        return $this->hasMany(LoanRule::class);
    }

    public function activityLabel(): string
    {
        return $this->code.' — '.$this->name;
    }
}
