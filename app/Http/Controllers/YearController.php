<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Models\Post;
use App\Models\YearPage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class YearController extends Controller
{
    /** The newest year that has entries. */
    public function latest(): View
    {
        $latest = Entry::max('date');

        return $this->page($latest ? Carbon::parse($latest)->year : today()->year);
    }

    public function show(int $year): View
    {
        abort_unless(
            auth()->check() || Entry::inYear($year)->exists() || YearPage::whereKey($year)->exists(),
            404,
        );

        return $this->page($year);
    }

    private function page(int $year): View
    {
        $entries = Entry::inYear($year)->newestFirst()->get();
        $years = YearPage::orderByDesc('year')->pluck('year');

        return view('years.show', [
            'year' => $year,
            'page' => YearPage::find($year) ?? new YearPage(['year' => $year]),
            'months' => $entries->groupBy(fn (Entry $entry) => $entry->date->month)
                ->map(fn (Collection $monthEntries) => $this->blocks($monthEntries)),
            'stamp' => $year < today()->year ? Carbon::create($year, 12, 31) : ($entries->first()?->date ?? today()),
            'years' => $years,
            'bestOf' => Post::published()->where('year', $year)->first(),
            'previousYear' => $years->first(fn (int $other) => $other < $year),
        ]);
    }

    /**
     * Splits a month into runs of entry lines and the interludes between them,
     * so each run becomes its own list, as on the original pages.
     *
     * @param  Collection<int, Entry>  $entries
     * @return list<Entry|list<Entry>>
     */
    private function blocks(Collection $entries): array
    {
        $blocks = [];
        $run = [];

        foreach ($entries as $entry) {
            if ($entry->isInterlude()) {
                if ($run) {
                    $blocks[] = $run;
                    $run = [];
                }

                $blocks[] = $entry;

                continue;
            }

            $run[] = $entry;
        }

        if ($run) {
            $blocks[] = $run;
        }

        return $blocks;
    }
}
