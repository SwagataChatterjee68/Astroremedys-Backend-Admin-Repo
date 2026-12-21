<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Rejects any request carrying an uploaded file with an executable / scriptable
 * extension (php, phtml, phar, html, js, ...). Acts as a safety net for the many
 * controllers that store uploads under public/.
 */
class BlockDangerousUploads
{
    private const BLOCKED = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar', 'phps',
        'html', 'htm', 'xhtml', 'js', 'mjs', 'jsp', 'asp', 'aspx', 'cgi', 'pl', 'py',
        'sh', 'bash', 'exe', 'bat', 'cmd', 'htaccess', 'ini',
    ];

    public function handle(Request $request, Closure $next)
    {
        foreach ($this->flatten($request->allFiles()) as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            // Check every dot-separated segment so "shell.php.jpg" is also rejected
            $segments = explode('.', strtolower($file->getClientOriginalName()));
            array_shift($segments);
            if (array_intersect($segments, self::BLOCKED)) {
                return response()->json(['status' => 422, 'message' => 'File type not allowed'], 422);
            }
        }

        return $next($request);
    }

    private function flatten(array $files): array
    {
        $out = [];
        array_walk_recursive($files, function ($f) use (&$out) {
            $out[] = $f;
        });
        return $out;
    }
}
