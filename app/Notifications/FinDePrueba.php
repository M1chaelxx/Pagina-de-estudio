<?php

namespace App\Notifications;

use App\Notifications\Concerns\ConBajaDeAvisos;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FinDePrueba extends Notification implements ShouldQueue
{
    use ConBajaDeAvisos, Queueable;

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hasta = $notifiable->trial_hasta;

        return $this->cerrar((new MailMessage)
            ->subject('Tu prueba gratis termina pronto')
            ->greeting('Hola, '.Correo::texto($notifiable->name))
            ->line('Tu prueba gratuita termina el **'.$hasta->translatedFormat('j \d\e F').'**.')
            ->line('Para seguir con todas las clases, ejercicios, documentos y el foro, elige un plan. Puedes cancelar cuando quieras.')
            ->action('Ver planes', EnlacesCorreo::url('suscripcion')), $notifiable);
    }
}
