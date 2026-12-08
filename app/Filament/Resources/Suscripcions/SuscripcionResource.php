<?php

namespace App\Filament\Resources\Suscripcions;

use App\Filament\Resources\Suscripcions\Pages\ListSuscripcions;
use App\Filament\Resources\Suscripcions\Pages\ViewSuscripcion;
use App\Filament\Resources\Suscripcions\Schemas\SuscripcionInfolist;
use App\Filament\Resources\Suscripcions\Tables\SuscripcionsTable;
use App\Models\Suscripcion;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SuscripcionResource extends Resource
{
    protected static ?string $model = Suscripcion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Cobros';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'suscripciones';

    protected static ?string $modelLabel = 'suscripción';

    protected static ?string $pluralModelLabel = 'suscripciones';

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return SuscripcionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SuscripcionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSuscripcions::route('/'),
            'view' => ViewSuscripcion::route('/{record}'),
        ];
    }
}
