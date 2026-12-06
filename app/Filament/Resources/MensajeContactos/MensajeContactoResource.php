<?php

namespace App\Filament\Resources\MensajeContactos;

use App\Filament\Resources\MensajeContactos\Pages\ListMensajeContactos;
use App\Filament\Resources\MensajeContactos\Pages\ViewMensajeContacto;
use App\Filament\Resources\MensajeContactos\Schemas\MensajeContactoInfolist;
use App\Filament\Resources\MensajeContactos\Tables\MensajeContactosTable;
use App\Models\MensajeContacto;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class MensajeContactoResource extends Resource
{
    protected static ?string $model = MensajeContacto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = 'Sitio';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'mensajes';

    protected static ?string $modelLabel = 'mensaje';

    protected static ?string $pluralModelLabel = 'mensajes de contacto';

    public static function getNavigationLabel(): string
    {
        return 'Mensajes de contacto';
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return 'Mensajes de contacto';
    }

    public static function getTitleCaseModelLabel(): string
    {
        return 'Mensaje';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasRole('admin') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $sinLeer = MensajeContacto::where('leido', false)->count();

        return $sinLeer ? (string) $sinLeer : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return MensajeContactoInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MensajeContactosTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMensajeContactos::route('/'),
            'view' => ViewMensajeContacto::route('/{record}'),
        ];
    }
}
