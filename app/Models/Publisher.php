<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Publisher extends Model
{
    use LogsActivity;

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_publisher');
    }

    public function activityLabel(): string
    {
        return $this->name;
    }
}
