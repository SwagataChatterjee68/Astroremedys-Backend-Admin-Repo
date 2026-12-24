<?php

namespace App\Console\Commands;

use App\Helpers\FileManagementHelper;
use App\Helpers\MediaStorage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class UploadMediaToR2 extends Command
{
    protected $signature = 'r2:upload {--dry-run : List what would be uploaded without uploading}
                                      {--skip-personal : Leave out reports, PDFs, identity documents and customer photos}';

    protected $description = 'Copy existing uploads (public/storage and storage/uploads) to R2. Local files are never changed.';

    public function handle(): int
    {
        if (!MediaStorage::enabled()) {
            $this->error('R2 is not configured (R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET, R2_ENDPOINT).');
            return self::FAILURE;
        }

        $allowed = [...FileManagementHelper::ALLOWED_EXTENSIONS, 'svg', 'avi', 'heic'];
        $files = [];
        // public/storage wins when both folders hold the same name.
        foreach ([storage_path('uploads') => 'uploads/', public_path('storage') => ''] as $root => $prefix) {
            if (!is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root) as $file) {
                $key = $prefix . str_replace('\\', '/', $file->getRelativePathname());
                if (!in_array(strtolower($file->getExtension()), $allowed, true)) {
                    $this->line("skip (not an upload type): $key");
                } elseif (!($this->option('skip-personal') && (MediaStorage::isPersonal($key) || preg_match('#^(profile/|uploads/user_)#', $key)))) {
                    $files[$key] = $file->getPathname();
                }
            }
        }

        $existing = [];
        foreach (MediaStorage::disk()->getDriver()->listContents('', true) as $item) {
            if ($item->isFile()) {
                $existing[$item->path()] = $item->fileSize();
            }
        }

        $sent = $same = $failed = $bytes = 0;
        foreach ($files as $key => $path) {
            if (($existing[$key] ?? null) === filesize($path)) {
                $same++;
                continue;
            }
            $bytes += filesize($path);
            if ($this->option('dry-run')) {
                $sent++;
                continue;
            }
            try {
                $stream = fopen($path, 'rb');
                MediaStorage::disk()->writeStream($key, $stream, ['ContentType' => File::mimeType($path) ?: 'application/octet-stream']);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $sent++;
                $this->line("uploaded $key");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("failed $key: " . $e->getMessage());
            }
        }

        $this->info(sprintf('%s: %d (%.1f MB), already in R2: %d, failed: %d',
            $this->option('dry-run') ? 'Would upload' : 'Uploaded', $sent, $bytes / 1048576, $same, $failed));

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
