<?php

namespace App\Filament\Resources\Plans\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('orden')
            ->columns([
                TextColumn::make('nombre')->label('Plan')->searchable(),
                TextColumn::make('precio')->label('Precio')->formatStateUsing(fn ($state) => '$'.number_format($state, 0, ',', '.')),
                TextColumn::make('meses')->label('Se cobra cada')->formatStateUsing(fn ($state) => match ((int) $state) {1 => 'mes', 12 => 'año', default => "{$state} meses"}),
                TextColumn::make('suscripciones_count')->label('Suscripciones')->counts('suscripciones'),
                IconColumn::make('activo')->label('Disponible')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
