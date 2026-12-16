<?php

namespace App\Filament\Widgets;

use App\Models\Pago;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class UltimosPagos extends TableWidget
{
    protected static ?int $sort = 8;

    protected static ?string $heading = 'Últimos pagos';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Pago::with('suscripcion.user')->latest('pagado_en')->latest('id'))
            ->columns([
                TextColumn::make('suscripcion.user.name')->label('Alumno'),
                TextColumn::make('monto')->label('Monto')->formatStateUsing(fn ($state) => '$'.number_format((float) $state, 0, ',', '.')),
                TextColumn::make('estado')->label('Estado')->badge()
                    ->color(fn (string $state) => ['aprobado' => 'success', 'rechazado' => 'danger'][$state] ?? 'warning')
                    ->formatStateUsing(fn (string $state) => ucfirst($state)),
                TextColumn::make('pagado_en')->label('Fecha')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->paginated([5])
            ->emptyStateHeading('Todavía no hay pagos')
            ->emptyStateDescription('Cuando un alumno se suscriba y pague, aparecerá acá.')
            ->emptyStateIcon('heroicon-o-banknotes');
    }
}
