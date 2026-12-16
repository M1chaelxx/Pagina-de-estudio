<?php

namespace App\Notifications;

use App\Models\Pago;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PagoAprobado extends Notification
{
    public function __construct(public Pago $pago, public bool $primero) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $suscripcion = $this->pago->suscripcion;
        $monto = '$'.number_format((float) $this->pago->monto, 0, ',', '.');

        $mensaje = (new MailMessage)
            ->subject($this->primero ? '¡Tu suscripción está activa!' : 'Recibimos tu pago')
            ->greeting('¡Hola, '.Correo::texto($notifiable->name).'!')
            ->line($this->primero
                ? '¡Gracias por suscribirte! Ya tienes acceso completo a todas las clases, ejercicios, documentos y al foro.'
                : 'Recibimos tu pago y tu acceso quedó renovado.')
            ->line("**Pago:** {$monto} · plan ".Correo::texto($suscripcion->plan->nombre).'');

        if ($suscripcion->acceso_hasta) {
            $mensaje->line('**Acceso asegurado hasta:** '.$suscripcion->acceso_hasta->translatedFormat('j \d\e F \d\e Y'));
        }

        return $mensaje
            ->action('Ir a mi panel', EnlacesCorreo::url('panel'))
            ->line('Puedes ver tu historial de pagos o cancelar cuando quieras desde «Mi suscripción».')
            ->salutation('Saludos, equipo de '.config('app.name'));
    }
}
