<?php

namespace App\Notifications;

use App\Models\Suscripcion;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SuscripcionCancelada extends Notification
{
    public function __construct(public Suscripcion $suscripcion) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hasta = $this->suscripcion->acceso_hasta;
        $conAcceso = $hasta && $hasta->isFuture();

        return (new MailMessage)
            ->subject('Cancelaste tu suscripción')
            ->greeting('Hola, '.Correo::texto($notifiable->name))
            ->line('Tu suscripción quedó cancelada y no se te volverá a cobrar.')
            ->line($conAcceso
                ? '**Mantienes el acceso completo hasta el '.$hasta->translatedFormat('j \d\e F \d\e Y').'.**'
                : 'Tu acceso a las clases de pago terminó.')
            ->line('Si fue un error o quieres volver, puedes suscribirte de nuevo cuando quieras.')
            ->action('Ver mi suscripción', EnlacesCorreo::url('suscripcion'))
            ->salutation('Saludos, equipo de '.config('app.name'));
    }
}
