<?php

namespace App\Filament\Resources\Documentos\Tables;

use App\Models\Documento;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

class DocumentosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('titulo')->label('Título')->searchable(),
                TextColumn::make('materia.nombre')->label('Materia')->sortable(),
                TextColumn::make('nombre_original')->label('Archivo')->placeholder('—'),
                TextColumn::make('tamano')
                    ->label('Tamaño')
                    ->formatStateUsing(fn ($state) => $state ? Number::fileSize($state) : '—'),
                IconColumn::make('publicado')->label('Publicado')->boolean(),
                TextColumn::make('created_at')->label('Subido')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('materia_id')->label('Materia')->relationship('materia', 'nombre'),
            ])
            ->recordActions([
                Action::make('descargar')
                    ->label('Descargar')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn (Documento $record) => Storage::disk('local')->download(
                        $record->archivo,
                        $record->nombre_original ?? basename($record->archivo),
                    )),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
