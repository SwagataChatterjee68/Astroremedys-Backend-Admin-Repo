<?php

namespace App\Services;

use App\Models\ReportPlan;
use App\Models\ReportProduct;
use App\Support\RichText;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Every PDF report sold on the website, in one shape.
 * plan-N: made for the customer from birth details (report_plans).
 * pdf-N: a ready-made PDF that opens right after payment (report_products).
 */
class ReportCatalog
{
    /** Filter buttons of the list page, in this order; the key also picks the colour of a drawn cover. */
    public const CATEGORIES = [
        'kundli' => 'Kundli & Birth Chart',
        'yearly' => 'Yearly & Monthly',
        'love' => 'Love, Marriage & Child',
        'career' => 'Career, Money & Education',
        'muhurat' => 'Muhurat',
        'numerology' => 'Numerology',
        'spiritual' => 'Health & Spiritual',
        'remedies' => 'Remedies',
    ];

    /** Topic of a Kundli report. Words match from their start; the first match decides, so the narrower ones come first. */
    private const WORDS = [
        'numerology' => 'numerolog|name correction|name suggestion|mobile number',
        'muhurat' => 'muhurat|muhurta',
        'love' => 'match|love|marriage|partner|couple|compatib|milan|child',
        'yearly' => 'annual|yearly|monthly',
        'career' => 'career|business|wealth|financ|money|job|debt|loan|education|travel|settlement',
        'spiritual' => 'remed|spirit|gemstone|rudraksha|sarp|vastu|health|mantra|attraction',
    ];

    /** @return Collection<int, array> */
    public function all(): Collection
    {
        return ReportPlan::where('isActive', 1)->where('isDelete', 0)->orderBy('id')->get()->toBase()->map(fn ($p) => $this->plan($p))
            ->concat(ReportProduct::where('is_active', 1)->orderBy('id')->get()->toBase()->map(fn ($p) => $this->product($p)));
    }

    public function find(string $key): ?array
    {
        if (!preg_match('/^(plan|pdf)-(\d{1,9})$/', $key, $m)) {
            return null;
        }
        if ($m[1] === 'plan') {
            $plan = ReportPlan::where('isActive', 1)->where('isDelete', 0)->find((int) $m[2]);

            return $plan ? $this->plan($plan) : null;
        }
        $product = ReportProduct::where('is_active', 1)->find((int) $m[2]);

        return $product ? $this->product($product) : null;
    }

    private function plan(ReportPlan $plan): array
    {
        $name = $this->englishName($plan->title, $plan->description);
        // The type chosen in the admin panel decides where a report is listed, never its name
        $matchmaking = $plan->report_type === 'matchmaking';

        return $this->common($plan) + [
            'key' => 'plan-' . $plan->id,
            'personal' => true,
            'category' => $matchmaking ? 'love' : $this->category($name),
            'type' => $matchmaking ? 'matchmaking' : 'kundli',
            'badge' => $plan->plan ?: 'PDF Report',
            // Some Kundli reports are about two people and cannot be made without the partner's birth details
            'needsPartner' => $matchmaking || (bool) preg_match('/\b(match|compatib|milan)/i', $name),
            'files' => [],
        ];
    }

    private function product(ReportProduct $product): array
    {
        return $this->common($product) + [
            'key' => 'pdf-' . $product->id,
            'personal' => false,
            'category' => 'remedies',
            'type' => 'remedies',
            'badge' => 'PDF Report',
            'needsPartner' => false,
            'files' => $product->pdf_file_path,
        ];
    }

    private function common($row): array
    {
        $price = (float) $row->price;
        $mrp = (float) ($row->mrp ?? 0);

        return [
            'id' => (int) $row->id,
            'title' => trim((string) $row->title),
            'price' => $price,
            'mrp' => $mrp > $price ? $mrp : null,
            'image' => $row->image ? (preg_match('#^https?://#i', $row->image) ? $row->image : asset($row->image)) : null,
            'language' => $this->language((string) $row->title),
            'description' => (string) $row->description,
            'summary' => RichText::summary($row->description, 16),
        ];
    }

    private function category(string $name): string
    {
        foreach (self::WORDS as $category => $words) {
            if (preg_match('/\b(' . $words . ')/i', $name)) {
                return $category;
            }
        }

        return 'kundli';
    }

    /** Bengali and Hindi descriptions start with the English name in brackets. */
    private function englishName(?string $title, ?string $description): string
    {
        $title = (string) $title;
        if ($this->language($title) !== 'English'
            && preg_match('/\(([A-Za-z][^()]{3,80})\)/', html_entity_decode(strip_tags((string) $description)), $m)) {
            return $m[1];
        }

        return $title;
    }

    private function language(string $title): string
    {
        return match (true) {
            (bool) preg_match('/\p{Bengali}/u', $title) => 'বাংলা (Bengali)',
            (bool) preg_match('/\p{Devanagari}/u', $title) => 'हिन्दी (Hindi)',
            default => 'English',
        };
    }

    /**
     * The picture from the admin panel; without one, a drawn cover with the title.
     * Not a view of its own: every view runs the site-wide composers, about 7 queries for each card.
     */
    public static function cover(array $report, string $loading = 'lazy'): HtmlString
    {
        $img = $report['image'] ? '<img src="' . e($report['image']) . '" alt="' . e($report['title']) . '" loading="' . $loading . '" decoding="async" onerror="this.remove()">' : '';

        return new HtmlString('<span class="rp-cover rp-c-' . $report['category'] . '"><svg viewBox="0 0 100 100" fill="none" stroke="#ffd98a" stroke-width="2.4" aria-hidden="true">'
            . '<circle cx="50" cy="50" r="46"/><circle cx="50" cy="50" r="21"/><path d="M50 4v46h46M50 50l32-32M50 50l32 32"/></svg><b>' . e($report['title']) . '</b>' . $img . '</span>');
    }

    /**
     * The first bullet list of the description, for "What's inside", and the description without it.
     *
     * @return array{0: string[], 1: string}
     */
    public static function inside(string $description): array
    {
        if (!preg_match('/(?:<h[1-6][^>]*>(?:(?!<\/h[1-6]>).)*<\/h[1-6]>\s*)?<ul[^>]*>(.*?)<\/ul>/is', $description, $list, PREG_OFFSET_CAPTURE)
            || !preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $list[1][0], $items)) {
            return [[], $description];
        }
        $points = array_values(array_filter(array_map(fn ($li) => RichText::summary($li, 30), $items[1])));

        return [$points, substr_replace($description, '', $list[0][1], strlen($list[0][0]))];
    }
}
