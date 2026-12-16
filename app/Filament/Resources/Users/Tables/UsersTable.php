<?php

namespace App\Filament\Resources\Users\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('email')->label('Correo')->searchable(),
                TextColumn::make('roles.name')->label('Rol')->badge()
                    ->formatStateUsing(fn (string $state) => ['admin' => 'Administración', 'profesor' => 'Profesor', 'alumno' => 'Alumno'][$state] ?? $state)
                    ->color(fn (string $state) => ['admin' => 'danger', 'profesor' => 'warning', 'alumno' => 'info'][$state] ?? 'gray'),
                IconColumn::make('foro_silenciado')->label('Silenciado en el foro')->boolean()->trueIcon('heroicon-o-speaker-x-mark')->falseIcon('heroicon-o-minus')->trueColor('danger')->falseColor('gray'),
                TextColumn::make('created_at')->label('Registro')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('roles')->label('Rol')->relationship('roles', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
