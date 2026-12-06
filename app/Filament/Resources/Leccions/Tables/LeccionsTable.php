<?php

namespace App\Filament\Resources\Leccions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class LeccionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->columns([
                TextColumn::make('materia.nombre')->label('Materia')->searchable()->sortable(),
                TextColumn::make('orden')->label('N.º')->sortable(),
                TextColumn::make('titulo')->label('Título')->searchable(),
                TextColumn::make('duracion_minutos')->label('Minutos')->placeholder('—'),
                TextColumn::make('ejercicios_count')->label('Ejercicios')->counts('ejercicios'),
                IconColumn::make('video_id')->label('Video')->boolean()->state(fn ($record) => filled($record->video_id)),
                IconColumn::make('es_gratis')->label('Gratis')->boolean(),
                IconColumn::make('publicada')->label('Publicada')->boolean(),
            ])
            ->filters([
                SelectFilter::make('materia_id')->label('Materia')->relationship('materia', 'nombre'),
                TernaryFilter::make('publicada')->label('Publicada'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
