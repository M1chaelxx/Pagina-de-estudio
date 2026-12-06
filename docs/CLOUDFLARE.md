# Conectar Cloudflare (archivos y videos)

Esto es **opcional hasta que quieras publicar**: sin estas claves el sitio funciona igual
(los archivos se guardan en tu computadora y las clases dicen "el video estará disponible muy pronto").

> Los nombres de los menús de Cloudflare pueden cambiar un poco con el tiempo. Los precios y planes
> también: revísalos en tu panel de Cloudflare antes de activar cada servicio.

Las claves van **solo en tu archivo `.env`**. Ese archivo no se sube a GitHub. No se lo mandes a nadie.

---

## Parte A · Crear la cuenta
1. Entra a https://dash.cloudflare.com/sign-up y crea tu cuenta con tu correo.
2. Confirma el correo.

## Parte B · Archivos (documentos y archivos de ejercicios) con R2
1. En el panel de Cloudflare: **R2 Object Storage** → activar R2 (te pide un medio de pago; R2 tiene una
   capa gratuita, confirma las condiciones vigentes).
2. **Create bucket** → nombre, por ejemplo `estudiopro-archivos`. Déjalo **privado** (es lo normal).
3. En R2, entra a **Manage API tokens** (o *API* → *Manage R2 API Tokens*) → **Create API token**:
   - Permisos: **Object Read & Write**.
   - Alcance: solo el bucket que creaste.
4. Al terminar, Cloudflare muestra **una sola vez**: *Access Key ID*, *Secret Access Key* y el *endpoint*
   (`https://TU-ID-DE-CUENTA.r2.cloudflarestorage.com`). Cópialos.
5. Abre tu `.env` y completa:

```
ESTUDIO_DISCO_ARCHIVOS=r2
R2_ACCESS_KEY_ID=...
R2_SECRET_ACCESS_KEY=...
R2_BUCKET=estudiopro-archivos
R2_ENDPOINT=https://TU-ID-DE-CUENTA.r2.cloudflarestorage.com
```

6. Comprueba que todo funcione:

```
php artisan config:clear
php artisan estudio:comprobar-cloudflare
```

   Debe decir: `✔ Se puede guardar, leer y borrar archivos.`

7. Si ya habías subido archivos en tu computadora, cópialos a Cloudflare (no borra los originales):

```
php artisan estudio:migrar-archivos
```

## Parte C · Videos con Stream
1. En el panel: **Stream** → activar (es un servicio de pago; se cobra por minutos de video guardados y
   minutos reproducidos. Revisa los precios vigentes antes de activarlo).
2. **Sube un video**. En sus opciones activa **Require signed URLs** (solo se reproduce con un enlace firmado
   por tu sitio; así no lo puede ver quien no tenga acceso).
3. Copia el **Video ID** (32 letras y números).
4. Crea la **clave de firma** (una sola vez):
   - Necesitas un **token de API**: *My Profile → API Tokens → Create Token → Create Custom Token*, con el permiso
     **Account · Stream · Edit**.
   - Necesitas el **ID de tu cuenta** (aparece en la página principal de tu cuenta, o en la dirección del panel).
   - Ejecuta:

```
php artisan estudio:crear-clave-stream
```

   Te pide el ID de cuenta y el token (no se guardan). Al final muestra dos líneas
   (`CF_STREAM_KEY_ID` y `CF_STREAM_PRIVATE_KEY`): pégalas en tu `.env`.
   Después puedes borrar ese token de API desde Cloudflare.
5. *(Opcional)* En la página de Stream figura tu **Customer subdomain**
   (`customer-XXXX.cloudflarestream.com`). Si quieres, agrega `CF_STREAM_CUSTOMER_CODE=XXXX`. Sin este dato funciona igual.
6. Comprueba:

```
php artisan config:clear
php artisan estudio:comprobar-cloudflare
```

7. En el panel de administración: **Lecciones → Editar** → pega el **ID del video** → Guardar.
   Abre la clase en el sitio: debe aparecer el reproductor.

## Seguridad
- Nunca compartas ni subas a GitHub el archivo `.env`, el *Secret Access Key* ni la clave privada de Stream.
- Si crees que una clave se filtró, bórrala en Cloudflare y crea otra.
- Los enlaces de video duran 2 horas (`CF_STREAM_MINUTOS` para cambiarlo) y los de descarga de archivos 5 minutos.

## Si algo falla
| Síntoma | Qué revisar |
|---|---|
| `estudio:comprobar-cloudflare` dice que no se pudo usar el almacenamiento | El endpoint, las claves y el nombre del bucket. Después de editar el `.env`, ejecuta `php artisan config:clear` |
| El reproductor no aparece y la clase dice "disponible muy pronto" | Falta `CF_STREAM_KEY_ID` / `CF_STREAM_PRIVATE_KEY`, o el ID del video está vacío |
| El reproductor aparece pero no reproduce | El video no terminó de procesarse en Stream, o no tiene activado *Require signed URLs* con la misma cuenta |
| Un administrador ve el aviso "falta conectar Cloudflare Stream" | La clase tiene video cargado pero Stream no está configurado en el `.env` |
