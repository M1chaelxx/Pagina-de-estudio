<?php

namespace App\Filament\Resources\Suscripcions\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SuscripcionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Alumno')->searchable(),
                TextColumn::make('plan.nombre')->label('Plan'),
                TextColumn::make('estado')->label('Estado')->badge()
                    ->color(fn (string $state) => ['activa' => 'success', 'pendiente' => 'warning', 'pausada' => 'gray', 'cancelada' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('pago')->label('Pago')->badge()
                    ->state(fn ($record) => match (true) {
                        $record->estado === 'cancelada' => 'Cancelada',
                        $record->estado === 'activa' && ! $record->daAcceso() => 'Vencido',
                        $record->estado === 'activa' => 'Al día',
                        default => '—',
                    })
                    ->color(fn (string $state) => ['Al día' => 'success', 'Vencido' => 'danger', 'Cancelada' => 'gray'][$state] ?? 'gray'),
                TextColumn::make('acceso_hasta')->label('Acceso hasta')->dateTime('d/m/Y')->placeholder('—')->sortable(),
                TextColumn::make('proximo_cobro')->label('Próximo cobro')->dateTime('d/m/Y')->placeholder('—'),
                TextColumn::make('created_at')->label('Alta')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                Filter::make('vencidas')->label('Con el pago vencido')->query(fn (Builder $query) => $query->where('estado', 'activa')->where('acceso_hasta', '<', now()->subDays((int) config('estudio.dias_de_gracia', 2)))),
                SelectFilter::make('estado')->options(['activa' => 'Activa', 'pendiente' => 'Pendiente', 'pausada' => 'Pausada', 'cancelada' => 'Cancelada']),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
