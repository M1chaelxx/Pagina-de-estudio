# Correos y avisos

## Qué correos envía el sitio

| Correo | Cuándo | ¿Se puede desactivar? |
|---|---|---|
| **Confirma tu correo** (también es la bienvenida) | Al crear la cuenta | No: sin confirmar no hay prueba gratis ni acceso |
| **Restablece tu contraseña** | Al pedirlo | No |
| **Tu suscripción está activa / Recibimos tu pago** | Cuando Mercado Pago aprueba un cobro | No |
| **No pudimos cobrar tu suscripción** | Cuando un cobro es rechazado | No |
| **Cancelaste tu suscripción** | Al cancelar | No |
| **Tu prueba gratis termina pronto** | 2 días antes de que termine (una sola vez) | Sí |
| **Nueva clase** | Al publicar una clase, si se deja marcado «Avisar a los alumnos por correo» en el formulario (una sola vez por clase) | Sí |
| **Te respondieron en el foro** | Cuando alguien responde tu pregunta | Sí |
| Mensaje de contacto | Llega a `ESTUDIO_EMAIL_CONTACTO` | — |

Los que se pueden desactivar llevan al pie un enlace «Dejar de recibir avisos». El alumno también lo cambia desde **Mi panel → Avisos por correo**.

## Confirmación del correo
- Quien se registra queda en «Revisa tu correo». Hasta confirmar no puede ver clases de pago, documentos ni el foro, ni suscribirse.
- La **prueba gratis empieza a contar desde que confirma** (7 días).
- Las cuentas que ya existían antes de esta función se marcaron como confirmadas. Las cuentas creadas desde el panel de administración también.
- El enlace vence a los 3 días y se puede reenviar (3 veces por minuto como máximo).

## Probar en tu computadora
Con `MAIL_MAILER=log` (lo normal en desarrollo) **los correos no salen**: se escriben en `storage/logs/laravel.log`. Abre ese archivo, busca el último correo y copia el enlace del botón en tu navegador.

Para que los avisos se envíen al instante en tu computadora, en el `.env` deja:
```
QUEUE_CONNECTION=sync
```
Y comprueba que `APP_URL` sea **exactamente** la dirección con la que abres el sitio (por ejemplo `https://pagina-de-estudio.test`). Los enlaces de los correos se arman con ese valor.

Para probar el recordatorio de fin de prueba:
```
php artisan estudio:enviar-avisos
```

## Enviar correos de verdad (servidor)
1. Elige un servicio de envío con SMTP (por ejemplo Brevo, Resend, Mailgun o Amazon SES). Revisa sus límites gratuitos vigentes: cambian.
2. Con tu dominio ya comprado, el servicio te pide agregar en el DNS unos registros **SPF, DKIM y DMARC**. Sin ellos los correos caen en spam.
3. En el `.env` del servidor:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.tu-servicio.com
   MAIL_PORT=587
   MAIL_USERNAME=...
   MAIL_PASSWORD=...
   MAIL_SCHEME=null
   MAIL_FROM_ADDRESS="no-responder@tudominio.com.ar"
   MAIL_FROM_NAME="${APP_NAME}"
   ```
   (La contraseña va solo en el `.env`, nunca en el chat ni en el repositorio.)
4. Comprueba la configuración:
   ```
   php artisan estudio:probar-correo tu@correo.com
   ```

## Cola y programador (servidor)
- Los avisos masivos (nueva clase, foro, fin de prueba) usan una **cola**. En el servidor: `QUEUE_CONNECTION=database` y un proceso `php artisan queue:work` siempre activo (con Supervisor). Esto se arma en la Etapa 11.
- El recordatorio de fin de prueba y la sincronización con Mercado Pago necesitan el **programador**: una tarea que ejecute `php artisan schedule:run` cada minuto.
- Los correos de cuenta y de pagos se envían al instante, sin cola.

## Seguridad de los enlaces
Todos los enlaces de los correos se construyen con `APP_URL`, nunca con la dirección que llegó en la petición. Así nadie puede fabricar un correo de «restablecer contraseña» que apunte a otro sitio. Los enlaces de confirmar y de baja van firmados.
