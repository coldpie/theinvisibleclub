<?php

namespace App\Http\Controllers\Admin;

use App\Actions\FileEntry;
use App\Enums\Medium;
use App\Http\Controllers\Controller;
use App\Http\Requests\EntryRequest;
use App\Models\Entry;
use App\Models\YearPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function create(): View
    {
        return view('entries.form', [
            'entry' => new Entry(['date' => today(), 'medium' => Medium::Movie]),
            'onTheGo' => Entry::onTheGo()->get(),
        ]);
    }

    public function store(EntryRequest $request, FileEntry $fileEntry): RedirectResponse
    {
        $entry = $fileEntry($request->validated(), $request->file('image'));

        return $this->toPage($entry)->with('status', 'Filed.');
    }

    public function edit(Entry $entry): View
    {
        return view('entries.form', ['entry' => $entry]);
    }

    public function update(EntryRequest $request, Entry $entry, FileEntry $fileEntry): RedirectResponse
    {
        $fileEntry($request->validated(), $request->file('image'), $entry);

        return $this->toPage($entry)->with('status', 'Saved.');
    }

    public function destroy(Entry $entry): RedirectResponse
    {
        $entry->delete();

        return redirect()->route('years.show', $entry->date?->year ?? today()->year)->with('status', 'Deleted.');
    }

    /** Finishes an entry that was on the go, today, at the top of today's lines. */
    public function finish(Entry $entry): RedirectResponse
    {
        abort_unless($entry->isOnTheGo(), 404);

        $entry->update(['date' => today(), 'position' => Entry::nextPosition()]);
        YearPage::firstOrCreate(['year' => $entry->date->year]);

        return $this->toPage($entry)->with('status', 'Finished.');
    }

    /** Stars an entry for the year's best-of post, or takes the star away. */
    public function star(Entry $entry): RedirectResponse
    {
        $entry->update(['starred' => ! $entry->starred]);

        return redirect()->to(url()->previous(route('years.show', $entry->date?->year ?? today()->year)).'#entry-'.$entry->id);
    }

    private function toPage(Entry $entry): RedirectResponse
    {
        return redirect()->to(route('years.show', $entry->date?->year ?? today()->year).'#entry-'.$entry->id);
    }
}
