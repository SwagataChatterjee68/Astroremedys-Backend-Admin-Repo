<?php

namespace App\Helpers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Uploaded files, stored in Cloudflare R2 when it is configured and on local disk otherwise.
 *
 * Paths saved in the database do not change ("public/storage/blog/a.png", "storage/uploads/b.png").
 * The R2 object key is that path without "public/" and "storage/" ("blog/a.png", "uploads/b.png").
 * A local copy is kept as a cache; when it is gone, MediaController serves the URL from R2.
 */
class MediaStorage
{
    /** Folders outside public/storage that also receive uploads. */
    private const EXTRA_FOLDERS = ['assets/images/aiastrologer-profile/'];

    /** Any folder with this name holds identity documents: no public access. */
    private const DOCUMENT_PATTERN = '#(^|/)documents/#i';

    /** Public gallery photos saved in the same folder: other_{astrologer}_{time}_{index}[_{random}].{ext} */
    private const GALLERY_PATTERN = '#(^|/)documents/other_\d+_\d+_\d+(_[a-z0-9]{4})?\.[a-z0-9]+$#i';

    public static function enabled(): bool
    {
        $disk = config('filesystems.disks.r2', []);

        return (bool) config('filesystems.r2_enabled')
            && !empty($disk['key']) && !empty($disk['secret']) && !empty($disk['bucket']) && !empty($disk['endpoint']);
    }

    public static function disk()
    {
        return Storage::disk('r2');
    }

    /** Object key for a stored path, absolute local path or URL of this site; null when it is not an upload. */
    public static function key(?string $path): ?string
    {
        $path = str_replace('\\', '/', trim((string) $path));
        if ($path === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            $hosts = array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), app()->runningInConsole() ? null : request()->getHost()]);
            if (!in_array(parse_url($path, PHP_URL_HOST), $hosts, true)) {
                return null;
            }
            $path = rawurldecode((string) parse_url($path, PHP_URL_PATH));
        }

        $publicRoot = str_replace('\\', '/', public_path()) . '/';
        if (str_starts_with($path, $publicRoot)) {
            $path = substr($path, strlen($publicRoot));
        }

        $path = preg_replace('#/+#', '/', ltrim($path, '/'));
        $path = preg_replace('#^public/#', '', $path);

        if (preg_match('#(^|/)\.#', $path) || str_contains($path, "\0") || str_ends_with($path, '/')) {
            return null; // "..", dotfiles, folders
        }
        if (str_starts_with($path, 'storage/')) {
            return substr($path, strlen('storage/')) ?: null;
        }
        foreach (self::EXTRA_FOLDERS as $folder) {
            if (str_starts_with($path, $folder)) {
                return $path;
            }
        }

        return null;
    }

    public static function isDocument(string $key): bool
    {
        return preg_match(self::DOCUMENT_PATTERN, $key) && !preg_match(self::GALLERY_PATTERN, $key);
    }

    /** Customer files: never cached by browsers or proxies. */
    public static function isPersonal(string $key): bool
    {
        return self::isDocument($key)
            || strtolower(pathinfo($key, PATHINFO_EXTENSION)) === 'pdf'
            || (bool) preg_match('#^(reports/|uploads/puja_proofs/|uploads/ai_reading/[^/]+$)#i', $key);
    }

    /** Absolute local path; relative upload paths always resolve inside the public folder. */
    public static function localPath(string $path): string
    {
        $key = self::key($path);
        if ($key === null) {
            return $path;
        }
        foreach (self::EXTRA_FOLDERS as $folder) {
            if (str_starts_with($key, $folder)) {
                return public_path($key);
            }
        }

        return public_path('storage/' . $key);
    }

    /** Replacement for file_put_contents()/File::put() on uploads. */
    public static function put(string $path, $contents): int
    {
        $local = self::localPath($path);
        File::ensureDirectoryExists(dirname($local));
        $bytes = file_put_contents($local, $contents);
        if ($bytes === false) {
            throw new RuntimeException('Unable to save the uploaded file.');
        }
        self::persist($local);

        return $bytes;
    }

    /** Replacement for $file->move($directory, $name). */
    public static function move(UploadedFile $file, string $directory, string $name)
    {
        $target = self::localPath(rtrim(str_replace('\\', '/', $directory), '/') . '/' . $name);
        $moved = $file->move(dirname($target), basename($target));
        self::persist($target);

        return $moved;
    }

    /** Copy an existing local file to R2. Throws when the upload fails, so no record points to a lost file. */
    public static function persist(string $path): void
    {
        $key = self::key($path);
        if ($key === null || !self::enabled()) {
            return;
        }

        $local = self::localPath($path);
        $stream = fopen($local, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Unable to read the uploaded file.');
        }
        try {
            self::disk()->writeStream($key, $stream, ['ContentType' => File::mimeType($local) ?: 'application/octet-stream']);
        } catch (\Throwable $e) {
            Log::error('R2 upload failed', ['key' => $key, 'error' => $e->getMessage()]);
            throw new RuntimeException('Unable to store the uploaded file. Please try again.', 0, $e);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (self::isDocument($key)) {
            @unlink($local); // the web server would serve a local copy without any access check
        }
    }

    /** True when delete() has something to do: a local file, or possibly an object in R2 (not looked up). */
    public static function has(?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        return is_file(self::localPath($path)) || (self::enabled() && self::key($path) !== null);
    }

    /** Delete locally and from R2. Never throws. */
    public static function delete($paths): bool
    {
        foreach ((array) $paths as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            $key = self::key($path);
            if ($key === null) {
                continue; // not an upload: never touch other files
            }
            $local = self::localPath($path);
            if (is_file($local)) {
                @unlink($local);
            }
            if (self::enabled()) {
                try {
                    self::disk()->delete($key);
                } catch (\Throwable $e) {
                    Log::error('R2 delete failed', ['key' => $key, 'error' => $e->getMessage()]);
                }
            }
        }

        return true;
    }

    /** Local path of an upload, downloaded from R2 first when this server has no copy; null when it does not exist. */
    public static function ensureLocal(?string $path): ?string
    {
        $key = self::key($path);
        if ($key === null) {
            return $path && is_file($path) ? $path : null;
        }
        $local = self::localPath($path);
        if (is_file($local)) {
            return $local;
        }
        if (!self::enabled()) {
            return null;
        }

        try {
            $contents = self::disk()->get($key);
            if ($contents === null) {
                return null;
            }
            File::ensureDirectoryExists(dirname($local));
            file_put_contents($local, $contents, LOCK_EX);

            return $local;
        } catch (\Throwable $e) {
            Log::warning('R2 download failed', ['key' => $key, 'error' => class_basename($e)]);

            return null;
        }
    }

    /** Short-lived link, or the public domain (R2_PUBLIC_URL) for files that are not personal. */
    public static function url(string $key): string
    {
        $public = rtrim((string) config('filesystems.r2_public_url'), '/');
        if ($public !== '' && !self::isPersonal($key)) {
            return $public . '/' . implode('/', array_map('rawurlencode', explode('/', $key)));
        }

        return self::disk()->temporaryUrl($key, now()->addMinutes(self::isPersonal($key) ? 10 : 360));
    }
}
