<?php

namespace App\Filament\Resources\Articulos\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ArticuloForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Artículo')->columns(2)->columnSpanFull()->schema([
                TextInput::make('titulo')
                    ->label('Título')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state) {
                        if (blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->label('Dirección web')->required()->maxLength(255)->unique(ignoreRecord: true),
                TextInput::make('categoria')->label('Categoría')->placeholder('Ej.: Técnicas de estudio')->maxLength(100),
                DateTimePicker::make('publicado_en')
                    ->label('Fecha de publicación')
                    ->helperText('Si queda vacía, se publica en cuanto actives "Publicado".'),
                Textarea::make('extracto')->label('Resumen corto (aparece en el listado)')->rows(2)->maxLength(300)->columnSpanFull(),
                RichEditor::make('contenido')
                    ->label('Contenido')
                    ->disableToolbarButtons(['attachFiles'])
                    ->columnSpanFull(),
                Toggle::make('publicado')->label('Publicado (visible en el sitio)')->inline(false),
            ]),
        ]);
    }
}
