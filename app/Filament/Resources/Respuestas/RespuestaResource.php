<?php

namespace App\Filament\Resources\Respuestas;

use App\Filament\Resources\Respuestas\Pages\ListRespuestas;
use App\Models\ForoReporte;
use App\Models\Respuesta;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RespuestaResource extends Resource
{
    protected static ?string $model = Respuesta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|UnitEnum|null $navigationGroup = 'Foro';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'respuesta';

    protected static ?string $pluralModelLabel = 'respuestas del foro';

    protected static ?string $slug = 'foro/respuestas';

    public static function getTitleCasePluralModelLabel(): string
    {
        return 'Respuestas del foro';
    }

    public static function getNavigationLabel(): string
    {
        return 'Respuestas';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Respuesta::gestionablePor(auth()->user())->where('reportes', '>', 0)->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Respuestas reportadas por alumnos';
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
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['hilo.materia:id,nombre,slug', 'autor:id,name']))
            ->columns([
                TextColumn::make('cuerpo')->label('Respuesta')->limit(80)->tooltip(fn (Respuesta $record) => $record->cuerpo)->searchable(),
                TextColumn::make('hilo.titulo')->label('Pregunta')->limit(40),
                TextColumn::make('hilo.materia.nombre')->label('Materia'),
                TextColumn::make('autor.name')->label('Autor')->searchable(),
                TextColumn::make('reportes')->label('Reportes')->badge()->color(fn ($state) => $state > 0 ? 'danger' : 'gray')->sortable(),
                IconColumn::make('oculta')->label('Oculta')->boolean(),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                Filter::make('reportadas')->label('Solo reportadas')->query(fn (Builder $query) => $query->where('reportes', '>', 0)),
                TernaryFilter::make('oculta')->label('Ocultas'),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('ver')->label('Ver en el sitio')->icon('heroicon-o-arrow-top-right-on-square')
                        ->url(fn (Respuesta $record) => route('foro.hilo', [$record->hilo->materia->slug, $record->hilo]).'#respuesta-'.$record->id)->openUrlInNewTab(),
                    Action::make('ocultar')->label(fn (Respuesta $record) => $record->oculta ? 'Mostrar' : 'Ocultar')->icon('heroicon-o-eye-slash')
                        ->action(function (Respuesta $record) {
                            $record->update(['oculta' => ! $record->oculta, 'reportes' => 0]);
                            ForoReporte::where('tipo', 'respuesta')->where('objetivo_id', $record->id)->delete();

                            if ($record->oculta && $record->hilo->solucion_id === $record->id) {
                                $record->hilo->update(['solucion_id' => null, 'resuelto_en' => null]);
                            }

                            Notification::make()->title($record->oculta ? 'Respuesta oculta para los alumnos' : 'Respuesta visible de nuevo')->success()->send();
                        }),
                    Action::make('descartar')->label('Descartar reportes')->icon('heroicon-o-check')
                        ->visible(fn (Respuesta $record) => $record->reportes > 0)
                        ->requiresConfirmation()
                        ->action(function (Respuesta $record) {
                            $record->update(['reportes' => 0]);
                            ForoReporte::where('tipo', 'respuesta')->where('objetivo_id', $record->id)->delete();
                        }),
                    DeleteAction::make()->modalHeading('¿Borrar esta respuesta?')->modalSubmitActionLabel('Sí, borrar'),
                ]),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return ['index' => ListRespuestas::route('/')];
    }
}
