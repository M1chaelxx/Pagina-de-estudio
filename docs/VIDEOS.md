# Videos propios

Los videos de las clases se guardan en **Cloudflare R2** (solo almacenamiento). El propio sitio decide quién puede verlos:
genera un enlace temporal de **2 horas** y lo pone en el reproductor de la clase. No usa Workers ni plataformas de video de terceros.

## Cómo subir un video (panel de administración)
1. **Lecciones → Crear / Editar lección.**
2. En «Video de la clase» pulsa **Elegir archivo** y escoge un MP4 o WebM.
3. Espera la barra de progreso (no cierres la página). Los videos de más de 100 MB se suben **por partes**; si una parte falla se reintenta sola.
4. Cuando diga «✅ Video subido», pulsa **Guardar**.

Para cambiar el video: **Quitar video**, subir otro y **Guardar**. El archivo viejo se borra solo al guardar.

## Preparar el video antes (HandBrake)
Un video sin comprimir pesa mucho y se ve mal con internet lento. En [HandBrake](https://handbrake.fr):
- Preset **Fast 720p30** (o 1080p si hace falta), formato **MP4**.
- Marcar **Web Optimized** (permite empezar a ver sin descargar todo).
- Orientación: 1 hora de clase queda en ~0,5–1 GB.

Límite del sitio: 3 GB por video.

## Configuración única en Cloudflare (CORS del bucket)
El navegador sube el video directo a R2, así que el bucket debe permitirlo:

**Cloudflare → R2 → tu bucket → Configuración → Política de CORS → Agregar** y pega:

```json
[
  {
    "AllowedOrigins": [
      "https://pagina-de-estudio.test",
      "http://pagina-de-estudio.test"
    ],
    "AllowedMethods": ["GET", "PUT", "HEAD"],
    "AllowedHeaders": ["*"],
    "ExposeHeaders": ["ETag"],
    "MaxAgeSeconds": 3600
  }
]
```

- Cuando tengas dominio real, agrega su dirección (por ejemplo `"https://tudominio.com.ar"`) en `AllowedOrigins`.
- **`ExposeHeaders: ["ETag"]` es obligatorio** para la subida por partes.
- Sin esta regla, el panel muestra «No se pudo conectar… regla CORS».

## Cómo funciona (resumen técnico)
- `App\Services\SubidaDeVideos`: prepara la subida (URL firmada de un solo envío, o subida por partes de 16 MB).
- Rutas `/videos/subida/*`: solo `admin` y `profesor`.
- Campo del panel: `App\Filament\Forms\Components\SubidaDeVideo`.
- Reproducción: `lecciones.show` pone un `<video>` con enlace temporal (R2) o con la ruta `/clases/{id}/video` (si los archivos son locales).
  Solo se genera para quien puede ver la clase (clase gratuita, suscripción, prueba o equipo).
- Si la clase tiene video propio, tiene prioridad sobre el ID de Cloudflare Stream (que queda como opción).
- Sin R2 (disco local) el video se sube pasando por el servidor y está limitado por `upload_max_filesize` / `post_max_size` de PHP.

## Limpieza
- Al cambiar el video, quitarlo o borrar la clase se borra el archivo.
- Si se borra una **materia**, sus clases se eliminan de la base de datos sin avisar al sitio y los videos quedan huérfanos. Igual si subes un video y no guardas.
- Para ver o borrar los huérfanos (con más de 24 h):
  ```
  php artisan estudio:limpiar-videos
  php artisan estudio:limpiar-videos --borrar
  ```

## Nombre del alumno sobre el video
Cuando el alumno ha iniciado sesión, su nombre aparece semitransparente sobre el video y cambia de lugar cada 9 segundos.
Si alguien comparte una grabación de pantalla, se sabe de quién es la cuenta. Los visitantes sin sesión (clase gratuita) no ven nombre.
- La pantalla completa se hace con el botón **⛶** de la esquina superior derecha, para que el nombre siga visible.
  En navegadores que ignoran la opción (Firefox, Safari), si se usa el botón nativo, el sitio cierra esa pantalla completa y avisa que use el ⛶.
- Solo aplica al video propio, no al de Cloudflare Stream.

## Lo que NO impide
El enlace temporal vence, pero mientras está vigente un alumno técnico podría copiarlo. Es el límite de cualquier video sin protección DRM.
El botón de descarga del reproductor está oculto, pero no es una barrera real.
