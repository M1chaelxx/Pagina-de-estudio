<?php

namespace App\Filament\Forms\Components;

use App\Models\Leccion;
use App\Services\SubidaDeVideos;
use Closure;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Campo del panel para subir el video de una clase. El navegador envía el archivo directo a R2
 * (o al servidor si los archivos son locales); el estado del campo es la clave del archivo.
 */
class SubidaDeVideo extends Field
{
    protected string $view = 'filament.forms.subida-de-video';

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(fn (?Leccion $record) => function (string $attribute, $value, Closure $fail) use ($record) {
            if (blank($value)) {
                return;
            }

            // Sin cambios respecto de lo ya guardado: no hace falta volver a comprobar el archivo.
            if ($record && $record->video_archivo === $value) {
                return;
            }

            $usadoEnOtra = Leccion::where('video_archivo', $value)->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists();

            if ($usadoEnOtra || ! app(SubidaDeVideos::class)->existe($value)) {
                $fail('El video no se subió correctamente. Vuelve a subirlo.');
            }
        });
    }

    public function getNombreVideo(): ?string
    {
        return $this->evaluate(fn (Get $get) => $get('video_nombre'));
    }

    public function getTamanoVideo(): ?int
    {
        $tamano = $this->evaluate(fn (Get $get) => $get('video_tamano'));

        return filled($tamano) ? (int) $tamano : null;
    }

    /** Datos que necesita el script del navegador. */
    public function configuracionDeSubida(): array
    {
        $base = $this->getContainer()->getStatePath();

        return [
            'rutaClave' => $this->getStatePath(),
            'rutaNombre' => $base.'.video_nombre',
            'rutaTamano' => $base.'.video_tamano',
            'urls' => [
                'iniciar' => route('videos.subida.iniciar', absolute: false),
                'parte' => route('videos.subida.parte', absolute: false),
                'completar' => route('videos.subida.completar', absolute: false),
                'abortar' => route('videos.subida.abortar', absolute: false),
                'servidor' => route('videos.subida.servidor', absolute: false),
            ],
            'tamanoMaximo' => (int) config('estudio.video.tamano_maximo'),
        ];
    }
}
