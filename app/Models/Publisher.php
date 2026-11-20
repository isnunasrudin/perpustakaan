<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Publisher extends Model
{
    use LogsActivity;

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function activityLabel(): string
    {
        return $this->name;
    }
}
