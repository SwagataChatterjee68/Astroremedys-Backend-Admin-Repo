<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Text written in the admin or astrologer panel editor, made safe to show on the website. */
class RichText
{
    private const TAGS = 'p|br|ul|ol|li|strong|b|em|i|u|h2|h3|h4|h5|h6|blockquote';

    /** Keeps the formatting; attributes, scripts and every other tag are dropped. */
    public static function html(?string $text): HtmlString
    {
        $text = preg_replace('/<(\/?)h1\b/i', '<$1h2', self::withoutScripts($text));
        if (!preg_match('/<(' . self::TAGS . ')\b/i', $text)) {
            return new HtmlString(nl2br(e(trim(strip_tags($text)), false)));
        }
        $text = strip_tags($text, explode('|', self::TAGS));
        $text = preg_replace('/<(\/?)(' . self::TAGS . ')\b[^>]*>/i', '<$1$2>', $text);

        // Everything is escaped first, then only the bare allowed tags are put back
        return new HtmlString(preg_replace('/&lt;(\/?(?:' . self::TAGS . '))&gt;/i', '<$1>', e($text, false)));
    }

    /** A short plain text for cards; headings are left out because the card has its own title. */
    public static function summary(?string $text, int $words = 28): string
    {
        $text = self::withoutScripts($text);
        $body = preg_replace('/<h[1-6]\b.*?<\/h[1-6]>/is', ' ', $text);
        $plain = fn ($html) => Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return Str::words($plain($body) ?: $plain($text), $words, '…');
    }

    private static function withoutScripts(?string $text): string
    {
        return preg_replace('/<(script|style)\b.*?<\/\1>/is', '', (string) $text) ?? '';
    }
}
