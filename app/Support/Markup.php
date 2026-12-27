<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Renders the Markdown that entries, year pages and posts are written in.
 * GitHub-flavoured, so ~~strike~~ works. Only the site owner writes it, so inline HTML (embeds, <del>, <sup>) passes through.
 */
class Markup
{
    /** GitHub-flavoured Markdown escapes <iframe> by default, which would break the YouTube and Spotify embeds. */
    private const OPTIONS = [
        'html_input' => 'allow',
        'allow_unsafe_links' => false,
        'disallowed_raw_html' => ['disallowed_tags' => []],
    ];

    public static function block(?string $markdown): string
    {
        if (blank($markdown)) {
            return '';
        }

        return Str::markdown($markdown, self::OPTIONS);
    }

    public static function inline(?string $markdown): string
    {
        if (blank($markdown)) {
            return '';
        }

        return Str::inlineMarkdown($markdown, self::OPTIONS);
    }
}
