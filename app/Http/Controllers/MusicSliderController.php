<?php

namespace App\Http\Controllers;

use App\Models\Track;
use Illuminate\Contracts\View\View;

class MusicSliderController extends Controller
{
    public function __invoke(): View
    {
        $tracks = Track::query()
            ->active()
            ->ordered()
            ->get()
            ->map(fn (Track $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'artist' => $t->artist,
                'headline' => $t->headline,
                'description' => $t->description,
                'image' => $t->image_url,
                'cover' => $t->cover_url,
                'audio' => $t->audio_url,
                'spotify' => $t->spotify_url,
                'lrc' => $t->lrc,
            ])
            ->values();

        return view('music-slider', ['tracks' => $tracks]);
    }
}