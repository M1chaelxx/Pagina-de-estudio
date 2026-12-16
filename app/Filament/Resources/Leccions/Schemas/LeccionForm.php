<?php

namespace App\Filament\Resources\Leccions\Schemas;

use App\Filament\Forms\Components\SubidaDeVideo;
use App\Models\Leccion;
use App\Services\AvisoNuevaClase;
use App\Support\VideoStream;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class LeccionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos de la lección')->columns(2)->columnSpanFull()->schema([
                Select::make('materia_id')
                    ->label('Materia')
                    ->relationship('materia', 'nombre', fn (Builder $query) => $query->gestionablePor(auth()->user()))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('titulo')->label('Título')->required()->maxLength(255),
                Textarea::make('descripcion')->label('Descripción')->rows(3)->columnSpanFull(),
                TextInput::make('orden')->label('Número de orden en la materia')->numeric()->integer()->minValue(0)->default(0)->required(),
                TextInput::make('duracion_minutos')->label('Duración (minutos)')->numeric()->minValue(1),
                SubidaDeVideo::make('video_archivo')->label('Video de la clase')->columnSpanFull(),
                Hidden::make('video_nombre'),
                Hidden::make('video_tamano'),
                Toggle::make('es_gratis')->label('Clase gratuita de muestra')->inline(false),
                Toggle::make('publicada')->label('Publicada (visible para los alumnos)')->inline(false)->live(),
                Toggle::make('avisar_alumnos')
                    ->label(fn () => 'Avisar por correo a '.AvisoNuevaClase::destinatarios().' alumnos')
                    ->helperText(fn (Get $get) => 'Se envía una sola vez, ahora, al guardar.'.(blank($get('video_archivo')) && blank($get('video_id')) ? ' Ojo: esta clase todavía no tiene video.' : ''))
                    ->default(false)
                    ->dehydrated(false)
                    ->live()
                    ->visible(fn (Get $get, ?Leccion $record) => (bool) $get('publicada') && $record?->aviso_enviado_en === null)
                    ->columnSpanFull()
                    ->inline(false),
            ]),
            Section::make('Video de Cloudflare Stream (avanzado, opcional)')->columnSpanFull()->collapsed()->visible(fn () => auth()->user()?->hasRole('admin'))->schema([
                TextInput::make('video_id')
                    ->label('ID del video (Cloudflare Stream)')
                    ->helperText('Sube el video en Cloudflare → Stream (con "Require signed URLs" activado), copia su ID de 32 caracteres y pégalo aquí. Puedes dejarlo vacío.')
                    ->placeholder('ej.: 5d5bc37ffcf54c9b82e996823bffbb81')
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if (filled($value) && ! VideoStream::idValido($value)) {
                            $fail('El ID del video debe tener 32 letras y números (cópialo desde Cloudflare Stream).');
                        }
                    })
                    ->maxLength(64)
                    ->columnSpanFull(),
            ]),
        ]);
    }
}
