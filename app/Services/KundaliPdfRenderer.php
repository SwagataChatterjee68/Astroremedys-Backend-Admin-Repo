<?php

namespace App\Services;

use App\Support\KundaliHindi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\File;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class KundaliPdfRenderer
{
    /** PDF file contents for the data collected by KundaliController. */
    public static function render(array $data): string
    {
        return ($data['language'] ?? 'en') === 'hi'
            ? self::hindi($data)
            : Pdf::loadHTML(self::view($data))->output();
    }

    /** Fails instead of producing a blank or cut-off PDF the customer would pay for. */
    private static function view(array $data): string
    {
        $html = view('pages.kundali-report-pdf', ['data' => $data])->render();
        if (!str_contains($html, '</html>')) {
            throw new \LogicException('Kundali PDF template rendered incompletely.');
        }

        return $html;
    }

    /** DomPDF cannot join Devanagari letters; mPDF can, with a font that has the joining rules. */
    private static function hindi(array $data): string
    {
        $data = KundaliHindi::prepare($data);
        foreach ($data['charts'] ?? [] as $div => $chart) {
            if (!empty($chart['base64'])) {
                $svg = preg_replace(
                    ['/font-family\s*=\s*"[^"]*"/i', "/font-family\s*=\s*'[^']*'/i", '/font-family\s*:\s*[^;"\'}]+/i'],
                    ['font-family="mukta"', "font-family='mukta'", 'font-family:mukta'],
                    (string) base64_decode($chart['base64'])
                );
                $data['charts'][$div]['base64'] = base64_encode($svg);
            }
        }
        $html = KundaliHindi::html(self::view($data));

        // mPDF refuses HTML longer than this limit, and the charts are embedded in it.
        if ((int) ini_get('pcre.backtrack_limit') < strlen($html) * 2) {
            ini_set('pcre.backtrack_limit', (string) (strlen($html) * 2));
        }

        $tempDir = sys_get_temp_dir() . '/astroremedy-mpdf';
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 6,
            'margin_right' => 6,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'tempDir' => $tempDir,
            'fontDir' => array_merge((new ConfigVariables())->getDefaults()['fontDir'], [resource_path('fonts/mukta')]),
            'fontdata' => (new FontVariables())->getDefaults()['fontdata'] + [
                'mukta' => ['R' => 'Mukta-Regular.ttf', 'B' => 'Mukta-Bold.ttf', 'useOTL' => 0xFF],
            ],
            'default_font' => 'mukta',
        ]);
        $mpdf->SetTitle('कुंडली रिपोर्ट');
        $mpdf->WriteHTML($html);

        return $mpdf->OutputBinaryData();
    }
}
