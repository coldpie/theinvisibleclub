<?php

namespace App\Http\Controllers;

use App\Enums\Medium;
use App\Models\Entry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Searches every year's entries by words in the title, author, note, quote or thought,
 * and narrows them to one kind of medium. Either on its own lists all matches.
 */
class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = Medium::filters();
        $words = trim($request->string('q')->toString());
        $type = $request->string('type')->toString();
        $type = array_key_exists($type, $filters) ? $type : null;
        $entries = collect();

        if ($words !== '' || $type) {
            $entries = Entry::query()
                ->where('medium', '!=', Medium::Interlude)
                ->finished()
                ->when($type, fn (Builder $query) => $query->whereIn(
                    'medium',
                    array_map(fn (Medium $medium) => $medium->value, $filters[$type]['mediums']),
                ))
                ->when($words !== '', function (Builder $query) use ($words) {
                    $like = "%{$words}%";
                    $query->where(fn (Builder $any) => $any
                        ->where('title', 'like', $like)
                        ->orWhere('author', 'like', $like)
                        ->orWhere('note', 'like', $like)
                        ->orWhere('quote', 'like', $like)
                        ->orWhere('thought', 'like', $like));
                })
                ->newestFirst()
                ->get();
        }

        return view('search', [
            'words' => $words,
            'type' => $type,
            'filters' => $filters,
            'entries' => $entries,
            'months' => $entries->groupBy(fn (Entry $entry) => $entry->date->format('Y-m')),
        ]);
    }
}
