<?php

namespace App\Filament\Widgets;

use App\Models\Hilo;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PreguntasPendientes extends TableWidget
{
    protected static ?int $sort = 7;

    protected static ?string $heading = 'Preguntas del foro sin responder';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Hilo::gestionablePor(auth()->user())->where('oculto', false)->whereDoesntHave('respuestas')->with(['materia:id,nombre,slug', 'autor:id,name'])->latest('id'))
            ->columns([
                TextColumn::make('titulo')->label('Pregunta')->limit(70),
                TextColumn::make('materia.nombre')->label('Materia'),
                TextColumn::make('autor.name')->label('Alumno'),
                TextColumn::make('created_at')->label('Hace')->since(),
            ])
            ->recordActions([
                Action::make('responder')->label('Responder')->icon('heroicon-o-chat-bubble-left-right')
                    ->url(fn (Hilo $record) => route('foro.hilo', [$record->materia->slug, $record]))->openUrlInNewTab(),
            ])
            ->paginated([5])
            ->emptyStateHeading('Todo respondido')
            ->emptyStateDescription('No hay preguntas esperando respuesta.')
            ->emptyStateIcon('heroicon-o-check-circle');
    }
}
