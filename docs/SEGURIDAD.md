# Seguridad

## Qué protege hoy el sitio
- **Permisos:** el contenido de pago (clases, ejercicios, documentos, videos y foro) solo lo ve quien tiene acceso: prueba vigente con correo confirmado, suscripción, cortesía o equipo. Hay pruebas automáticas que revisan 11 tipos de usuario contra cada pieza de contenido.
- **Enlaces de correo:** siempre salen de `APP_URL`, nunca de la dirección de la petición. Confirmar correo y baja de avisos van firmados.
- **Dirección del sitio:** en producción solo se atiende con la dirección de `APP_URL` (más las de `ESTUDIO_HOSTS_EXTRA`). Cualquier otra recibe un error 400.
- **Ingreso:** máximo 5 intentos fallidos por correo y conexión (y 6 por minuto por conexión). El mensaje de error no dice si el correo existe.
- **Recuperar contraseña:** responde igual exista o no el correo.
- **Captcha (Turnstile):** en registro, contacto y recuperar contraseña, si pones las claves en el `.env`.
- **Cabeceras de seguridad** en todas las respuestas (no permite que otro sitio meta el tuyo en un marco, evita que el navegador adivine tipos de archivo, limita lo que reciben los enlaces salientes; HSTS en producción con HTTPS).
- **Descargas** con límite de 60 por minuto por persona.
- **Archivos:** bucket privado, enlaces temporales; videos con enlace de 2 horas, PDFs con marca de agua del alumno.
- **Foro y textos de usuarios:** siempre escapados (no se puede insertar HTML ni scripts).
- **Pagos:** los avisos de Mercado Pago se aceptan solo con firma válida.
- **Librerías:** `composer audit` y `npm audit` sin avisos al día de esta revisión.

## Antes de publicar: revisión automática
En el servidor, ejecuta:
```
php artisan estudio:comprobar-seguridad
php artisan estudio:comprobar-seguridad --auditar
```
Marca con ❌ lo que **debe** corregirse y con ⚠️ lo recomendable. Revisa, entre otras cosas: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con https, cookies seguras, correos reales, firma de Mercado Pago, cuentas de demostración con la contraseña por defecto, y captcha.

## Qué hacer cada cierto tiempo
- Actualizar las librerías: `composer update` y `npm update`, luego correr las pruebas (`php artisan test`).
- Ejecutar `composer audit` y `npm audit`.
- Cambiar la contraseña de las cuentas de administración si alguien más las conoció.
- Hacer copia de seguridad de la base de datos (Etapa 11) y probar que se puede restaurar.

## Riesgos conocidos que se aceptan por ahora
| Tema | Detalle |
|---|---|
| Registro | Si intentas registrar un correo que ya existe, el sitio lo dice. Es lo habitual y lo compensan el captcha y la confirmación por correo. |
| Panel de administración | Se entra con usuario y contraseña, sin segundo factor. Usa contraseñas largas y únicas para los administradores. Se puede agregar verificación en dos pasos más adelante. |
| Política de contenido (CSP) | Es parcial a propósito: una completa rompería el panel y los scripts propios del sitio. |
| Videos | Un alumno técnico puede copiar un enlace vigente o grabar la pantalla; el nombre flotante y los enlaces temporales lo disuaden pero no lo impiden (ver `docs/VIDEOS.md`). |
| Claves en capturas | Las claves de R2 se vieron en capturas de pantalla (decisión de no cambiarlas tomada por el dueño). |
