<?php

namespace App\Services;

use App\Helpers\StorageHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Other images" gallery of an astrologer (astrologers.other_images), shared by the Astrologer app signup
 * (astrologer/add) and the Edit Profile endpoints (AstrologerOtherImagesController).
 *
 * Stored exactly like the admin panel stores it: a JSON list of {url, path, type} with relative paths
 * from StorageHelper::uploadToActiveStorage (folder "documents"). The app may only upload images.
 *
 * Accepted request inputs (either or both):
 *  - other_images[]        multipart image files
 *  - other_images_base64[] base64 strings (a "data:image/...;base64," prefix is allowed); a single string is accepted too
 */
class AstrologerOtherImages
{
    public const MAX_IMAGES = 10;
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** Stored list as array of {url, path, type} (raw, relative paths). */
    public static function stored($raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $item) {
            if (is_string($item) && $item !== '') {
                $ext = strtolower(pathinfo(parse_url($item, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
                $out[] = ['url' => $item, 'path' => $item, 'type' => in_array($ext, ['mp4', 'mov', 'avi', 'webm', 'mkv', '3gp', 'ogg']) ? 'video' : 'image'];
            } elseif (is_array($item) && !empty($item['path'] ?? $item['url'] ?? null)) {
                $path = $item['path'] ?? $item['url'];
                $out[] = ['url' => $item['url'] ?? $path, 'path' => $path, 'type' => $item['type'] ?? 'image'];
            }
        }
        return array_values($out);
    }

    /** Same list with full URLs, for API responses. */
    public static function forResponse($raw): array
    {
        return array_map(function ($i) {
            $full = Str::startsWith($i['path'], ['http://', 'https://']) ? $i['path'] : asset($i['path']);
            return ['url' => $full, 'path' => $i['path'], 'type' => $i['type']];
        }, self::stored($raw));
    }

    /** True when the request carries any other_images input. */
    public static function hasInput(Request $req): bool
    {
        return $req->hasFile('other_images') || $req->filled('other_images_base64');
    }

    /**
     * Validate every uploaded image first (nothing is stored when one is invalid), then store them.
     * @return array{0: array, 1: ?string} [new items, error message or null]
     */
    public static function collect(Request $req, int $astrologerId, int $alreadyStored = 0): array
    {
        $blobs = [];

        $files = $req->file('other_images');
        if ($files && !is_array($files)) {
            $files = [$files];
        }
        foreach ((array) $files as $file) {
            if (!$file || !$file->isValid()) {
                return [[], 'One of the images could not be uploaded. Please try again.'];
            }
            if ($file->getSize() > self::MAX_BYTES) {
                return [[], 'Each image must be 5 MB or smaller.'];
            }
            $blobs[] = file_get_contents($file->getRealPath());
        }

        $b64 = $req->input('other_images_base64');
        if (is_string($b64) && $b64 !== '') {
            $b64 = [$b64];
        }
        foreach ((array) $b64 as $str) {
            if (!is_string($str) || $str === '') {
                continue;
            }
            $str = preg_replace('#^data:[^;]+;base64,#', '', trim($str));
            $bin = base64_decode($str, true);
            if ($bin === false || $bin === '') {
                return [[], 'One of the images is not valid base64.'];
            }
            if (strlen($bin) > self::MAX_BYTES) {
                return [[], 'Each image must be 5 MB or smaller.'];
            }
            $blobs[] = $bin;
        }

        if (!$blobs) {
            return [[], 'Please select at least one image.'];
        }
        if ($alreadyStored + count($blobs) > self::MAX_IMAGES) {
            return [[], 'You can have at most ' . self::MAX_IMAGES . ' images (currently ' . $alreadyStored . ').'];
        }

        $typed = [];
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($blobs as $bin) {
            $mime = $finfo->buffer($bin) ?: '';
            if (!isset(self::MIME_EXT[$mime])) {
                return [[], 'Only JPG, PNG, WEBP or GIF images are allowed.'];
            }
            $typed[] = [$bin, self::MIME_EXT[$mime]];
        }

        $items = [];
        $time = time();
        foreach ($typed as $i => [$bin, $ext]) {
            $name = 'other_' . $astrologerId . '_' . $time . '_' . ($alreadyStored + $i) . '_' . Str::random(4) . '.' . $ext;
            $path = StorageHelper::uploadToActiveStorage($bin, $name, 'documents');
            $items[] = ['url' => $path, 'path' => $path, 'type' => 'image'];
        }
        return [$items, null];
    }
}
