<?php

namespace App\Enums;

/**
 * What an entry is. The medium decides how its title is set on the page,
 * following the legend at the top of every year.
 */
enum Medium: string
{
    case Movie = 'movie';
    case Tv = 'tv';
    case Short = 'short';
    case OnlineVideo = 'online_video';
    case Art = 'art';
    case LiveEvent = 'live_event';
    case Theatre = 'theatre';
    case Book = 'book';
    case ShortStory = 'short_story';
    case Audio = 'audio';
    case Article = 'article';
    case Other = 'other';

    /** An image, video or note that sits between entries rather than being one. */
    case Interlude = 'interlude';

    public function label(): string
    {
        return match ($this) {
            self::Movie => 'Movie',
            self::Tv => 'TV',
            self::Short => 'Short',
            self::OnlineVideo => 'Online video',
            self::Art => 'Art',
            self::LiveEvent => 'Live event',
            self::Theatre => 'Theatre',
            self::Book => 'Book',
            self::ShortStory => 'Short story',
            self::Audio => 'Audio',
            self::Article => 'Article',
            self::Other => 'Other (plain)',
            self::Interlude => 'Image or embed',
        };
    }

    /** Titles in these mediums are written in capitals. */
    public function usesCapitals(): bool
    {
        return in_array($this, [
            self::Movie, self::Tv, self::Short, self::OnlineVideo,
            self::Art, self::LiveEvent, self::Theatre,
        ], true);
    }

    public function isBold(): bool
    {
        return in_array($this, [
            self::Movie, self::Tv, self::Short, self::OnlineVideo,
            self::Book, self::ShortStory,
        ], true);
    }

    public function isItalic(): bool
    {
        return in_array($this, [
            self::Art, self::LiveEvent, self::Theatre,
            self::Book, self::ShortStory, self::Article,
        ], true);
    }

    public function hasAsterisk(): bool
    {
        return in_array($this, [self::Tv, self::Short, self::OnlineVideo], true);
    }

    public function isQuoted(): bool
    {
        return $this === self::Audio;
    }

    /**
     * The filters on the search page, one per line of the legend. Lines set as plain text
     * ("Other") appear only when no filter is chosen.
     *
     * @return array<string, array{label: string, mediums: list<self>}>
     */
    public static function filters(): array
    {
        return [
            'movies' => ['label' => 'Movies', 'mediums' => [self::Movie]],
            'tv' => ['label' => 'TV, shorts & video', 'mediums' => [self::Tv, self::Short, self::OnlineVideo]],
            'art' => ['label' => 'Art, events & theatre', 'mediums' => [self::Art, self::LiveEvent, self::Theatre]],
            'books' => ['label' => 'Books', 'mediums' => [self::Book, self::ShortStory]],
            'audio' => ['label' => 'Audio', 'mediums' => [self::Audio]],
            'articles' => ['label' => 'Articles', 'mediums' => [self::Article]],
        ];
    }

    /**
     * The mediums offered on the add form, in the order they appear.
     *
     * @return list<self>
     */
    public static function choices(): array
    {
        return array_values(array_filter(self::cases(), fn (self $medium) => $medium !== self::Interlude));
    }
}
