<?php

namespace App\Filament\Resources\Tracks\Tables;

use App\Models\Track;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TracksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')->label('Gambar')->disk('public')->circular(),
                TextColumn::make('title')->label('Lagu')->searchable()->sortable(),
                TextColumn::make('artist')->label('Artis')->searchable(),
                IconColumn::make('has_lyrics')
                    ->label('Lirik')
                    ->state(fn (Track $record): bool => filled($record->lrc))
                    ->boolean(),
                ToggleColumn::make('is_active')->label('Tampil'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}