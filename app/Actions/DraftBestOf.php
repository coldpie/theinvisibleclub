<?php

namespace App\Actions;

use App\Enums\Medium;
use App\Models\Entry;
use App\Models\Post;
use App\Support\Markup;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Starts a year's "best things" post as a draft, in the shape of the 2019 and 2020 posts:
 * an intro, an index of sections, then one section per kind of thing listing the year's
 * starred entries in the order they were seen, each with its quote. The writing around
 * them is left to the editor.
 */
class DraftBestOf
{
    /** Section headings, keyed by the filters in {@see Medium::filters()}. */
    private const HEADINGS = [
        'movies' => 'Films',
        'tv' => 'TV and video',
        'art' => 'Art, events and theatre',
        'books' => 'Books',
        'audio' => 'Podcasts and audio',
        'articles' => 'Articles',
        'other' => 'Everything else',
    ];

    /**
     * Returns the year's existing best-of post if there is one, a new draft if anything
     * from the year is starred, or null when there is nothing to start from.
     */
    public function __invoke(int $year): ?Post
    {
        if ($existing = Post::where('year', $year)->first()) {
            return $existing;
        }

        $starred = Entry::inYear($year)
            ->where('starred', true)
            ->where('medium', '!=', Medium::Interlude)
            ->orderBy('date')
            ->orderBy('position')
            ->get();

        if ($starred->isEmpty()) {
            return null;
        }

        return Post::create([
            'slug' => $this->freeSlug("best-things-{$year}"),
            'title' => "The best things of {$year}",
            'published_on' => now()->year > $year ? "{$year}-12-31" : today(),
            'year' => $year,
            'is_draft' => true,
            'body' => $this->body($year, $this->sections($starred)),
        ]);
    }

    /**
     * @param  Collection<int, Entry>  $entries
     * @return array<string, Collection<int, Entry>>
     */
    private function sections(Collection $entries): array
    {
        $sections = [];

        foreach (Medium::filters() as $key => $filter) {
            $matching = $entries->filter(fn (Entry $entry) => in_array($entry->medium, $filter['mediums'], true));

            if ($matching->isNotEmpty()) {
                $sections[$key] = $matching;
            }
        }

        $other = $entries->filter(fn (Entry $entry) => $entry->medium === Medium::Other);

        if ($other->isNotEmpty()) {
            $sections['other'] = $other;
        }

        return $sections;
    }

    /**
     * @param  array<string, Collection<int, Entry>>  $sections
     */
    private function body(int $year, array $sections): string
    {
        $parts = [
            "*The “best of” version of [everything I read, saw and heard in {$year}](/{$year}).*",
            implode("<br>\n", array_map(
                fn (string $key) => '— ['.self::HEADINGS[$key].'](#'.$key.')',
                array_keys($sections),
            )),
        ];

        foreach ($sections as $key => $entries) {
            $parts[] = '<hr>';
            $parts[] = '<h1 id="'.$key.'">'.self::HEADINGS[$key].' <a class="head_anchor" href="#'.$key.'">#</a></h1>';

            foreach ($entries as $entry) {
                $line = '— '.$entry->titleHtml();

                if (filled($entry->author)) {
                    $line .= ' by '.e($entry->author);
                } elseif (blank($entry->title) && filled($entry->note)) {
                    $line .= Markup::inline($entry->note);
                }

                $parts[] = $line;

                if (filled($entry->quote)) {
                    $parts[] = Str::of($entry->quote)->explode("\n")->map(fn (string $text) => rtrim('> '.$text))->implode("\n");
                }
            }
        }

        return implode("\n\n", $parts)."\n";
    }

    private function freeSlug(string $slug): string
    {
        $candidate = $slug;

        for ($suffix = 2; Post::where('slug', $candidate)->exists(); $suffix++) {
            $candidate = "{$slug}-{$suffix}";
        }

        return $candidate;
    }
}
