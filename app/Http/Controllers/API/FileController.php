<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\FileManagementHelper;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Auth;
use Exception;

class FileController extends Controller
{
    /**
     * Authenticated Upload API
     * Handles images, videos, files from User, Astro, Admin
     */
    public function upload(Request $request)
    {
        try {
            if (!Auth::check() && !Auth::guard('api')->check()) {
                return response()->json(['status' => 401, 'message' => 'Unauthorized'], 401);
            }

            // Validate that we have files
            if (!$request->has('files') && !$request->has('base64_files')) {
                return response()->json(['status' => 400, 'message' => 'No files provided'], 400);
            }

            $files = $request->file('files') ?? $request->input('base64_files');
            
            if (!is_array($files)) {
                $files = [$files];
            }

            // Folder name is used in a filesystem path: allow only a safe slug
            $type = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $request->input('type', 'general_uploads')) ?: 'general_uploads';

            // Use our new helper for "All or Nothing" upload
            $urls = FileManagementHelper::multiUploadWithRollback($files, $type);

            return response()->json([
                'status' => 200,
                'message' => 'Files uploaded successfully',
                'urls' => $urls
            ], 200);

        } catch (Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Upload failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Authenticated Stream File API
     * Returns image, video, or audio as a stream
     */
    public function streamFile(Request $request)
    {
        try {
            // Check if user is authenticated (Astro, User, or Admin)
            if (!Auth::check() && !Auth::guard('api')->check()) {
                return response()->json(['message' => 'Unauthorized'], 401);
            }

            $path = $request->query('path');
            
            if (!$path) {
                return response()->json(['message' => 'Path is required'], 400);
            }

            // Handle Cloud Storage
            if (str_starts_with($path, 'http')) {
                // Extract disk from provider settings
                $provider = \Illuminate\Support\Facades\DB::table('systemflag')->where('name', 'storege_provider')->where('isActive', 1)->value('value');
                $diskName = match ($provider) {
                    'digital_ocean' => 'digitalocean',
                    'aws_bucket' => 'awss3',
                    'google_bucket' => 'google',
                    default => null,
                };

                if ($diskName) {
                    $parts = explode('/astropro/', $path);
                    $relativePath = $parts[1] ?? null;
                    
                    if ($relativePath && \Illuminate\Support\Facades\Storage::disk($diskName)->exists($relativePath)) {
                        return \Illuminate\Support\Facades\Storage::disk($diskName)->response($relativePath);
                    }
                }
            }

            // Fetch a local copy from R2 when this server does not have the file
            $mediaKey = \App\Helpers\MediaStorage::key($path);
            if ($mediaKey !== null && !\App\Helpers\MediaStorage::isDocument($mediaKey)) {
                \App\Helpers\MediaStorage::ensureLocal($path);
            }

            // Fallback: Local Storage
            $publicRoot = realpath(public_path());
            $fullPath = realpath(public_path(str_replace('public/', '', $path)));

            // Block path traversal (../.env etc.), dotfiles and executable/source files
            if (
                !$fullPath
                || !str_starts_with($fullPath, $publicRoot . DIRECTORY_SEPARATOR)
                || str_starts_with(basename($fullPath), '.')
                || !in_array(strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)), \App\Helpers\FileManagementHelper::ALLOWED_EXTENSIONS, true)
            ) {
                return response()->json(['message' => 'File not found'], 404);
            }

            if (!File::exists($fullPath)) {
                return response()->json(['message' => 'File not found'], 404);
            }

            return response()->file($fullPath);

        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
