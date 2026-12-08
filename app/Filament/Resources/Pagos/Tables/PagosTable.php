<?php

namespace App\Filament\Resources\Pagos\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('pagado_en', 'desc')
            ->columns([
                TextColumn::make('suscripcion.user.name')->label('Alumno')->searchable(),
                TextColumn::make('suscripcion.plan.nombre')->label('Plan'),
                TextColumn::make('monto')->label('Monto')->formatStateUsing(fn ($state) => '$'.number_format($state, 0, ',', '.')),
                TextColumn::make('estado')->label('Estado')->badge()
                    ->color(fn (string $state) => ['aprobado' => 'success', 'pendiente' => 'warning', 'rechazado' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('mp_pago_id')->label('ID del pago en Mercado Pago')->placeholder('—')->copyable(),
                TextColumn::make('pagado_en')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('estado')->options(['aprobado' => 'Aprobado', 'pendiente' => 'Pendiente', 'rechazado' => 'Rechazado']),
            ]);
    }
}
