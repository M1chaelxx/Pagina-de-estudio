# Cómo arrancar en tu computadora (Windows + Laravel Herd)

## Una sola vez
1. Instalar **Laravel Herd para Windows** (https://herd.laravel.com), abrirlo y completar la configuración inicial.
2. Instalar **GitHub Desktop** y clonar este repositorio en `C:\Users\TU-USUARIO\Herd\Pagina-de-estudio`.
3. Cambiar a la rama `claude/amazing-allen-5mbwya` (Current Branch).
4. En GitHub Desktop: **Repository → Open in Command Prompt** (abre la terminal dentro del proyecto) y ejecutar, uno por uno:

```
composer install
copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite
php artisan migrate
npm install
npm run build
```

5. Abrir en el navegador: **http://pagina-de-estudio.test**

## Cada vez que haya cambios nuevos
En GitHub Desktop: **Fetch origin** y **Pull origin**. Después, en la terminal del proyecto:

```
composer install
php artisan migrate
npm install
npm run build
```

## Usuarios de prueba (solo en tu computadora)
Para crearlos (una vez, y cada vez que quieras empezar de cero):

```
php artisan migrate:fresh --seed
```

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | admin@estudiopro.test | password |
| Profesor | profesor@estudiopro.test | password |
| Alumno | alumno@estudiopro.test | password |

`migrate:fresh` **borra todos los datos** y los vuelve a crear. Úsalo solo mientras desarrollamos.

## Emails en desarrollo
Los correos (por ejemplo "recuperar contraseña") no se envían: se guardan en `storage\logs\laravel.log`. Abre ese archivo y busca el enlace.

## Panel de administración
Ingresa con el administrador o el profesor y abre **http://pagina-de-estudio.test/admin**
(también hay una tarjeta "Administración" en **Mi panel**).

Los archivos que subas (documentos, archivos de ejercicios) se guardan en `storage\app\private`.

## Datos del sitio (opcional)
En tu archivo `.env` puedes completar:
- `ESTUDIO_EMAIL_CONTACTO`: correo que recibe los mensajes del formulario de contacto.
- `ESTUDIO_WHATSAPP`: tu número con código de país y sin signos (ej. `5491112345678`). Si lo dejas vacío, no se muestra el botón de WhatsApp.

## Videos y archivos en Cloudflare
Mira la guía **`docs/CLOUDFLARE.md`**. Es opcional hasta que publiques el sitio.

## Para ver el diseño (maqueta)
Abrir `maqueta\index.html` con doble clic.

## Para correr las pruebas automáticas
```
php artisan test
```
