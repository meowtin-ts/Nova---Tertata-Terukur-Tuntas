<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Supabase Project & API Configuration
    |--------------------------------------------------------------------------
    */
    'url' => rtrim((string) env('SUPABASE_URL', ''), '/'),
    'key' => (string) env('SUPABASE_KEY', ''),
    'service_role_key' => (string) env('SUPABASE_SERVICE_ROLE_KEY', ''),
    'storage_bucket' => (string) env('SUPABASE_STORAGE_BUCKET', env('AWS_BUCKET', 'nova-media')),

    /*
    |--------------------------------------------------------------------------
    | PostgreSQL Pooler / Direct Connection Metadata
    |--------------------------------------------------------------------------
    */
    'db' => [
        'connection' => env('DB_CONNECTION', 'pgsql'),
        'host' => env('DB_HOST', 'aws-0-ap-southeast-1.pooler.supabase.com'),
        'port' => env('DB_PORT', 5432),
        'database' => env('DB_DATABASE', 'postgres'),
        'username' => env('DB_USERNAME'),
        'sslmode' => env('DB_SSLMODE', 'require'),
    ],
];
