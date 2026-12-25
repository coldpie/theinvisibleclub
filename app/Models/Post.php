<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A standalone post, such as the "best things" round-ups that go with a year.
 */
#[Fillable(['slug', 'title', 'published_on', 'body', 'source'])]
class Post extends Model
{
    protected function casts(): array
    {
        return [
            'published_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
