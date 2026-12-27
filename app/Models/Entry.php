<?php

namespace App\Models;

use App\Enums\Medium;
use App\Support\Markup;
use Database\Factories\EntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * One line on a year page ("DD/MM — TITLE"), or an interlude such as an image between lines.
 *
 * @property bool $date_is_approximate The date is "finished by", shown as "( < DD/MM)".
 * @property Medium $medium
 * @property Carbon|null $date When it was finished; null while it is still on the go.
 * @property Carbon|null $started_on Shown after the title as "( < DD/MM)".
 */
#[Fillable(['date', 'date_is_approximate', 'position', 'medium', 'title', 'url', 'abandoned', 'starred', 'author', 'note', 'started_on', 'emoji', 'quote', 'thought', 'body', 'source'])]
class Entry extends Model
{
    /** @use HasFactory<EntryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'started_on' => 'date',
            'date_is_approximate' => 'boolean',
            'abandoned' => 'boolean',
            'starred' => 'boolean',
            'medium' => Medium::class,
        ];
    }

    /** Newest first; within a day, the most recently filed first. */
    public function scopeNewestFirst(Builder $query): void
    {
        $query->orderByDesc('date')->orderByDesc('position');
    }

    public function scopeInYear(Builder $query, int $year): void
    {
        $query->whereYear('date', $year);
    }

    public function isInterlude(): bool
    {
        return $this->medium === Medium::Interlude;
    }

    public static function nextPosition(): int
    {
        return ((int) static::max('position')) + 1;
    }

    /** "30/12", or "( < 12/12)" when only the latest possible date is known. */
    /** Started and not finished yet. */
    public function isOnTheGo(): bool
    {
        return $this->date === null && ! $this->isInterlude();
    }

    public function scopeOnTheGo(Builder $query): void
    {
        $query->whereNull('date')->where('medium', '!=', Medium::Interlude)->orderByDesc('started_on')->orderByDesc('position');
    }

    public function scopeFinished(Builder $query): void
    {
        $query->whereNotNull('date');
    }

    /** "30/12", "( < 12/12)" when only the latest possible date is known, or "since 03/01" while on the go. */
    public function dateLabel(): string
    {
        if ($this->date === null) {
            return $this->started_on ? 'since '.$this->started_on->format('d/m') : 'on the go';
        }

        return $this->date_is_approximate
            ? '( < '.$this->date->format('d/m').')'
            : $this->date->format('d/m');
    }

    /**
     * The title set in the typography of its medium, with its link and any strike-through.
     */
    public function titleHtml(): HtmlString
    {
        if (blank($this->title)) {
            return new HtmlString('');
        }

        $medium = $this->medium;
        $html = e($this->title);

        if ($this->url) {
            $html = '<a href="'.e($this->url).'">'.$html.'</a>';
        }

        if ($medium->isQuoted()) {
            $html = "“{$html}”";
        }

        if ($medium->hasAsterisk()) {
            $html .= '*';
        }

        if ($medium->isItalic()) {
            $html = "<em>{$html}</em>";
        }

        if ($medium->isBold()) {
            $html = "<strong>{$html}</strong>";
        }

        if ($this->abandoned) {
            $html = "<del>{$html}</del>";
        }

        return new HtmlString($html);
    }

    /**
     * What follows the title: "by Author", the note, "( < DD/MM)" for when it was started, and the emoji.
     */
    public function trailingHtml(): HtmlString
    {
        $note = Markup::inline($this->note);

        if ($note !== '' && $this->abandoned && blank($this->title)) {
            $note = "<del>{$note}</del>";
        }

        $parts = array_filter([
            filled($this->author) ? 'by '.e($this->author) : null,
            $note,
            $this->started_on && $this->date && $this->started_on->lt($this->date) ? '( &lt; '.$this->started_on->format('d/m').')' : null,
            filled($this->emoji) ? e($this->emoji) : null,
        ], fn (?string $part) => filled($part));

        $html = implode(' ', $parts);

        return new HtmlString(filled($this->title) && $html !== '' ? " {$html}" : $html);
    }
}
