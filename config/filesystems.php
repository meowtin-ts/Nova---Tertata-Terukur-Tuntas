<?php

$supabaseUrl = rtrim((string) env('SUPABASE_URL', ''), '/');
$supabaseBucket = (string) env('SUPABASE_STORAGE_BUCKET', 'nova-media');
$supabaseHost = $supabaseUrl !== '' ? parse_url($supabaseUrl, PHP_URL_HOST) : null;

return [

    /* Default Filesystem Disk */
    'default' => env('FILESYSTEM_DISK', 'local'),

    /* Nova Public Media Disk ("public" for local, "supabase" for Supabase Storage) */
    'media_disk' => env('NOVA_MEDIA_DISK')
        ?: ($supabaseUrl !== ''
            ? 'supabase'
            : (env('FILESYSTEM_DISK', 'public') === 's3' ? 's3' : 'public')),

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

        /*
         * Supabase Storage via protokol S3.
         * Endpoint S3 harus berakhiran /storage/v1/s3 (bukan /storage/v1).
         */
        'supabase' => [
            'driver' => 's3',
            'key' => env('SUPABASE_S3_ACCESS_KEY_ID', env('AWS_ACCESS_KEY_ID')),
            'secret' => env('SUPABASE_S3_SECRET_ACCESS_KEY', env('AWS_SECRET_ACCESS_KEY')),
            'region' => env('SUPABASE_S3_REGION', 'ap-southeast-1'),
            'bucket' => $supabaseBucket,
            'endpoint' => env('SUPABASE_S3_ENDPOINT',
                $supabaseHost ? 'https://'.$supabaseHost.'/storage/v1/s3' : null),
            'use_path_style_endpoint' => true,
            'visibility' => 'public',
            // Batasi waktu tunggu supaya request tidak menggantung sampai max_execution_time.
            // "verify" hanya dipakai bila CA bundle lokal tersedia (PHP Windows sering tidak punya),
            // supaya unggah dari server dev tidak gagal cURL error 60.
            'http' => array_filter([
                'connect_timeout' => 5,
                'timeout'         => 15,
                'verify'          => is_file(storage_path('certs/cacert.pem'))
                    ? storage_path('certs/cacert.pem')
                    : null,
            ]),
            'retries' => 1,
            'url' => $supabaseUrl !== ''
                ? $supabaseUrl.'/storage/v1/object/public/'.$supabaseBucket
                : null,
            'throw' => false,
            'report' => false,
        ],

    ],

    /* Symbolic Links */
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
