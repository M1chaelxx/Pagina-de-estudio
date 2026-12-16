<?php

namespace App\Filament\Resources\Articulos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ArticulosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('titulo')->label('Título')->searchable(),
                TextColumn::make('categoria')->label('Categoría')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('publicado')->label('Publicado')->boolean(),
                TextColumn::make('publicado_en')->label('Fecha')->dateTime('d/m/Y')->placeholder('—')->sortable(),
            ])
            ->filters([TernaryFilter::make('publicado')->label('Publicado')])
            ->recordActions([EditAction::make()->iconButton()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->modalHeading('¿Borrar los artículos seleccionados?')->modalSubmitActionLabel('Sí, borrar')])]);
    }
}
