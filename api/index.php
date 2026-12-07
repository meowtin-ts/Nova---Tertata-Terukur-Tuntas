<?php

declare(strict_types=1);

// Vercel Serverless PHP entrypoint — ensure writable caches live in /tmp
$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$envDefaults = [
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
    'LOG_CHANNEL' => 'stderr',
];

foreach ($envDefaults as $key => $value) {
    if (getenv($key) === false || getenv($key) === '') {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
}

// Serve public/ assets directly. The Vercel build packs the whole project into
// the PHP function (there is no separate static layer), so the built-in server
// router is the only thing that can answer /build/*, /media/*, /favicon.ico, etc.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDir = realpath(__DIR__ . '/../public');
$assetPath = $publicDir === false ? false : realpath($publicDir . $requestPath);

if ($assetPath !== false
    && is_file($assetPath)
    && str_starts_with($assetPath, $publicDir . DIRECTORY_SEPARATOR)
    && ! str_ends_with(strtolower($assetPath), '.php')) {
    $mimeTypes = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'mjs' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'map' => 'application/json; charset=UTF-8',
        'txt' => 'text/plain; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'otf' => 'font/otf',
        'eot' => 'application/vnd.ms-fontobject',
        'mp3' => 'audio/mpeg',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'pdf' => 'application/pdf',
        'wasm' => 'application/wasm',
        'zip' => 'application/zip',
    ];
    $extension = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));

    header('Content-Type: ' . ($mimeTypes[$extension] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($assetPath));
    header(str_starts_with($requestPath, '/build/')
        ? 'Cache-Control: public, max-age=31536000, s-maxage=31536000, immutable'
        : 'Cache-Control: public, max-age=86400, s-maxage=86400');
    header('X-Content-Type-Options: nosniff');
    readfile($assetPath);

    return;
}

require __DIR__ . '/../public/index.php';
