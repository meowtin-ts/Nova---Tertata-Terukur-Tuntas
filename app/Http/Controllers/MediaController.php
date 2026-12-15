<?php

namespace App\Http\Controllers;

use App\Support\MediaStorage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves uploaded media assets and bundled public audio files safely.
 */
class MediaController extends Controller
{
    public function mediaAudio(string $filename): Response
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

    public function audio(string $filename): Response
    {
        return $this->serveStorageFile($filename, 'audio', 0);
    }

    public function userPhoto(string $filename): Response
    {
        return $this->serveStorageFile($filename, 'users', 86400);
    }

    public function userBanner(string $filename): Response
    {
        return $this->serveStorageFile($filename, 'banners', 86400);
    }

    private function serveStorageFile(string $filename, string $folder, int $maxAge): Response
    {
        $response = MediaStorage::serveFile(basename($filename), $folder, null, $maxAge);
        abort_unless($response !== null, 404);

        return $response;
    }
}
