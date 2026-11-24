<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Track extends Model
{
    protected $fillable = [
        'title',
        'artist',
        'headline',
        'description',
        'image_path',
        'cover_path',
        'audio_path',
        'spotify_url',
        'lrc',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Hapus file fisik saat track dihapus (jangan hapus file yang masih dipakai track lain).
        static::deleted(function (Track $track) {
            foreach ([$track->image_path, $track->cover_path, $track->audio_path] as $path) {
                if (! $path) {
                    continue;
                }

                $stillUsed = static::query()
                    ->where(fn ($q) => $q
                        ->where('image_path', $path)
                        ->orWhere('cover_path', $path)
                        ->orWhere('audio_path', $path))
                    ->exists();

                if (! $stillUsed) {
                    Storage::disk('public')->delete($path);
                }
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn () => $this->url($this->image_path));
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn () => $this->url($this->cover_path ?: $this->image_path));
    }

    protected function audioUrl(): Attribute
    {
        // Lewat route streaming (mendukung HTTP Range) agar bar timer & lirik bisa lompat waktu.
        // ?v= memastikan browser memuat ulang jika file audio diganti.
        return Attribute::get(fn () => $this->audio_path
            ? route('track.audio', $this) . '?v=' . ($this->updated_at?->timestamp ?? 0)
            : null);
    }

    private function url(?string $path): ?string
    {
        // asset() memakai host dari request, jadi aman walau APP_URL belum diatur.
        return $path ? asset('storage/' . ltrim($path, '/')) : null;
    }
}