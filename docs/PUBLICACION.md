# Publicar el sitio

> Los precios y nombres de menús de cada servicio cambian: confírmalos en la página oficial antes de contratar.

## 1. Decisiones que hace falta tomar (tú)
| Decisión | Estado |
|---|---|
| **Nombre definitivo** del sitio (para dominio, correos, Mercado Pago y términos) | ☐ pendiente |
| **Dominio** (`.com.ar` se registra en nic.ar; también sirve un `.com`) | ☐ pendiente |
| **Hosting** (ver siguiente tabla) | ☐ pendiente |
| **Correo de envío** (servicio SMTP) | ☐ pendiente |
| Cuenta de **Mercado Pago** con credenciales de producción | ☐ pendiente |

## 2. Opciones de hosting
| Opción | Cuánto cuesta (referencia) | Ventajas | Desventajas |
|---|---|---|---|
| **Laravel Cloud** | Desde US$5/mes + consumo; la base de datos suma (estimaciones de terceros: US$25–40/mes en total para un sitio chico) | Se publica desde GitHub, HTTPS, base de datos, cola y programador incluidos, casi sin mantenimiento. Puedes poner un límite de gasto | Costo variable; hay que vigilar el consumo |
| **Servidor propio (VPS) + Forge o Ploi** | VPS ~US$5–12 + panel ~US$10–12 | Costo fijo y control total | Tú (con mi guía) actualizas el servidor, vigilas copias y monitoreo |
| **Hosting compartido (cPanel)** | El más barato | Sencillo de contratar | Sin proceso de cola permanente, PHP limitado, difícil publicar Laravel 13: no recomendado |

Referencias: [precios de Laravel Cloud](https://laravel.com/cloud/pricing), [precios de Forge](https://laravel.com/forge/pricing), [precios de Ploi](https://ploi.io/pricing).

**Mi recomendación para empezar sin experiencia en servidores: Laravel Cloud**, con límite de gasto activado.

## 3. Lo que necesita el servidor
PHP 8.3 o superior (con extensiones `mbstring`, `xml`, `curl`, `zip`, `intl`, `gd`, `pdo` del motor elegido, `fileinfo`, `bcmath`), Composer, Node 20+ (solo para compilar el diseño), MySQL/MariaDB o PostgreSQL, y `qpdf` si quieres estampar PDFs de Word.
Además: un proceso `php artisan queue:work` siempre activo y una tarea que ejecute `php artisan schedule:run` cada minuto (ver `docs/CORREOS.md`).

## 4. Orden de publicación
1. **Dominio:** regístralo y, en Cloudflare, agrega el sitio (los *nameservers* los cambias en nic.ar).
2. **Servidor / hosting:** crea el sitio, conecta el repositorio de GitHub y la rama que publiques.
3. **Archivo `.env` del servidor:** parte de `.env.production.example`. `APP_URL` con `https://` y la dirección exacta.
4. **Comandos de despliegue** (cada vez que publiques cambios):
   ```
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan optimize
   php artisan queue:restart
   ```
5. **Primer administrador** (en el servidor, sin datos de demostración):
   ```
   php artisan estudio:crear-admin tu@correo.com --nombre="Tu nombre"
   ```
   Pide una contraseña de 12 caracteres o más. **No ejecutes `migrate --seed` ni `migrate:fresh`** en producción.
6. **HTTPS (Cloudflare):** SSL/TLS en **Full (strict)**, *Always Use HTTPS* activado, y que no se guarde en caché el HTML. Si el servidor queda detrás de Cloudflare, pon en el `.env` `TRUSTED_PROXIES` (o `*` si el servidor no es accesible directamente).
7. **R2:** agrega la dirección real en `AllowedOrigins` de la regla CORS (`docs/VIDEOS.md`) y ejecuta `php artisan estudio:comprobar-cloudflare`.
8. **Correos:** servicio SMTP + registros SPF, DKIM y DMARC del dominio. Prueba con `php artisan estudio:probar-correo tu@correo.com` (`docs/CORREOS.md`).
9. **Mercado Pago:** cambia a las credenciales de producción; en su panel configura la dirección de avisos `https://tudominio/webhooks/mercadopago` y copia la clave secreta a `MERCADOPAGO_WEBHOOK_SECRET`. Comprueba con `php artisan estudio:comprobar-mercadopago`. Haz una primera suscripción real de monto mínimo con tu propia cuenta y cancélala (`docs/MERCADOPAGO.md`).
10. **Captcha:** crea el widget de Turnstile en Cloudflare y pon las dos claves en el `.env`.
11. **Revisión final:**
    ```
    php artisan estudio:comprobar-seguridad --auditar
    ```
    No debe quedar ningún ❌.
12. **Cola y programador:** comprueba que ambos corren (el recordatorio de fin de prueba y los respaldos dependen del programador).
13. **Lanzamiento suave:** invita primero a pocas personas de confianza, mira los registros de errores durante unos días y recién después promociónalo.

## 5. Copias de seguridad
- **Base de datos:** `php artisan estudio:respaldar` guarda una copia comprimida (todas las madrugadas, automático si el programador corre) y conserva 14 días. Se guarda en R2 (`respaldos/`). Conviene un bucket distinto del de los archivos (`ESTUDIO_RESPALDOS_DISCO`). Para restaurar: descargar el `.gz`, descomprimir y cargarlo en la base (`mysql ... < archivo.sql`). **Prueba restaurar una vez** antes de necesitarlo.
- **Archivos y videos (R2):** R2 es muy duradero pero no te protege de un borrado por error. Haz una copia periódica a otro lugar, por ejemplo tu **Raspberry con 2 TB**, con `rclone sync` desde un bucket de R2 de solo lectura (se puede programar de noche).
- **Originales de los videos:** guárdalos siempre en tu computadora o en la Raspberry.
- Si usas Laravel Cloud o un servicio de base de datos administrada, activa también sus copias propias.

## 6. Monitoreo
- La dirección `https://tudominio/salud` responde `{"estado":"ok"}` si el sitio y la base funcionan (503 si no). Agrégala a un monitor gratuito como UptimeRobot para que te avise por correo si se cae.
- Los errores quedan en `storage/logs` (un archivo por día, 14 días).
- Para dejar el sitio en mantenimiento unos minutos: `php artisan down --secret="clave-secreta"` y `php artisan up` al terminar.

## 7. Después de publicar
- Revisa `docs/SEGURIDAD.md` cada cierto tiempo (actualizar librerías, `composer audit`).
- Antes del primer cobro real: términos y privacidad publicados (Etapa 12) y tu consulta con un contador.
