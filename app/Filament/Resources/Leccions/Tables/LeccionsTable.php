<?php

namespace App\Filament\Resources\Leccions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                TextColumn::make('duracion_minutos')->label('Minutos')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ejercicios_count')->label('Ejercicios')->counts('ejercicios'),
                IconColumn::make('video')->label('Video')->boolean()
                    ->state(fn ($record) => filled($record->video_archivo) || filled($record->video_id))
                    ->trueIcon('heroicon-o-video-camera')->falseIcon('heroicon-o-minus')->falseColor('gray'),
                IconColumn::make('es_gratis')->label('Gratis')->boolean()
                    ->trueIcon('heroicon-o-gift')->falseIcon('heroicon-o-minus')->falseColor('gray'),
                TextColumn::make('publicada')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Publicada' : 'Borrador')
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('materia_id')->label('Materia')->relationship('materia', 'nombre'),
                TernaryFilter::make('publicada')->label('Publicada'),
                Filter::make('sin_video')->label('Sin video')->query(fn (Builder $query) => $query->sinVideo()),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading('¿Borrar las lecciones seleccionadas?')
                        ->modalDescription('Se borrarán también sus ejercicios y sus videos. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, borrar todo'),
                ]),
            ]);
    }
}
