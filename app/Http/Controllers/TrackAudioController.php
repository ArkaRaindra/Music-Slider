<?php

namespace App\Http\Controllers;

use App\Models\Track;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TrackAudioController extends Controller
{
    /**
     * Streaming audio dengan dukungan HTTP Range (206 Partial Content).
     * Tanpa Range, browser tidak bisa "skip" waktu (mis. detik 3 -> 30) pada file audio.
     * `php artisan serve` tidak mendukung Range untuk file statis, jadi audio dilayani lewat route ini.
     */
    public function __invoke(Track $track): BinaryFileResponse
    {
        $disk = Storage::disk('public');

        abort_unless($track->audio_path && $disk->exists($track->audio_path), 404);

        return response()->file($disk->path($track->audio_path), [
            'Content-Type' => $disk->mimeType($track->audio_path) ?: 'audio/mpeg',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}