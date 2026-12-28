<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Small helpers for the website shop pages. Everything shown comes from the product itself. */
class ShopProductService
{
    public const MAX_QUANTITY = 10;

    /** Medical claims in a description are never repeated in the highlighted places of the page */
    private const MEDICAL = '/cure|disease|diabet|epilep|pregnan|cancer|migraine|jaundice|hepatitis|disorder|medic|treat|heal|pain|illness|blood/i';

    /** The website lets a customer choose a quantity only when the order can also store it. */
    public static function quantityIsSaved(): bool
    {
        return (bool) Cache::remember('shop_quantity_column', 300, fn () => Schema::hasColumn('order_request', 'quantity'));
    }

    public static function quantity($asked): int
    {
        return self::quantityIsSaved() ? max(1, min(self::MAX_QUANTITY, (int) $asked)) : 1;
    }

    /** Old price typed in the admin panel (in rupees), or null when there is none or the viewer pays in another currency. */
    public static function oldPrice($product, float $amount, $walletType): ?float
    {
        $mrp = (float) ($product->mrp ?? 0);
        $rupees = strtolower((string) $walletType) !== 'coin' && abs((float) $product->getRawOriginal('amount') - $amount) < 0.01;

        return $rupees && $amount > 0 && $mrp > $amount ? $mrp : null;
    }

    /** First real paragraph of the description, as plain text. */
    public static function lead($html, int $limit = 230): string
    {
        foreach (self::blocks($html) as [$tag, $lines]) {
            $text = implode(' ', array_filter($lines, fn ($l) => mb_strlen($l) >= 40));
            $text = preg_replace('/^[•*\-–\s]+/u', '', $text);
            // A line such as "... is to be used when –" is only the start of a list
            if ($tag !== 'p' || $text === '' || preg_match('/[:–-]$/u', $text) || preg_match(self::MEDICAL, $text)) {
                continue;
            }
            if (mb_strlen($text) <= $limit) {
                return $text;
            }
            $cut = mb_substr($text, 0, $limit);
            $end = max((int) mb_strrpos($cut, '. '), (int) mb_strrpos($cut, '।'));

            return $end >= 60 ? mb_substr($cut, 0, $end + 1) : mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')) . '…';
        }

        return '';
    }

    /** Up to five short benefits written in the description. Empty when the admin wrote none. */
    public static function benefits($html): array
    {
        $found = [];
        foreach (self::section($html, '/benefit|traditional uses|key features/i') as [$isItem, $text]) {
            if (!$isItem) {
                continue;
            }
            // "Positive Energy: Believed to encourage ..." - the words before the colon are the benefit
            $text = preg_replace('/^([^:]{5,45}):\s.*$/u', '$1', $text);
            $text = preg_replace('/^(traditionally |popularly |commonly |symbolically |often )?(associated with|believed to (support|help with|promote|bring|attract)|used for|known for|regarded as)\s+/i', '', $text);
            $text = ucfirst(rtrim(trim($text), '.:,;'));
            if (strlen($text) < 5 || mb_strlen($text) > 90 || !preg_match('/^[\x20-\x7E’‘“”–—]+$/u', $text) || preg_match(self::MEDICAL, $text)) {
                continue;
            }
            $found[] = $text;
        }

        return array_slice(array_values(array_unique($found)), 0, 5);
    }

    /** @return string[] lines written under "Ideal For", "Who Can Wear ..." and similar */
    public static function whoIsItFor($html): array
    {
        return self::texts($html, '/^(ideal for|perfect for|recommended for|suitable for|who can|who should)\b/i');
    }

    /** @return string[] lines written under "How to Use" and similar */
    public static function howToUse($html): array
    {
        return self::texts($html, '/^(how to (use|wear)|worship|recommended placement)\b/i');
    }

    /** @return string[] lines written under a "Care" heading */
    public static function care($html): array
    {
        return self::texts($html, '/^((product |how to )?care\b|(cleaning|storage)\b)/i');
    }

    private static function texts($html, string $heading): array
    {
        return array_values(array_filter(
            array_column(self::section($html, $heading), 1),
            fn ($text) => !preg_match(self::MEDICAL, $text)
        ));
    }

    /**
     * The lines under the first heading that matches, up to the next heading. The admin writes headings
     * as real headings, as a short line that ends with ":", or as "Suitable For: Home, Office".
     *
     * @return array<int, array{0:bool,1:string}> whether the line is a list item, and its text
     */
    private static function section($html, string $heading): array
    {
        $found = [];
        $inside = false;
        foreach (self::blocks($html) as [$tag, $lines]) {
            foreach ($lines as $line) {
                $text = trim(preg_replace('/^[^\p{L}\p{N}“"]+/u', '', $line));
                $numbered = (bool) preg_match('/^\d+[.)]\s/u', $text);
                $isItem = $tag === 'li' || $numbered || preg_match('/^[•*\-–✓✔]/u', $line);
                if ($numbered) {
                    $text = preg_replace('/^\d+[.)]\s*/u', '', $text);
                }
                if ($text === '') {
                    continue;
                }
                $isHeading = !$numbered && ($tag[0] === 'h' || (!$isItem && mb_strlen($text) < 60 && str_ends_with($text, ':')));
                if ($isHeading) {
                    if ($found) {
                        return $found;
                    }
                    $inside = (bool) preg_match($heading, $text);
                    continue;
                }
                if ($inside && !$isItem && preg_match('/^(special note|note|main purpose)\b/i', $text)) {
                    return $found;
                }
                if ($inside) {
                    $found[] = [(bool) $isItem, $text];
                } elseif (preg_match('/^([^:]{3,40}):\s+(.+)$/u', $text, $m) && preg_match($heading, $m[1])) {
                    return [[false, $m[2]]];
                }
            }
        }

        return $found;
    }

    /** @return array<int, array{0:string,1:string[]}> tag and its lines of plain text */
    private static function blocks($html): array
    {
        $html = preg_replace('/<(script|style)\b.*?<\/\1>/is', '', (string) $html);
        if (!preg_match_all('/<(h[1-6]|p|li)\b[^>]*>(.*?)<\/\1>/is', $html, $m, PREG_SET_ORDER)) {
            $m = [[null, 'p', $html]];
        }

        return array_map(function ($b) {
            $text = html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $b[2])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $lines = array_map(fn ($l) => trim(preg_replace('/\s+/u', ' ', $l)), explode("\n", trim($text)));

            return [strtolower($b[1]), array_values(array_filter($lines, fn ($l) => $l !== ''))];
        }, $m);
    }
}
