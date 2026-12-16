<?php

namespace App\Notifications\Concerns;

use App\Support\EnlacesCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\HtmlString;

/** Para los correos que no son imprescindibles: agrega el enlace para dejar de recibirlos. */
trait ConBajaDeAvisos
{
    protected function cerrar(MailMessage $mensaje, object $notifiable): MailMessage
    {
        $nombre = e(config('app.name'));
        $baja = e(EnlacesCorreo::bajaDeAvisos($notifiable->getKey()));

        return $mensaje->salutation(new HtmlString(
            "Saludos, equipo de {$nombre}\n\n<br><br>"
            ."<span style=\"font-size:12px;color:#94a3b8;\">Recibes este aviso porque tienes una cuenta en {$nombre}. "
            ."<a href=\"{$baja}\" style=\"color:#94a3b8;\">Dejar de recibir avisos</a>.</span>"
        ));
    }
}
