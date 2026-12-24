<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Exception;
// use Illuminate\Support\Facades\File;

class StorageHelper
{
    /**
     * Upload file to active external storage or fallback to local.
     * 
     * @param string $fileContent Binary content of the file
     * @param string $fileName Name of the file (e.g., user_123.png)
     * @param string $type Optional folder type: 'profile', 'blog', 'document', etc.
     * @return string Full public URL (for external storage) or relative path (for local)
     * @throws Exception
     */
    public static function uploadToActiveStorage($fileContent, $fileName, $type = 'uploads')
    {
        // R2 (or its local fallback path) keeps the same relative path in the database.
        if (MediaStorage::enabled()) {
            $relativePath = "public/storage/{$type}/" . $fileName;
            MediaStorage::put($relativePath, $fileContent);
            return $relativePath;
        }

        try {
            // Check for first active storage provider from systemflag
            $activeStorageFlag = DB::table('systemflag')
                ->where('name', 'storege_provider')
                ->where('isActive', 1)
                ->where('isDelete', 0)
                ->first();

            // Fallback to local storage if no active provider found
            if (!$activeStorageFlag || $activeStorageFlag->value == 'local') {
                $uploadDir = public_path("storage/{$type}/");
                File::ensureDirectoryExists($uploadDir);
                $fullFilePath = $uploadDir . $fileName;
                file_put_contents($fullFilePath, $fileContent);
                $relativePath = "public/storage/{$type}/" . $fileName;
                return $relativePath;
            }

            $storageName = $activeStorageFlag->value; 

            // Get storage credentials for this provider
            $keys = DB::table('systemflag')
                ->where('value', $storageName)
                ->pluck('value', 'name')
                ->toArray();

            $disk = null;
            $baseUrl = null;

            // Configure disk dynamically based on storageName
            switch ($storageName) {
                case 'digital_ocean':
                    config([
                        'filesystems.disks.digitalocean' => [
                            'driver' => 's3',
                            'key' => $keys['DigitalOceanKey'] ?? null,
                            'secret' => $keys['DigitalOceanSecretKey'] ?? null,
                            'region' => $keys['DigitalOceanRegion'] ?? null,
                            'bucket' => $keys['DigitalOceanBucket'] ?? null,
                            'endpoint' => $keys['DigitalOceanEndPoint'] ?? null,
                            'use_path_style_endpoint' => filter_var($keys['DigitalOceanPathStyle'] ?? true, FILTER_VALIDATE_BOOLEAN),
                        ]
                    ]);
                    $disk = Storage::disk('digitalocean');
                    $baseUrl = rtrim($keys['DigitalOceanEndPoint'], '/');
                    break;

                case 'aws_bucket':
                    config([
                        'filesystems.disks.awss3' => [
                            'driver' => 's3',
                            'key' => $keys['AWSAccessKey'] ?? null,
                            'secret' => $keys['AWSSecretKey'] ?? null,
                            'region' => $keys['AWSDefaultRegion'] ?? null,
                            'bucket' => $keys['AWSBucket'] ?? null,
                            'use_path_style_endpoint' => filter_var($keys['AWSUsePathStyleEndpoint'] ?? false, FILTER_VALIDATE_BOOLEAN),
                        ]
                    ]);
                    $disk = Storage::disk('awss3');
                    $baseUrl = 'https://' . $keys['AWSBucket'] . '.s3.' . $keys['AWSDefaultRegion'] . '.amazonaws.com';
                    break;

                case 'google_bucket':
                    config([
                        'filesystems.disks.google' => [
                            'driver' => 's3',
                            'key' => $keys['GoogleAccessKey'] ?? null,
                            'secret' => $keys['GoogleSecretKey'] ?? null,
                            'region' => $keys['AWSDefaultRegion'] ?? null,
                            'bucket' => $keys['GoogleBucketName'] ?? null,
                        ]
                    ]);
                    $disk = Storage::disk('google');
                    $baseUrl = 'https://storage.googleapis.com/' . $keys['GoogleBucketName'];
                    break;

                default:
                    throw new Exception("Unsupported storage type: {$storageName}");
            }

            if (!$disk) {
                throw new Exception("Your storage credentials do not match. Please check {$storageName} credentials.");
            }

            // Build dynamic folder path
            $uploadPath = "{$type}/{$fileName}";

            // Upload file to external storage with public visibility
            $disk->put($uploadPath, $fileContent, [
                'visibility' => 'public',
            ]);

            // Build full URL safely
            $baseUrl = rtrim($baseUrl, '/');
            $uploadPath = ltrim($uploadPath, '/');
            $fullUrl = $baseUrl . '/astropro/' . $uploadPath;

            return $fullUrl;

        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Resolve a stored media/document path to a valid URL or root-relative path
     * by checking whether the file resides at base_path($clean) or public_path($clean).
     */
    public static function resolveMediaUrl(?string $path, bool $relativeOnly = false): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        // Identity documents have no public URL: return a link that expires.
        $key = MediaStorage::key($path);
        if (!$relativeOnly && $key !== null && MediaStorage::isDocument($key)) {
            return url(\Illuminate\Support\Facades\URL::temporarySignedRoute('media.document', now()->addHour(), ['key' => $key], false));
        }

        $clean = ltrim($path, '/');
        $resolved = $clean;

        if (file_exists(base_path($clean))) {
            $resolved = $clean;
        } elseif (!Str::startsWith($clean, 'public/') && file_exists(public_path($clean))) {
            $resolved = 'public/' . $clean;
        } elseif (Str::startsWith($clean, 'public/') && file_exists(base_path(substr($clean, 7)))) {
            $resolved = substr($clean, 7);
        }

        return $relativeOnly ? '/' . $resolved : asset($resolved);
    }
}
