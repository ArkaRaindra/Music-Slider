<?php

namespace Database\Seeders;

use App\Models\Track;
use Illuminate\Database\Seeder;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class TrackSeeder extends Seeder
{
    public function run(): void
    {
        $assets = __DIR__ . '/assets';
        $lrcDir = __DIR__ . '/data/lrc';
        $disk = Storage::disk('public');
        $copied = [];

        // Salin file sekali saja (gambar yang sama dipakai untuk slider & cover).
        $store = function (string $dir, string $sourceFile, string $storedName) use ($disk, &$copied): string {
            $key = $dir . '|' . $sourceFile;

            return $copied[$key] ??= $disk->putFileAs($dir, new File($sourceFile), $storedName);
        };

        $rows = [
            [
                'slug' => 'pipo-password',
                'title' => 'Pipo Password',
                'artist' => 'TeddyLoid, Bonjour Suzuki',
                'headline' => 'Luluko',
                'description' => 'Luluko adalah karakter utama dalam Space Patrol Luluco. Dia adalah siswi SMP yang ceria dan energik, meskipun awalnya ragu-ragu, dia akhirnya bergabung dengan Space Patrol dan menemukan keberanian dalam dirinya.',
                'image' => 'luluco.png',
                'cover' => 'Pipo Password.jpeg',
                'audio' => 'Pipo Password.mp3',
                'spotify' => '4MxL1VijbxrUGBu39TgzMY',
            ],
            [
                'slug' => 'u-and-i',
                'title' => 'U & I',
                'artist' => 'Houkago Tea Time',
                'headline' => 'Yui Hirasawa',
                'description' => 'Yui Hirasawa adalah protagonis dari K-ON!. Dia adalah gitaris utama dan vokalis band Houkago Tea Time. Yui dikenal karena kepolosannya, sifatnya yang ceroboh, tetapi juga bakat musiknya yang alami.',
                'image' => 'Yui.png',
                'cover' => 'HTT.png',
                'audio' => 'U & I.mp3',
                'spotify' => '1O7xyenXU4jNMD8bZWQneQ',
            ],
            [
                'slug' => 'melancholic',
                'title' => 'Melancholic',
                'artist' => 'Kagamine Rin, Junky',
                'headline' => 'Kagamine Rin',
                'description' => 'Kagamine Rin adalah salah satu karakter Vocaloid yang populer. Dia dikenal dengan suaranya yang ceria dan energik, serta sering digunakan dalam lagu-lagu bertema ceria dan upbeat.',
                'image' => 'RinMelancholic.png',
                'cover' => 'RinMelancholic.png',
                'audio' => 'Melancholic.mp3',
                'spotify' => '2damFh3XZdKCS7STVInOPo',
            ],
            [
                'slug' => 'kimino-shiranai-monogatari',
                'title' => 'Kimino Shiranai Monogatari',
                'artist' => 'Supercell',
                'headline' => 'Kimino Shiranai Monogatari',
                'description' => 'Lagu ini adalah lagu penutup dari anime Bakemonogatari. Lagu ini dinyanyikan oleh Supercell dan menjadi salah satu lagu anime paling ikonis dengan lirik yang puitis dan emosional.',
                'image' => 'artwork-440x440.jpg',
                'cover' => 'artwork-440x440.jpg',
                'audio' => 'Kimino Shiranai Monogatari (2).mp3',
                'spotify' => '434YBNY61Y9sqBSp7OINBa',
            ],
            [
                'slug' => 'sakura-mitsutsuki',
                'title' => 'Sakura Mitsutsuki',
                'artist' => 'SPYAIR',
                'headline' => 'Sakata Gintoki',
                'description' => "Sakata Gintoki adalah protagonis Gintama. Dia adalah samurai yang malas dan suka makan manis, tetapi memiliki hati yang kuat dan setia kepada teman-temannya. Gintoki menjalankan bisnis 'Yorozuya' yang menerima berbagai pekerjaan aneh.",
                'image' => 'Gintoki.png',
                'cover' => 'Gintoki.png',
                'audio' => 'Sakura Mitsutsuki.mp3',
                'spotify' => '7sM1lqYNETf9EkEa6tEQj0',
            ],
        ];

        foreach ($rows as $i => $row) {
            $image = $assets . '/images/' . $row['image'];
            $cover = $assets . '/images/' . $row['cover'];
            $audio = $assets . '/audio/' . $row['audio'];
            $lrcFile = $lrcDir . '/' . $row['slug'] . '.lrc';

            // Lewati lagu (dengan pesan jelas) jika file aset belum disalin ke proyek.
            $missing = array_filter([$image, $cover, $audio], fn (string $f) => ! is_file($f));
            if ($missing) {
                $this->command?->warn("Dilewati: {$row['title']} — file tidak ditemukan:");
                foreach ($missing as $f) {
                    $this->command?->line('  ' . $f);
                }
                continue;
            }

            Track::updateOrCreate(
                ['title' => $row['title'], 'artist' => $row['artist']],
                [
                    'headline' => $row['headline'],
                    'description' => $row['description'],
                    'image_path' => $store('music/images', $image, basename($image)),
                    'cover_path' => $store('music/images', $cover, basename($cover)),
                    'audio_path' => $store('music/audio', $audio, $row['slug'] . '.mp3'),
                    'spotify_url' => 'https://open.spotify.com/intl-id/track/' . $row['spotify'],
                    'lrc' => is_file($lrcFile) ? file_get_contents($lrcFile) : null,
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}