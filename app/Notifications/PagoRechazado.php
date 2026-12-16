<?php

namespace App\Notifications;

use App\Models\Pago;
use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PagoRechazado extends Notification
{
    public function __construct(public Pago $pago) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $monto = '$'.number_format((float) $this->pago->monto, 0, ',', '.');

        return (new MailMessage)
            ->subject('No pudimos cobrar tu suscripción')
            ->greeting('Hola, '.Correo::texto($notifiable->name))
            ->line("Intentamos cobrar tu suscripción ({$monto}) y el pago no se pudo completar.")
            ->line('Suele pasar por falta de fondos, una tarjeta vencida o un límite de la tarjeta. Mercado Pago vuelve a intentarlo, pero conviene revisar tu medio de pago para no perder el acceso.')
            ->action('Revisar mi suscripción', EnlacesCorreo::url('suscripcion'))
            ->line('Si ya lo resolviste, ignora este mensaje.')
            ->salutation('Saludos, equipo de '.config('app.name'));
    }
}
