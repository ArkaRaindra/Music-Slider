<?php

use App\Http\Controllers\MusicSliderController;
use App\Http\Controllers\TrackAudioController;
use Illuminate\Support\Facades\Route;

Route::get('/', MusicSliderController::class)->name('music-slider');
Route::get('/music/{track}/audio', TrackAudioController::class)->name('track.audio');