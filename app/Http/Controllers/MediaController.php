<?php

namespace App\Http\Controllers;

use App\Support\MediaStorage;

class MediaController extends Controller
{
    public function mediaAudio(string $filename)
    {
        $safeName = basename($filename);
        abort_unless(preg_match('/\.(mp3|ogg|wav|m4a|webm)$/i', $safeName) === 1, 404);
        $path = public_path('media/audio/' . $safeName);
        abort_unless(is_file($path), 404);

        $response = response()->file($path);
        $response->setPublic();
        $response->setMaxAge(31536000);
        $response->setImmutable();

        return $response;
    }

    public function audio(string $filename)
    {
        $response = MediaStorage::serveFile(basename($filename), 'audio', null, 0);
        abort_unless($response !== null, 404);

        return $response;
    }

    public function userPhoto(string $filename)
    {
        $response = MediaStorage::serveFile(basename($filename), 'users', null, 86400);
        abort_unless($response !== null, 404);

        return $response;
    }

    public function userBanner(string $filename)
    {
        $response = MediaStorage::serveFile(basename($filename), 'banners', null, 86400);
        abort_unless($response !== null, 404);

        return $response;
    }
}
