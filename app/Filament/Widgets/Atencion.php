<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Documentos\DocumentoResource;
use App\Filament\Resources\Hilos\HiloResource;
use App\Filament\Resources\Leccions\LeccionResource;
use App\Filament\Resources\MensajeContactos\MensajeContactoResource;
use App\Filament\Resources\Respuestas\RespuestaResource;
use App\Filament\Resources\Suscripcions\SuscripcionResource;
use App\Models\Documento;
use App\Models\Hilo;
use App\Models\Leccion;
use App\Models\MensajeContacto;
use App\Models\Respuesta;
use App\Models\Suscripcion;
use Filament\Widgets\Widget;

/** Lista de lo que pide una acción de quien administra: solo muestra lo que hay para hacer. */
class Atencion extends Widget
{
    protected static ?int $sort = 1;

    protected string $view = 'filament.widgets.atencion';

    protected int|string|array $columnSpan = 'full';

    protected static function filtro(string $nombre): array
    {
        return ['filters' => [$nombre => ['isActive' => true]]];
    }

    protected function getViewData(): array
    {
        $u = auth()->user();
        $admin = $u->hasRole('admin');
        $items = [];
        $agregar = function (int $cantidad, string $singular, string $plural, string $icono, string $color, string $url) use (&$items) {
            if ($cantidad > 0) {
                $items[] = ['texto' => $cantidad.' '.($cantidad === 1 ? $singular : $plural), 'icono' => $icono, 'color' => $color, 'url' => $url];
            }
        };

        $agregar(Hilo::gestionablePor($u)->where('reportes', '>', 0)->count(), 'pregunta del foro reportada', 'preguntas del foro reportadas', 'heroicon-o-flag', 'danger', HiloResource::getUrl('index', self::filtro('reportadas')));
        $agregar(Respuesta::gestionablePor($u)->where('reportes', '>', 0)->count(), 'respuesta del foro reportada', 'respuestas del foro reportadas', 'heroicon-o-flag', 'danger', RespuestaResource::getUrl('index', self::filtro('reportadas')));
        $agregar(Hilo::gestionablePor($u)->where('oculto', false)->whereDoesntHave('respuestas')->count(), 'pregunta sin responder', 'preguntas sin responder', 'heroicon-o-chat-bubble-left-right', 'warning', HiloResource::getUrl('index', self::filtro('sin_respuestas')));

        if ($admin) {
            $agregar(Suscripcion::where('estado', 'activa')->where('acceso_hasta', '<', now()->subDays((int) config('estudio.dias_de_gracia', 2)))->count(), 'suscripción con el pago vencido', 'suscripciones con el pago vencido', 'heroicon-o-exclamation-triangle', 'danger', SuscripcionResource::getUrl('index', self::filtro('vencidas')));
            $agregar(MensajeContacto::where('leido', false)->count(), 'mensaje de contacto sin leer', 'mensajes de contacto sin leer', 'heroicon-o-envelope', 'warning', MensajeContactoResource::getUrl('index'));
        }

        $agregar(Leccion::gestionablePor($u)->where('publicada', true)->sinVideo()->count(), 'lección publicada sin video', 'lecciones publicadas sin video', 'heroicon-o-video-camera-slash', 'gray', LeccionResource::getUrl('index', self::filtro('sin_video')));
        $agregar(Documento::gestionablePor($u)->where('con_marca_agua', true)->where('marca_agua_ok', false)->count(), 'PDF que no se pudo estampar', 'PDF que no se pudieron estampar', 'heroicon-o-document-minus', 'warning', DocumentoResource::getUrl('index', self::filtro('sin_estampar')));

        return ['items' => $items];
    }
}
