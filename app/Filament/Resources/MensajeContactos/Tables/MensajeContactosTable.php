<?php

namespace App\Filament\Resources\MensajeContactos\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MensajeContactosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('leido')->label('Leído')->boolean(),
                TextColumn::make('nombre')->label('Nombre')->searchable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('mensaje')->label('Mensaje')->limit(60)->toggleable(isToggledHiddenByDefault: false),
                TextColumn::make('created_at')->label('Recibido')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('leido')->label('Leído'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('responder')->label('Responder')->icon('heroicon-o-envelope')
                    ->url(fn ($record) => 'mailto:'.$record->email.'?subject='.rawurlencode('Re: tu mensaje en '.config('app.name')))
                    ->openUrlInNewTab(),
                Action::make('no_leido')->label('Marcar como no leído')->icon('heroicon-o-envelope-open')
                    ->visible(fn ($record) => $record->leido)
                    ->action(fn ($record) => $record->update(['leido' => false])),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()->modalHeading('¿Borrar los mensajes seleccionados?')->modalSubmitActionLabel('Sí, borrar')])]);
    }
}
