<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A standalone post, such as the "best things" round-up that goes with a year.
 *
 * @property int|null $year The year this post rounds up; its page links here once published.
 */
#[Fillable(['slug', 'title', 'published_on', 'body', 'is_draft', 'year', 'source'])]
class Post extends Model
{
    /** Paths the site already uses, which a post's slug cannot take. */
    public const RESERVED_SLUGS = ['add', 'entries', 'login', 'logout', 'media', 'posts', 'search', 'images', 'up', 'storage', 'seen-read-heard'];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'is_draft' => 'boolean',
            'year' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_draft', false);
    }
}
