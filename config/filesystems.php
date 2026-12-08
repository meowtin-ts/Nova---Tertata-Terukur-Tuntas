<?php

return [

    /* Default Filesystem Disk */
    'default' => env('FILESYSTEM_DISK', 'local'),

    /* Nova Public Media Disk ("public" for local, "s3" for Supabase Storage) */
    'media_disk' => env('NOVA_MEDIA_DISK', 
        // Auto-detect Supabase when SUPABASE_URL is set
        (bool) str_contains(env('SUPABASE_URL', ''), '://') ? 'supabase' 
        : (env('FILESYSTEM_DISK', 'public') === 's3' ? 's3' : 'public')
    ),

    /* Filesystem Disks */
    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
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
            'report' => false,
        ],

        'supabase' => [
            'driver' => 's3',
            'key' => env('SUPABASE_KEY'),
            'secret' => '',
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'bucket' => env('SUPABASE_STORAGE_BUCKET', 'nova-media'),
            'url' => env('SUPABASE_URL'),
            'endpoint' => 'https://' . parse_url(env('SUPABASE_URL'), PHP_URL_HOST) . '/storage/v1',
            'use_path_style_endpoint' => true,
            'throw' => false,
            'report' => false,
        ],

    ],

    /* Symbolic Links */
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];