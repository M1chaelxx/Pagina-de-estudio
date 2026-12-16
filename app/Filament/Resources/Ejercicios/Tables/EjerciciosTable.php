<?php

namespace App\Filament\Resources\Ejercicios\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EjerciciosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->columns([
                TextColumn::make('leccion.materia.nombre')->label('Materia')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('leccion.titulo')->label('Lección')->searchable(),
                TextColumn::make('titulo')->label('Ejercicio')->searchable(),
                TextColumn::make('dificultad')
                    ->label('Dificultad')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ['facil' => 'Fácil', 'media' => 'Media', 'dificil' => 'Difícil'][$state] ?? $state)
                    ->color(fn (string $state) => ['facil' => 'success', 'media' => 'warning', 'dificil' => 'danger'][$state] ?? 'gray'),
                IconColumn::make('publicado')->label('Publicado')->boolean(),
            ])
            ->filters([
                SelectFilter::make('dificultad')
                    ->label('Dificultad')
                    ->options(['facil' => 'Fácil', 'media' => 'Media', 'dificil' => 'Difícil']),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading('¿Borrar los ejercicios seleccionados?')
                        ->modalDescription('También se borrarán sus archivos adjuntos. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, borrar'),
                ]),
            ]);
    }
}
