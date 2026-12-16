<?php

namespace App\Filament\Resources\Materias\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MateriasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->columns([
                TextColumn::make('icono')->label('')->width('3rem'),
                TextColumn::make('nombre')->label('Materia')->searchable()->sortable(),
                TextColumn::make('profesor.name')->label('Profesor')->placeholder('Sin asignar'),
                TextColumn::make('lecciones_count')->label('Lecciones')->counts('lecciones')->sortable(),
                IconColumn::make('publicada')->label('Publicada')->boolean(),
                TextColumn::make('orden')->label('Orden')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('publicada')->label('Publicada'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading('¿Borrar las materias seleccionadas?')
                        ->modalDescription('Se borrarán también todas sus lecciones, ejercicios, documentos y preguntas del foro. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, borrar todo'),
                ]),
            ]);
    }
}
