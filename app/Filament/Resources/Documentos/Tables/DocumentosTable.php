<?php

namespace App\Filament\Resources\Documentos\Tables;

use App\Models\Documento;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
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
                TextColumn::make('nombre_original')->label('Archivo')->placeholder('—')->limit(28)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tamano')
                    ->label('Tamaño')
                    ->formatStateUsing(fn ($state) => $state ? Number::fileSize($state) : '—'),
                TextColumn::make('marca_agua')
                    ->label('Marca de agua')
                    ->state(fn (Documento $r) => match (true) {
                        ! $r->esPdf() => 'No aplica',
                        ! $r->con_marca_agua => 'Sin marca',
                        $r->marca_agua_ok === false => 'No se pudo estampar',
                        default => 'Con marca',
                    })
                    ->badge()
                    ->tooltip(fn (Documento $r) => $r->esPdf() && $r->con_marca_agua && $r->marca_agua_ok === false
                        ? 'No se pudo estampar este PDF (suele pasar si tiene contraseña o está dañado). Se entrega SIN marca de agua. Quítale la protección y súbelo de nuevo.'
                        : null)
                    ->color(fn (string $state) => match ($state) {
                        'Con marca' => 'success',
                        'No se pudo estampar' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('publicado')->label('Publicado')->boolean(),
                TextColumn::make('created_at')->label('Subido')->dateTime('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('materia_id')->label('Materia')->relationship('materia', 'nombre'),
                Filter::make('sin_estampar')->label('PDF que no se pudo estampar')->query(fn (Builder $query) => $query->where('con_marca_agua', true)->where('marca_agua_ok', false)),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('descargar')
                        ->label('Descargar')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->url(fn (Documento $record) => route('documentos.descargar', $record))
                        ->openUrlInNewTab(),
                    EditAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalHeading('¿Borrar los documentos seleccionados?')
                        ->modalDescription('Los alumnos dejarán de poder descargarlos. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, borrar'),
                ]),
            ]);
    }
}
