<?php

namespace App\Notifications;

use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Confirmar el correo (hace también de bienvenida). Se envía al momento, sin cola. */
class VerificarCorreo extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $enlace = EnlacesCorreo::firmado('verification.verify', [
            'id' => $notifiable->getKey(),
            'hash' => sha1($notifiable->getEmailForVerification()),
        ], now()->addDays(3));

        $dias = (int) config('estudio.dias_de_prueba', 7);

        return (new MailMessage)
            ->subject('Confirma tu correo y empieza tu prueba gratis')
            ->greeting('¡Hola, '.Correo::texto($notifiable->name).'!')
            ->line('Gracias por crear tu cuenta en '.config('app.name').'.')
            ->line("Confirma tu correo para activar tus **{$dias} días de prueba gratis** con todas las clases, ejercicios y documentos.")
            ->action('Confirmar mi correo', $enlace)
            ->line('El enlace sirve por 3 días. Si no creaste esta cuenta, puedes ignorar este mensaje.')
            ->salutation('Saludos, equipo de '.config('app.name'));
    }
}
