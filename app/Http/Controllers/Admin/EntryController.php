<?php

namespace App\Http\Controllers\Admin;

use App\Actions\FileEntry;
use App\Enums\Medium;
use App\Http\Controllers\Controller;
use App\Http\Requests\EntryRequest;
use App\Models\Entry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EntryController extends Controller
{
    public function create(): View
    {
        return view('entries.form', [
            'entry' => new Entry(['date' => today(), 'medium' => Medium::Movie]),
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

        return redirect()->route('years.show', $entry->date->year)->with('status', 'Deleted.');
    }

    private function toPage(Entry $entry): RedirectResponse
    {
        return redirect()->to(route('years.show', $entry->date->year).'#entry-'.$entry->id);
    }
}
