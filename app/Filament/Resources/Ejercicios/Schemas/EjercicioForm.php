<?php

namespace App\Filament\Resources\Ejercicios\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EjercicioForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos del ejercicio')->columns(2)->columnSpanFull()->schema([
                Select::make('leccion_id')
                    ->label('Lección')
                    ->relationship('leccion', 'titulo', fn (Builder $query) => $query->gestionablePor(auth()->user()))
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('titulo')->label('Título')->required()->maxLength(255),
                Select::make('dificultad')
                    ->label('Dificultad')
                    ->options(['facil' => 'Fácil', 'media' => 'Media', 'dificil' => 'Difícil'])
                    ->default('media')
                    ->required(),
                TextInput::make('orden')->label('Orden en la lección')->numeric()->integer()->minValue(0)->default(0)->required(),
                RichEditor::make('enunciado')
                    ->label('Enunciado')
                    ->helperText('Escribe el texto del ejercicio. Las imágenes y archivos se agregan abajo, en "Archivos del ejercicio".')
                    ->disableToolbarButtons(['attachFiles'])
                    ->columnSpanFull(),
                FileUpload::make('archivos')
                    ->label('Archivos del ejercicio (PDF, Word, imágenes)')
                    ->multiple()
                    ->reorderable()
                    ->disk('local')
                    ->directory('ejercicios')
                    ->visibility('private')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'image/png',
                        'image/jpeg',
                    ])
                    ->getUploadedFileNameForStorageUsing(fn (TemporaryUploadedFile $file) => Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'__'.Str::random(6).'.'.$file->getClientOriginalExtension())
                    ->maxSize(20480)
                    ->downloadable()
                    ->columnSpanFull(),
                Toggle::make('publicado')->label('Publicado (visible para los alumnos)')->inline(false),
            ]),
        ]);
    }
}
