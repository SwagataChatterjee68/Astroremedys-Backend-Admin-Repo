<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Helpers\StorageHelper;
use Exception;

class FileManagementHelper
{
    public const ALLOWED_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
        'mp4', 'mov', 'webm', 'mp3', 'wav', 'm4a', 'aac', 'ogg',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
    ];

    /**
     * Upload multiple files with rollback on failure.
     * 
     * @param array $files  Array of UploadedFile objects or base64 strings
     * @param string $type  Folder type
     * @return array        Array of uploaded URLs
     * @throws Exception
     */
    public static function multiUploadWithRollback(array $files, string $type = 'uploads')
    {
        $uploadedPaths = [];
        try {
            foreach ($files as $file) {
                $fileName = self::generateFileName($file);
                $fileContent = self::getFileContent($file);
                
                // Use the existing StorageHelper
                $path = StorageHelper::uploadToActiveStorage($fileContent, $fileName, $type);
                $uploadedPaths[] = $path;
            }
            
            return $uploadedPaths;

        } catch (Exception $e) {
            // ROLLBACK: Delete any files uploaded in this batch
            self::deleteFiles($uploadedPaths);
            throw $e;
        }
    }

    /**
     * Delete a list of paths from storage
     */
    public static function deleteFiles(array $paths)
    {
        foreach ($paths as $path) {
            try {
                if (str_starts_with($path, 'http')) {
                    // Cloud deletion logic
                    $provider = DB::table('systemflag')->where('name', 'storege_provider')->where('isActive', 1)->value('value');
                    $diskName = self::getDiskNameForProvider($provider);
                    
                    if ($diskName) {
                        // Extract relative path from URL
                        // Note: This logic depends on the URL structure generated in StorageHelper
                        $parts = explode('/astropro/', $path);
                        if (isset($parts[1])) {
                            Storage::disk($diskName)->delete($parts[1]);
                        }
                    }
                } else {
                    // Local deletion
                    $localPath = public_path(str_replace('public/', '', $path));
                    if (File::exists($localPath)) {
                        File::delete($localPath);
                    }
                }
            } catch (Exception $e) {
                Log::error("Failed to delete file during rollback: " . $path . " Error: " . $e->getMessage());
            }
        }
    }

    private static function generateFileName($file)
    {
        $time = now()->timestamp;
        $random = strtolower(\Illuminate\Support\Str::random(10));
        
        if (is_string($file)) {
            return "file_{$time}_{$random}.png";
        }
        
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new Exception('File type not allowed');
        }
        return "file_{$time}_{$random}.{$extension}";
    }

    private static function getFileContent($file)
    {
        if (is_string($file)) {
            // Assume base64 if it's a string
            return base64_decode($file);
        }
        return file_get_contents($file->getRealPath());
    }

    private static function getDiskNameForProvider($provider)
    {
        return match ($provider) {
            'digital_ocean' => 'digitalocean',
            'aws_bucket' => 'awss3',
            'google_bucket' => 'google',
            default => null,
        };
    }
}
