<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Services\AstrologerOtherImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Astrologer app, Edit Profile: "Other images" gallery of the logged-in astrologer.
 * Routes use api.auth; the astrologer is always the one owning the JWT (any astrologerId in the body is ignored
 * unless it matches).
 */
class AstrologerOtherImagesController extends Controller
{
    private function ownAstrologer(Request $req)
    {
        $user = $req->attributes->get('authenticated_user');
        if (!$user) {
            return [null, response()->json(['message' => 'Unauthenticated', 'status' => 401], 401)];
        }
        $astro = DB::table('astrologers')->where('userId', $user->id)->where('isDelete', 0)->first(['id', 'other_images']);
        if (!$astro) {
            return [null, response()->json(['message' => 'Astrologer profile not found for this account', 'status' => 403], 403)];
        }
        $asked = $req->input('astrologerId', $req->input('astrologer_id'));
        if ($asked !== null && $asked !== '' && (int) $asked !== (int) $astro->id) {
            return [null, response()->json(['message' => 'You can only change your own images', 'status' => 403], 403)];
        }
        return [$astro, null];
    }

    private function ok($astrologerId, $raw, string $message)
    {
        $list = AstrologerOtherImages::forResponse($raw);
        return response()->json([
            'status' => 200,
            'message' => $message,
            'astrologerId' => (int) $astrologerId,
            'other_images' => $list,
            'count' => count($list),
            'max' => AstrologerOtherImages::MAX_IMAGES,
        ], 200);
    }

    public function get(Request $req)
    {
        [$astro, $err] = $this->ownAstrologer($req);
        if ($err) return $err;
        return $this->ok($astro->id, $astro->other_images, 'Other images fetched successfully');
    }

    public function add(Request $req)
    {
        try {
            [$astro, $err] = $this->ownAstrologer($req);
            if ($err) return $err;

            $existing = AstrologerOtherImages::stored($astro->other_images);
            [$items, $error] = AstrologerOtherImages::collect($req, (int) $astro->id, count($existing));
            if ($error) {
                return response()->json(['status' => 400, 'message' => $error], 400);
            }

            $raw = DB::transaction(function () use ($astro, $items) {
                // re-read under lock so two uploads at once don't overwrite each other
                $current = DB::table('astrologers')->where('id', $astro->id)->lockForUpdate()->value('other_images');
                $merged = array_merge(AstrologerOtherImages::stored($current), $items);
                $json = json_encode(array_values($merged));
                DB::table('astrologers')->where('id', $astro->id)->update(['other_images' => $json, 'updated_at' => now()]);
                return $json;
            });
            return $this->ok($astro->id, $raw, count($items) . ' image(s) added successfully');
        } catch (\Throwable $e) {
            Log::error('Astrologer other images upload failed', ['error' => class_basename($e)]);
            return response()->json(['status' => 500, 'message' => 'Image upload failed. Please try again.'], 500);
        }
    }

    /** Body: { "path": "<path from the list>" } or { "paths": ["...", "..."] } */
    public function delete(Request $req)
    {
        try {
            [$astro, $err] = $this->ownAstrologer($req);
            if ($err) return $err;

            $paths = $req->input('paths', $req->input('path'));
            $paths = array_values(array_filter(array_map('strval', is_array($paths) ? $paths : [$paths])));
            if (!$paths) {
                return response()->json(['status' => 400, 'message' => 'path is required'], 400);
            }

            $removed = 0;
            $raw = DB::transaction(function () use ($astro, $paths, &$removed) {
                $current = AstrologerOtherImages::stored(DB::table('astrologers')->where('id', $astro->id)->lockForUpdate()->value('other_images'));
                $keep = array_values(array_filter($current, function ($i) use ($paths) {
                    $full = asset($i['path']);
                    return !in_array($i['path'], $paths, true) && !in_array($i['url'], $paths, true) && !in_array($full, $paths, true);
                }));
                $removed = count($current) - count($keep);
                $json = $keep ? json_encode($keep) : null;
                DB::table('astrologers')->where('id', $astro->id)->update(['other_images' => $json, 'updated_at' => now()]);
                return $json;
            });
            if (!$removed) {
                return response()->json(['status' => 404, 'message' => 'Image not found in your gallery'], 404);
            }
            return $this->ok($astro->id, $raw, $removed . ' image(s) removed successfully');
        } catch (\Throwable $e) {
            Log::error('Astrologer other images delete failed', ['error' => class_basename($e)]);
            return response()->json(['status' => 500, 'message' => 'Could not remove the image. Please try again.'], 500);
        }
    }
}
