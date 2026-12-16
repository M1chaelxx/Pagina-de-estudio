<?php

namespace App\Notifications;

use App\Models\Leccion;
use App\Notifications\Concerns\ConBajaDeAvisos;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NuevaClase extends Notification implements ShouldQueue
{
    use ConBajaDeAvisos, Queueable;

    public function __construct(public Leccion $leccion) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $materia = $this->leccion->materia;

        return $this->cerrar((new MailMessage)
            ->subject('Nueva clase en '.$materia->nombre.': '.$this->leccion->titulo)
            ->greeting('Hola, '.Correo::texto($notifiable->name))
            ->line('Se publicó una clase nueva en **'.Correo::texto($materia->nombre).'**:')
            ->line('**'.Correo::texto($this->leccion->titulo).'**')
            ->when(filled($this->leccion->descripcion), fn (MailMessage $m) => $m->line(Correo::texto(Str::limit($this->leccion->descripcion, 200))))
            ->action('Ver la clase', EnlacesCorreo::url('lecciones.show', ['slug' => $materia->slug, 'leccion' => $this->leccion->id])), $notifiable);
    }
}
