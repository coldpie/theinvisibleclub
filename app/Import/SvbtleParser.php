<?php

namespace App\Import;

use App\Enums\Medium;
use Carbon\CarbonImmutable;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use League\HTMLToMarkdown\HtmlConverter;

/**
 * Reads saved Svbtle pages ("Seen / read / heard" years and the "best things" posts)
 * into plain arrays. It recognises the medium of each line from its typography, the way
 * the legend describes it, and keeps whatever it cannot place as a note or raw HTML.
 */
class SvbtleParser
{
    private const MONTHS = [
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4, 'may' => 5, 'june' => 6,
        'july' => 7, 'august' => 8, 'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
    ];

    /** @var list<string> Svbtle image file names referenced by everything parsed so far. */
    public array $images = [];

    /** @var list<string> Lines the parser could only partly understand, for review. */
    public array $warnings = [];

    private HTMLDocument $document;

    private HtmlConverter $converter;

    public function __construct()
    {
        $this->converter = new HtmlConverter([
            'strip_tags' => false,
            'header_style' => 'atx',
            'remove_nodes' => 'script',
        ]);
    }

    /**
     * @return array{year: int, intro: string, outro: string, legend_link: ?string, items: list<array<string, mixed>>}
     */
    public function parseYear(string $html): array
    {
        $article = $this->article($html);
        $title = $this->document->querySelector('h1.article_title')?->textContent ?? '';

        if (! preg_match('/(\d{4})/', $title, $match)) {
            throw new \RuntimeException("No year in page title: {$title}");
        }

        $year = (int) $match[1];
        $intro = [];
        $outro = [];
        $legendLink = null;
        $items = [];
        $phase = 'intro';
        $month = null;

        foreach ($article->childNodes as $node) {
            if (! $node instanceof Element) {
                continue;
            }

            $tag = $node->localName;
            $html = $this->outerHtml($node);

            if (in_array($tag, ['time', 'hr', 'figure'], true) || $node->classList->contains('article_title')) {
                continue;
            }

            if ($tag === 'h1' && $phase !== 'outro' && ($parsedMonth = $this->monthHeading($node->textContent))) {
                $month = $parsedMonth;
                $phase = 'months';

                continue;
            }

            if ($phase === 'intro') {
                if (str_contains($html, 'All caps, bold')) {
                    $links = $node->querySelectorAll('a');
                    $legendLink = $links->length ? $links->item($links->length - 1)->getAttribute('href') : null;
                } elseif (! str_contains($html, 'href="#january')) {
                    $intro[] = $html;
                }

                continue;
            }

            if ($phase === 'months' && $tag === 'ul') {
                foreach ($this->elements($node) as $li) {
                    if ($li->localName === 'li') {
                        $items[] = $this->entry($li, $month);
                    }
                }

                continue;
            }

            if ($phase === 'months' && in_array($tag, ['p', 'iframe', 'blockquote'], true)) {
                $items[] = ['kind' => 'interlude', 'month' => $month, 'body' => $this->rewrite($html)];

                continue;
            }

            $phase = 'outro';
            $outro[] = $html;
        }

        return [
            'year' => $year,
            'intro' => $this->rewrite(implode("\n\n", $intro)),
            'outro' => $this->rewrite(implode("\n\n", $outro)),
            'legend_link' => $legendLink,
            'items' => $this->dateInterludes($items),
        ];
    }

    /**
     * @return array{slug: string, title: string, published_on: string, body: string}
     */
    public function parsePost(string $html): array
    {
        $article = $this->article($html);
        $heading = $this->document->querySelector('h1.article_title a');
        $body = [];

        foreach ($article->childNodes as $node) {
            if ($node instanceof Element && ($node->localName === 'time' || $node->classList->contains('article_title'))) {
                continue;
            }

            $body[] = $node instanceof Element ? $this->outerHtml($node) : $node->textContent;
        }

        return [
            'slug' => basename(parse_url($heading->getAttribute('href'), PHP_URL_PATH)),
            'title' => trim($heading->textContent),
            'published_on' => $this->document->querySelector('time')->getAttribute('datetime'),
            'body' => $this->rewrite(trim(implode('', $body))),
        ];
    }

    /**
     * Points Svbtle image URLs at this site's copies and links between imported pages locally.
     */
    public function rewrite(string $html): string
    {
        $html = preg_replace_callback(
            '#https?://svbtleusercontent\.com/([A-Za-z0-9]+)(_small|_medium)?\.([A-Za-z0-9]+)#',
            function (array $match): string {
                $original = "{$match[1]}.{$match[3]}";
                $small = "{$match[1]}_small.{$match[3]}";
                array_push($this->images, $original, $small);

                return '/media/svbtle/'.($match[2] === '_small' ? $small : $original);
            },
            $html,
        );

        $html = preg_replace('#(?:https?://invisiblebookclub\.svbtle\.com)?/seen-read-heard-(\d{4})/?(?=["\s\#)])#', '/$1', $html);
        $html = preg_replace('#https?://invisiblebookclub\.svbtle\.com/seen-read-heard/?(?=["\s\#)])#', '/2023', $html);
        $html = preg_replace('#https?://invisiblebookclub\.svbtle\.com/(best-things-\d{4})#', '/$1', $html);

        $this->images = array_values(array_unique($this->images));

        return $html;
    }

    private function article(string $html): Element
    {
        $this->document = HTMLDocument::createFromString($html, LIBXML_NOERROR);

        return $this->document->querySelector('article') ?? throw new \RuntimeException('No <article> on page');
    }

    private function outerHtml(Node $node): string
    {
        return trim($this->document->saveHtml($node));
    }

    /**
     * @return array{year: int, month: int}|null
     */
    private function monthHeading(string $text): ?array
    {
        if (preg_match('/^\s*([A-Za-z]+)\s+(\d{4})/', $text, $match) && isset(self::MONTHS[strtolower($match[1])])) {
            return ['year' => (int) $match[2], 'month' => self::MONTHS[strtolower($match[1])]];
        }

        return null;
    }

    /**
     * @param  array{year: int, month: int}  $month
     * @return array<string, mixed>
     */
    private function entry(Element $li, array $month): array
    {
        $line = null;
        $quotes = [];

        foreach ($this->elements($li) as $child) {
            if ($child->localName === 'blockquote') {
                $quotes[] = $this->markdown($this->rewrite($child->innerHTML));
            } elseif ($child->localName === 'p' && $line === null) {
                $line = $child;
            }
        }

        $nodes = array_values(array_filter(
            iterator_to_array(($line ?? $li)->childNodes),
            fn (Node $node) => ! ($node instanceof Element && $node->localName === 'blockquote'),
        ));

        $entry = [
            'kind' => 'entry',
            'month' => $month,
            'date' => null,
            'date_is_approximate' => false,
            'medium' => Medium::Other,
            'title' => null,
            'url' => null,
            'abandoned' => false,
            'author' => null,
            'note' => null,
            'started_on' => null,
            'emoji' => null,
            'quote' => $quotes ? implode("\n\n", $quotes) : null,
        ];

        $source = trim(preg_replace('/\s+/u', ' ', ($line ?? $li)->textContent));
        $struckThrough = false;

        if (($nodes[0] ?? null) instanceof Element && $nodes[0]->localName === 'del' && preg_match('/^\s*(\(\s*<\s*)?\d{1,2}\//u', $nodes[0]->textContent)) {
            $struckThrough = true;
            $nodes = [...iterator_to_array($nodes[0]->childNodes), ...array_slice($nodes, 1)];
        }

        $nodes = $this->takeDate($nodes, $entry, $month, $source);
        $title = $this->title($nodes, $source);

        $entry['medium'] = $title['medium'];
        $entry['title'] = $title['title'];
        $entry['url'] = $title['url'];
        $entry['abandoned'] = $title['abandoned'] || $struckThrough;

        $this->trailing($title['rest'], $entry);

        return $entry;
    }

    /**
     * Reads "DD/MM — " or "( < DD/MM) — " off the front of the line.
     *
     * @param  list<Node>  $nodes
     * @param  array<string, mixed>  $entry
     * @param  array{year: int, month: int}  $month
     * @return list<Node>
     */
    private function takeDate(array $nodes, array &$entry, array $month, string $source): array
    {
        $first = $nodes[0] ?? null;
        $pattern = '/^\s*(?:\(\s*<\s*(\d{1,2})\/(\d{1,2})\s*\)|(\d{1,2})\/(\d{1,2}))\s*(?:[—–-]\s*)?/u';

        if ($first instanceof Text && preg_match($pattern, $first->data, $match)) {
            $approximate = $match[1] !== '';
            $day = (int) ($approximate ? $match[1] : $match[3]);
            $monthNumber = (int) ($approximate ? $match[2] : $match[4]);
            $entry['date_is_approximate'] = $approximate;
            $entry['date'] = $this->resolveDate($day, $monthNumber, $month)->toDateString();
            $first->data = substr($first->data, strlen($match[0]));
        } else {
            $entry['date'] = CarbonImmutable::create($month['year'], $month['month'], 1)->endOfMonth()->toDateString();
            $this->warnings[] = "No date, filed at end of month: {$source}";
        }

        return $nodes;
    }

    /**
     * @param  array{year: int, month: int}  $month
     */
    private function resolveDate(int $day, int $monthNumber, array $month): CarbonImmutable
    {
        $year = $month['year'];

        if ($month['month'] <= 2 && $monthNumber >= 11) {
            $year--;
        } elseif ($month['month'] >= 11 && $monthNumber <= 2) {
            $year++;
        }

        return CarbonImmutable::create($year, $monthNumber, $day);
    }

    /**
     * @param  list<Node>  $nodes
     * @return array{medium: Medium, title: ?string, url: ?string, abandoned: bool, rest: list<Node>}
     */
    private function title(array $nodes, string $source): array
    {
        while ($nodes && $nodes[0] instanceof Text && trim($nodes[0]->data) === '') {
            array_shift($nodes);
        }

        $first = array_shift($nodes);

        if ($first instanceof Element && in_array($first->localName, ['del', 's'], true)) {
            $inner = $this->title(iterator_to_array($first->childNodes), $source);
            $inner['abandoned'] = true;
            $inner['rest'] = [...$inner['rest'], ...$nodes];

            return $inner;
        }

        if ($first instanceof Element && $first->localName === 'strong') {
            $em = $this->onlyChild($first, 'em');

            if ($em) {
                return $this->fromElement($em, Medium::Book, $nodes, $source);
            }

            $starred = str_ends_with(trim($first->textContent), '*');

            if (! $starred && $nodes && $nodes[0] instanceof Text && str_starts_with($nodes[0]->data, '*')) {
                $starred = true;
                $nodes[0]->data = substr($nodes[0]->data, 1);
            }

            $medium = Medium::Movie;

            if ($starred) {
                $href = $first->querySelector('a')?->getAttribute('href') ?? '';
                $medium = preg_match('#youtube\.com|youtu\.be|vimeo\.com#', $href) ? Medium::OnlineVideo : Medium::Tv;
            }

            return $this->fromElement($first, $medium, $nodes, $source);
        }

        if ($first instanceof Element && $first->localName === 'em') {
            if ($strong = $this->onlyChild($first, 'strong')) {
                return $this->fromElement($strong, Medium::Book, $nodes, $source);
            }

            $text = trim($first->textContent);
            $capitals = preg_match('/\p{L}/u', $text) && $text === mb_strtoupper($text);

            return $this->fromElement($first, $capitals ? Medium::Art : Medium::Article, $nodes, $source);
        }

        if ($first instanceof Text && preg_match('/^\s*[“"”]/u', $first->data)) {
            return $this->audio($first, $nodes, $source);
        }

        if ($first instanceof Element && $first->localName === 'a') {
            return $this->fromElement($first, Medium::Other, $nodes, $source);
        }

        $this->warnings[] = "Plain line kept as text: {$source}";

        return ['medium' => Medium::Other, 'title' => null, 'url' => null, 'abandoned' => false, 'rest' => $first ? [$first, ...$nodes] : []];
    }

    /**
     * Audio is written “Title”, usually with the link inside the quotation marks.
     *
     * @param  list<Node>  $nodes
     * @return array{medium: Medium, title: ?string, url: ?string, abandoned: bool, rest: list<Node>}
     */
    private function audio(Text $first, array $nodes, string $source): array
    {
        $original = $first->data;
        $opening = preg_replace('/^\s*[“"”]/u', '', $first->data);

        if (trim($opening) === '' && ($nodes[0] ?? null) instanceof Element && $nodes[0]->localName === 'a') {
            $link = array_shift($nodes);

            if (($nodes[0] ?? null) instanceof Text) {
                $nodes[0]->data = preg_replace('/^[”"“]/u', '', $nodes[0]->data);
            }

            return [
                'medium' => Medium::Audio,
                'title' => trim($link->textContent),
                'url' => $link->getAttribute('href'),
                'abandoned' => false,
                'rest' => $nodes,
            ];
        }

        if (preg_match('/^([^<>]*?)[”"“](.*)$/us', $opening, $match)) {
            $first->data = $match[2];

            return ['medium' => Medium::Audio, 'title' => trim($match[1]), 'url' => null, 'abandoned' => false, 'rest' => [$first, ...$nodes]];
        }

        $this->warnings[] = "Audio line kept as text: {$source}";
        $first->data = $original;

        return ['medium' => Medium::Audio, 'title' => null, 'url' => null, 'abandoned' => false, 'rest' => [$first, ...$nodes]];
    }

    /**
     * @param  list<Node>  $rest
     * @return array{medium: Medium, title: ?string, url: ?string, abandoned: bool, rest: list<Node>}
     */
    private function fromElement(Element $element, Medium $medium, array $rest, string $source): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $element->textContent));
        $links = $element->localName === 'a' ? [$element] : iterator_to_array($element->querySelectorAll('a'));
        $title = $medium->hasAsterisk() ? rtrim(preg_replace('/\*\s*$/u', '', $text)) : $text;

        if (count($links) > 1 || ($links && trim($links[0]->textContent) !== $title)) {
            $this->warnings[] = "Link covers part of the title, now links all of it: {$source}";
        }

        return [
            'medium' => $medium,
            'title' => $title,
            'url' => $links ? $links[0]->getAttribute('href') : null,
            'abandoned' => false,
            'rest' => $rest,
        ];
    }

    private function onlyChild(Element $element, string $tag): ?Element
    {
        $children = $this->elements($element);
        $text = trim(preg_replace('/\*/', '', implode('', array_map(
            fn (Node $node) => $node instanceof Text ? $node->data : '',
            iterator_to_array($element->childNodes),
        ))));

        return count($children) === 1 && $children[0]->localName === $tag && $text === ''
            ? $children[0]
            : null;
    }

    /**
     * @return list<Element>
     */
    private function elements(Node $node): array
    {
        return array_values(array_filter(iterator_to_array($node->childNodes), fn (Node $child) => $child instanceof Element));
    }

    /**
     * Splits what follows the title into "by Author", a note, a start date "( < DD/MM)" and an emoji.
     *
     * @param  list<Node>  $nodes
     * @param  array<string, mixed>  $entry
     */
    private function trailing(array $nodes, array &$entry): void
    {
        $html = implode('', array_map(
            fn (Node $node) => $node instanceof Element ? $this->outerHtml($node) : htmlspecialchars($node->textContent, ENT_NOQUOTES),
            $nodes,
        ));
        $text = trim(preg_replace('/[ \t]+/u', ' ', str_replace('&lt;', '<', $this->markdown($this->rewrite($html)))));

        for ($pass = 0; $pass < 2; $pass++) {
            if (! $entry['emoji'] && preg_match('/\s*((?:\p{Extended_Pictographic}[\x{FE0F}\x{200D}]*)+)$/u', $text, $match)) {
                $entry['emoji'] = $match[1];
                $text = trim(substr($text, 0, -strlen($match[0])));
            }

            if (! $entry['started_on'] && preg_match('/\(\s*(?:<|&lt;)\s*(\d{1,2})\/(\d{1,2})\s*\)$/u', $text, $match)
                && (int) $match[2] >= 1 && (int) $match[2] <= 12) {
                $entry['started_on'] = $this->startDate((int) $match[1], (int) $match[2], $entry['date']);
                $text = trim(substr($text, 0, -strlen($match[0])));
            }
        }

        if (preg_match('/^by\s+([^`\[\]()*_]+)$/iu', $text, $match)) {
            $entry['author'] = trim($match[1]);
            $text = '';
        }

        $entry['note'] = $text !== '' ? $text : null;
    }

    private function startDate(int $day, int $month, string $finished): string
    {
        $finishedOn = CarbonImmutable::parse($finished);
        $started = CarbonImmutable::create($finishedOn->year, $month, $day);

        return ($started->greaterThan($finishedOn) ? $started->subYear() : $started)->toDateString();
    }

    private function markdown(string $html): string
    {
        return trim($this->converter->convert($html));
    }

    /**
     * Gives each interlude the date of the line above it (or below, at the top of a month),
     * so it keeps its place when the year is sorted newest first.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function dateInterludes(array $items): array
    {
        foreach ($items as $index => $item) {
            if ($item['kind'] !== 'interlude') {
                continue;
            }

            $date = null;

            for ($i = $index - 1; $i >= 0 && ! $date; $i--) {
                if ($items[$i]['kind'] === 'entry' && $items[$i]['month'] === $item['month']) {
                    $date = $items[$i]['date'];
                }
            }

            for ($i = $index + 1; $i < count($items) && ! $date; $i++) {
                if ($items[$i]['kind'] === 'entry' && $items[$i]['month'] === $item['month']) {
                    $date = $items[$i]['date'];
                }
            }

            $items[$index]['date'] = $date ?? CarbonImmutable::create($item['month']['year'], $item['month']['month'], 1)->toDateString();
        }

        return $items;
    }
}
