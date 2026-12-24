<?php

namespace App\Http\Controllers;

use App\Helpers\FileManagementHelper;
use App\Helpers\MediaStorage;
use Illuminate\Http\Request;

/** Serves /storage/... and /public/storage/... when the web server has no local copy of the file. */
class MediaController extends Controller
{
    /** Signed, expiring link to an identity document (created by StorageHelper::resolveMediaUrl). */
    public function document(string $key)
    {
        $key = MediaStorage::key('storage/' . $key);
        abort_if($key === null || !MediaStorage::isDocument($key), 404);

        return self::privateFile($key) ?? response('Not found', 404);
    }

    /** Response for a private file, from local disk or R2; null when it does not exist. */
    public static function privateFile(string $key)
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        $local = MediaStorage::localPath('storage/' . $key);
        if (is_file($local)) {
            return response()->file($local, $headers);
        }
        if (!MediaStorage::enabled() || !MediaStorage::disk()->exists($key)) {
            return null;
        }

        return MediaStorage::disk()->response($key, null, $headers);
    }

    public function show(Request $request)
    {
        $key = MediaStorage::key(rawurldecode($request->path()));
        $extension = strtolower(pathinfo((string) $key, PATHINFO_EXTENSION));

        // Identity documents are only available through the admin document viewer.
        if ($key === null
            || MediaStorage::isDocument($key)
            || !in_array($extension, [...FileManagementHelper::ALLOWED_EXTENSIONS, 'svg', 'avi', 'heic'], true)) {
            return response('Not found', 404);
        }

        $cache = MediaStorage::isPersonal($key) ? 'private, no-store' : 'public, max-age=3600';

        $local = MediaStorage::localPath('storage/' . $key);
        if (str_starts_with($key, 'assets/')) {
            $local = MediaStorage::localPath($key);
        }
        if (is_file($local)) {
            return response()->file($local, ['Cache-Control' => $cache]);
        }
        if (!MediaStorage::enabled()) {
            return response('Not found', 404);
        }

        return redirect()->away(MediaStorage::url($key), 302, ['Cache-Control' => $cache]);
    }
}
