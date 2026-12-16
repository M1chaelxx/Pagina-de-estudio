<?php

namespace App\Filament\Resources\Hilos;

use App\Filament\Resources\Hilos\Pages\ListHilos;
use App\Models\ForoReporte;
use App\Models\Hilo;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Moderación de las preguntas del foro (las respuestas se moderan en su propia pantalla o desde el sitio). */
class HiloResource extends Resource
{
    protected static ?string $model = Hilo::class;

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Foro';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'pregunta';

    protected static ?string $pluralModelLabel = 'preguntas del foro';

    protected static ?string $slug = 'foro/preguntas';

    public static function getTitleCasePluralModelLabel(): string
    {
        return 'Preguntas del foro';
    }

    public static function getNavigationLabel(): string
    {
        return 'Preguntas';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Hilo::gestionablePor(auth()->user())->where('reportes', '>', 0)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Preguntas reportadas por alumnos';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->gestionablePor(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('ultima_actividad_en', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['materia:id,nombre,slug', 'autor:id,name'])->withCount('respuestas'))
            ->columns([
                TextColumn::make('titulo')->label('Pregunta')->searchable()->limit(60)->tooltip(fn (Hilo $record) => $record->titulo),
                TextColumn::make('materia.nombre')->label('Materia')->sortable(),
                TextColumn::make('autor.name')->label('Autor')->searchable(),
                TextColumn::make('respuestas_count')->label('Resp.')->sortable(),
                TextColumn::make('estado')->label('Estado')->badge()
                    ->state(fn (Hilo $record) => array_values(array_filter([
                        ! $record->oculto && ! $record->fijado && ! $record->cerrado && ! $record->estaResuelto() ? 'Abierta' : null,
                        $record->oculto ? 'Oculta' : null,
                        $record->fijado ? 'Fijada' : null,
                        $record->cerrado ? 'Cerrada' : null,
                        $record->estaResuelto() ? 'Resuelta' : null,
                    ])))
                    ->color(fn (string $state) => ['Oculta' => 'danger', 'Fijada' => 'warning', 'Cerrada' => 'gray', 'Resuelta' => 'success'][$state] ?? 'gray'),
                TextColumn::make('reportes')->label('Reportes')->badge()->color(fn ($state) => $state > 0 ? 'danger' : 'gray')->sortable(),
                TextColumn::make('created_at')->label('Creada')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('materia_id')->label('Materia')->relationship('materia', 'nombre', fn (Builder $query) => $query->gestionablePor(auth()->user())),
                Filter::make('reportadas')->label('Solo reportadas')->query(fn (Builder $query) => $query->where('reportes', '>', 0)),
                Filter::make('sin_respuestas')->label('Sin responder')->query(fn (Builder $query) => $query->whereDoesntHave('respuestas')),
                TernaryFilter::make('oculto')->label('Ocultas'),
                TernaryFilter::make('cerrado')->label('Cerradas'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('ver')->label('Ver en el sitio')->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Hilo $record) => route('foro.hilo', [$record->materia->slug, $record]))->openUrlInNewTab(),
                    Action::make('fijar')->label(fn (Hilo $record) => $record->fijado ? 'Desfijar' : 'Fijar')->icon('heroicon-o-bookmark')
                        ->action(function (Hilo $record) {
                            $record->update(['fijado' => ! $record->fijado]);
                            Notification::make()->title($record->fijado ? 'Pregunta fijada arriba del foro' : 'Pregunta desfijada')->success()->send();
                        }),
                    Action::make('cerrar')->label(fn (Hilo $record) => $record->cerrado ? 'Reabrir' : 'Cerrar')->icon('heroicon-o-lock-closed')
                        ->action(function (Hilo $record) {
                            $record->update(['cerrado' => ! $record->cerrado]);
                            Notification::make()->title($record->cerrado ? 'Pregunta cerrada: ya no admite respuestas' : 'Pregunta reabierta')->success()->send();
                        }),
                    Action::make('ocultar')->label(fn (Hilo $record) => $record->oculto ? 'Mostrar' : 'Ocultar')->icon('heroicon-o-eye-slash')
                        ->action(function (Hilo $record) {
                            $record->update(['oculto' => ! $record->oculto, 'reportes' => 0]);
                            ForoReporte::where('tipo', 'hilo')->where('objetivo_id', $record->id)->delete();
                            Notification::make()->title($record->oculto ? 'Pregunta oculta para los alumnos' : 'Pregunta visible de nuevo')->success()->send();
                        }),
                    Action::make('descartar')->label('Descartar reportes')->icon('heroicon-o-check')
                        ->visible(fn (Hilo $record) => $record->reportes > 0)
                        ->requiresConfirmation()
                        ->action(function (Hilo $record) {
                            $record->update(['reportes' => 0]);
                            ForoReporte::where('tipo', 'hilo')->where('objetivo_id', $record->id)->delete();
                        }),
                    DeleteAction::make()
                        ->modalHeading('¿Borrar esta pregunta?')
                        ->modalDescription(fn (Hilo $record) => 'Se borrarán también sus '.$record->respuestas()->count().' respuestas. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, borrar'),
                ]),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListHilos::route('/')];
    }
}
