<?php

namespace App\Filament\Resources\Tracks\Schemas;

use App\Models\Track;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TrackForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Info lagu')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')->label('Judul lagu')->required()->maxLength(255),
                    TextInput::make('artist')->label('Artis')->required()->maxLength(255),
                    TextInput::make('headline')
                        ->label('Judul kartu info')
                        ->helperText('Nama karakter / judul yang tampil di atas deskripsi.')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('spotify_url')->label('Link Spotify')->url()->maxLength(255),
                    Textarea::make('description')->label('Deskripsi')->rows(3)->columnSpanFull(),
                ]),

            Section::make('File')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    FileUpload::make('image_path')
                        ->label('Gambar slider')
                        ->image()
                        ->disk('public')
                        ->directory('music/images')
                        ->visibility('public')
                        ->maxSize(8192)
                        ->required(),
                    FileUpload::make('cover_path')
                        ->label('Cover pemutar (opsional)')
                        ->helperText('Kosongkan untuk memakai gambar slider.')
                        ->image()
                        ->disk('public')
                        ->directory('music/images')
                        ->visibility('public')
                        ->maxSize(8192),
                    FileUpload::make('audio_path')
                        ->label('File audio')
                        ->disk('public')
                        ->directory('music/audio')
                        ->visibility('public')
                        ->acceptedFileTypes([
                            'audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav',
                            'audio/x-wav', 'audio/aac', 'audio/mp4', 'audio/x-m4a',
                        ])
                        ->maxSize(51200) // 50 MB
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make('Lirik (format LRC)')
                ->columnSpanFull()
                ->schema([
                    Textarea::make('lrc')
                        ->label('Isi file .lrc')
                        ->helperText('Tempel isi file .lrc, contoh baris: [00:12.50] teks lirik')
                        ->rows(14)
                        ->extraInputAttributes(['class' => 'font-mono text-sm'])
                        ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
                            if (filled($value) && ! preg_match('/\[\d{1,3}:\d{2}(?:[.:]\d{1,3})?\]/', $value)) {
                                $fail('Format LRC tidak valid: tidak ditemukan penanda waktu seperti [00:12.50].');
                            }
                        }),
                ]),

            Section::make('Tampilan')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('sort_order')
                        ->label('Urutan')
                        ->numeric()
                        ->minValue(0)
                        ->default(fn () => (Track::max('sort_order') ?? 0) + 1)
                        ->required(),
                    Toggle::make('is_active')->label('Tampilkan di slider')->default(true),
                ]),
        ]);
    }
}