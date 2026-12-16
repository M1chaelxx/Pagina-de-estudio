<?php

namespace App\Notifications;

use App\Models\Respuesta;
use App\Notifications\Concerns\ConBajaDeAvisos;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class RespuestaEnForo extends Notification implements ShouldQueue
{
    use ConBajaDeAvisos, Queueable;

    public function __construct(public Respuesta $respuesta) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hilo = $this->respuesta->hilo;
        $enlace = EnlacesCorreo::url('foro.hilo', ['slug' => $hilo->materia->slug, 'hilo' => $hilo->id]).'#respuesta-'.$this->respuesta->id;

        return $this->cerrar((new MailMessage)
            ->subject('Te respondieron en el foro: '.Str::limit($hilo->titulo, 60))
            ->greeting('Hola, '.Correo::texto($notifiable->name))
            ->line('**'.Correo::texto($this->respuesta->autor->name).'** respondió tu pregunta «'.Correo::texto(Str::limit($hilo->titulo, 80)).'»:')
            ->line('> '.Correo::texto(Str::limit(str_replace(["\r", "\n"], ' ', $this->respuesta->cuerpo), 240)))
            ->action('Ver la respuesta', $enlace), $notifiable);
    }
}
