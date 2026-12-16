<?php

namespace App\Filament\Resources\Ejercicios;

use App\Filament\Resources\Ejercicios\Pages\CreateEjercicio;
use App\Filament\Resources\Ejercicios\Pages\EditEjercicio;
use App\Filament\Resources\Ejercicios\Pages\ListEjercicios;
use App\Filament\Resources\Ejercicios\Schemas\EjercicioForm;
use App\Filament\Resources\Ejercicios\Tables\EjerciciosTable;
use App\Models\Ejercicio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class EjercicioResource extends Resource
{
    protected static ?string $model = Ejercicio::class;

    protected static ?string $recordTitleAttribute = 'titulo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Contenido';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'ejercicio';

    protected static ?string $pluralModelLabel = 'ejercicios';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->gestionablePor(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return EjercicioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EjerciciosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEjercicios::route('/'),
            'create' => CreateEjercicio::route('/create'),
            'edit' => EditEjercicio::route('/{record}/edit'),
        ];
    }
}
