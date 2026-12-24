<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    // Uploads use R2 whenever its credentials are set; R2_ENABLED=false switches back to local disk.
    'r2_enabled' => env('R2_ENABLED', true),
    // Optional public domain for a bucket that holds NO personal files. Empty = short-lived signed links.
    'r2_public_url' => env('R2_PUBLIC_URL'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been set up for each driver as an example of the required values.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL') . '/storage',
            'visibility' => 'public',
        ],
    
        'spaces' => [
            'driver' => 's3',
            'key' => env('DIGITALOCEANSPACE_ACCESS_KEY_ID'),
            'secret' => env('DIGITALOCEANSPACE_SECRET_ACCESS_KEY'),
            'region' => env('DIGITALOCEANSPACE_DEFAULT_REGION'),
            'bucket' => env('DIGITALOCEANSPACE_BUCKET'),
            'endpoint' => env('DIGITALOCEANSPACE_ENDPOINT'),
            'use_path_style_endpoint' => env('DIGITALOCEANSPACE_USE_PATH_STYLE_ENDPOINT', true),
            'visibility' => 'public', // Make files public automatically
        ],


        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
        ],

        // Cloudflare R2: all uploads go here when the R2_* variables are set (see App\Helpers\MediaStorage).
        // Keep the bucket private: it also holds identity documents and customer reports.
        'r2' => [
            'driver' => 's3',
            'key' => env('R2_ACCESS_KEY_ID'),
            'secret' => env('R2_SECRET_ACCESS_KEY'),
            'region' => 'auto',
            'bucket' => env('R2_BUCKET'),
            'endpoint' => env('R2_ENDPOINT'),
            'use_path_style_endpoint' => true,
            // R2 does not support the SDK's default extra checksums.
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
            'throw' => true,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/storage'),
    ],

];
