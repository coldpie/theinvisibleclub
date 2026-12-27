<?php

namespace App\Actions;

use App\Enums\Medium;
use App\Http\Requests\EntryRequest;
use App\Models\Entry;
use App\Models\YearPage;
use App\Support\ImageStore;
use Illuminate\Http\UploadedFile;

/**
 * Files a new entry, or saves changes to one, applying the house style: capitals for the
 * mediums that use them and quotation marks around a quote.
 *
 * An entry saved with status "started" has no date: it is on the go until it is finished,
 * when it moves to the top of its finish date.
 *
 * The add form uses it today; a future "add by email" handler should turn the message into
 * the same fields and call it with source "email".
 */
class FileEntry
{
    /**
     * @param  array<string, mixed>  $fields  Validated fields from {@see EntryRequest}.
     */
    public function __invoke(array $fields, ?UploadedFile $image = null, ?Entry $entry = null, string $source = 'web'): Entry
    {
        $medium = Medium::from($fields['medium']);
        $entry ??= new Entry(['source' => $source, 'position' => Entry::nextPosition()]);
        $mediumChanged = ! $entry->exists || $entry->medium !== $medium;

        $title = trim((string) ($fields['title'] ?? ''));

        if ($medium->usesCapitals() && $mediumChanged) {
            $title = mb_strtoupper($title);
        }

        $quote = trim((string) ($fields['quote'] ?? ''));

        if ($quote !== '' && $quote !== trim((string) $entry->quote) && ! preg_match('/^[“"‘\'>*_<\[!]/u', $quote)) {
            $quote = "“{$quote}”";
        }

        $isOnTheGo = ($fields['status'] ?? 'finished') === 'started' && $medium !== Medium::Interlude;

        if ($entry->exists && $entry->date === null && ! $isOnTheGo) {
            $entry->position = Entry::nextPosition();
        }

        $entry->fill([
            'date' => $isOnTheGo ? null : $fields['date'],
            'date_is_approximate' => ! $isOnTheGo && (bool) ($fields['date_is_approximate'] ?? false),
            'medium' => $medium,
            'title' => $title !== '' ? $title : null,
            'url' => $fields['url'] ?? null,
            'abandoned' => (bool) ($fields['abandoned'] ?? false),
            'starred' => (bool) ($fields['starred'] ?? $entry->starred),
            'author' => $fields['author'] ?? null,
            'note' => $fields['note'] ?? null,
            'started_on' => $fields['started_on'] ?? null,
            'emoji' => $fields['emoji'] ?? null,
            'quote' => $quote !== '' ? $quote : null,
            'thought' => $fields['thought'] ?? null,
            'body' => $fields['body'] ?? null,
        ]);

        if ($image) {
            $this->attach($entry, $image);
        }

        $entry->save();

        if ($entry->date) {
            YearPage::firstOrCreate(['year' => $entry->date->year]);
        }

        return $entry;
    }

    /**
     * An image is the content of an interlude, and hangs under the thought of an entry.
     */
    private function attach(Entry $entry, UploadedFile $image): void
    {
        $stored = ImageStore::storeUpload($image);
        $markdown = '[![]('.$stored['display'].')]('.($entry->isInterlude() && $entry->url ? $entry->url : $stored['full']).')';

        if ($entry->isInterlude()) {
            $entry->body = trim($markdown."\n\n".$entry->body);
            $entry->url = null;

            return;
        }

        $entry->thought = trim($entry->thought."\n\n".$markdown);
    }
}
