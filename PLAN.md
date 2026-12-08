# Plan de construcción – Plataforma de estudio

Stack: Laravel + Livewire + Filament + Spatie Permission · Mercado Pago · Cloudflare (R2 y Stream) · Laravel Herd en desarrollo (Windows) · SQLite en local, MySQL/PostgreSQL en producción.
La carpeta `maqueta/` es solo el diseño de referencia (datos inventados).

Estado: ☐ pendiente · ◐ en curso · ☑ hecho

## Etapa 0 – Preparación (tú)
- ☑ Instalar Laravel Herd (Windows) y GitHub Desktop.
- ☑ Clonar el repositorio dentro de la carpeta `Herd`.

## Etapa 1 – Base del proyecto
- ☑ Crear proyecto Laravel en la raíz del repo, idioma español, zona horaria Argentina.
- ☑ Base de datos SQLite para desarrollo.
- ☑ Tailwind y Livewire instalados.
- ☑ README con pasos para encenderlo en Herd.
- Resultado: sitio vacío que abre en `http://pagina-de-estudio.test`.

## Etapa 2 – Usuarios y roles
- ☑ Registro, login, cerrar sesión, recuperar contraseña.
- ☐ Verificación de email (se hace en la Etapa 9, junto con los emails).
- ☑ Roles: admin, profesor, alumno (Spatie Permission).
- ☑ Usuario admin de ejemplo.

## Etapa 3 – Panel de administración (Filament)
- ☑ Panel en `/admin` para admin y profesor (el alumno no entra).
- ☑ Gestión de usuarios y roles (solo admin).
- ☑ Materias, lecciones, ejercicios (con archivos) y documentos.
- ☑ Cada profesor ve y edita solo su propio contenido; el admin ve todo.
- ☑ Escritorio con resumen de cifras.
- ☑ Contenido de ejemplo en local (4 materias, 9 lecciones).
- ☐ Ordenar lecciones arrastrando (mejora opcional).

## Etapa 4 – Pantallas públicas (diseño de la maqueta)
- ☑ Menú principal, pie de página y menú para celular.
- ☑ Portada con todas las secciones y efectos de scroll (figura 🎓 solo en la portada).
- ☑ Materias (listado y detalle), clase gratis y página de cada clase (las de pago aparecen bloqueadas).
- ☑ Blog (con categorías) administrable desde el panel.
- ☑ Contacto: guarda el mensaje, lo muestra en el panel y avisa por correo.
- ☑ Efectos de fondo en todas las pantallas, también en las del alumno.
- ☐ Testimonios y cifras de alumnos: se agregan cuando haya opiniones y datos reales.
- ☐ Video real en las clases (Etapa 6).

## Etapa 5 – Zona del alumno
- ☑ Mi panel: continuar donde dejaste, mis materias con barra de progreso, documentos recientes.
- ☑ Clases con ejercicios, descarga protegida de archivos y botón "Marcar como completada" (con confeti).
- ☑ Biblioteca de documentos con buscador y descarga protegida.
- ☑ Menú propio del alumno y efectos de fondo en todas las pantallas.
- ☐ Acceso provisorio: por ahora todo usuario con cuenta ve todo. En la Etapa 7 pasa a depender de la prueba gratis o la suscripción.
- ☐ Video real en las clases (Etapa 6).

## Etapa 6 – Videos y archivos protegidos
- ☑ Videos con Cloudflare Stream: enlaces firmados que vencen y solo se generan para quien puede ver la clase.
- ☑ Documentos y archivos de ejercicios con Cloudflare R2 (descarga con enlace temporal de 5 minutos).
- ☑ Todo configurable desde el `.env`: sin claves el sitio sigue funcionando en local.
- ☑ Comandos: crear la clave de Stream, comprobar la conexión y copiar los archivos existentes a R2.
- ☑ Guía paso a paso en `docs/CLOUDFLARE.md`.
- ☐ Conectar tu cuenta real de Cloudflare (lo haces tú; las claves van solo en tu `.env`).
- ☐ Subir videos directamente desde el panel (hoy se suben en Cloudflare y se pega el ID).

## Etapa 7 – Cobros con Mercado Pago
- ☐ Planes (mensual / anual), prueba gratis de 7 días.
- ☐ Suscripción, cancelación, historial de pagos.
- ☐ Webhooks: activar o cortar acceso según el pago.
- ☐ Precios editables desde el panel.

## Etapa 8 – Foro (y chat opcional)
- ☐ Preguntas, respuestas, "marcar como resuelta", moderación.
- ☐ Chat en tiempo real (Laravel Reverb) solo si hace falta.

## Etapa 9 – Emails y avisos
- ☐ Bienvenida, pago fallido, fin de prueba, nueva clase.

## Etapa 10 – Pruebas y seguridad
- ☐ Pruebas automáticas de permisos y de cobro (modo sandbox).
- ☐ Revisión de que nadie accede a contenido sin suscripción.

## Etapa 11 – Publicación
- ☐ Servidor, dominio, Cloudflare, HTTPS, copias de seguridad.

## Etapa 12 – Legal y operación (con contador/abogado)
- ☐ Términos, privacidad, facturación (AFIP).

## Hoja de ruta ordenada (lo que sigue)

### Ahora, antes de la Etapa 7
1. ☐ **Elegir el nombre del sitio** (finalistas: Ágora, Ariadna, Studium, Atlante) y comprobar el dominio `.com.ar`, la marca en el INPI y las redes. *Tú.* Va antes de los cobros porque el nombre aparece en Mercado Pago.
2. ☐ **Rotar el token de R2** (el actual se vio en una captura): eliminarlo en Cloudflare, crear otro y actualizar el `.env`. *Tú, unos 5 minutos.*
3. ☐ **Decidir los 4 puntos de la Etapa 7:** prueba gratis sin tarjeta, planes y precios, qué pasa si un pago falla o se cancela, y tu cuenta de vendedor de Mercado Pago. *Tú y yo.*

### Etapa 7 · Cobros con Mercado Pago
4. ☐ La armo y la pruebo con datos simulados; después la conectamos a tu cuenta de **prueba**.

### Después de la Etapa 7, en este orden
5. ☐ **Videos, versión 1:** MP4 guardado en R2, reproducido en la clase con **enlace temporal** (2 horas) generado por el propio sitio. Sin Workers ni servicios de pago.
6. ☐ **Marca de agua en PDFs:** nombre y fecha del alumno, en **todos** los PDFs, **siempre** (sin interruptor), estampada por el **propio sitio**. Probar antes con PDFs reales. Pendiente: qué hacer si un PDF no se puede estampar.
7. ☐ **Subir videos desde el panel** (pendiente de decidir; al principio se suben con una herramienta externa).

Descartado por ahora: varias calidades automáticas (videos versión 2) y registro de descargas.

### Etapas 8 a 12
Foro (y chat), correos, pruebas y seguridad, publicación y lo legal.

### Cuando quieras
- ☐ Borrar las copias locales de archivos (`storage/app/private`) una vez confirmado que todo se descarga bien desde R2.

## Decisiones ya tomadas
- **Archivos:** en Cloudflare R2, bucket privado, descargas con enlace temporal de 5 minutos. Funcionando.
- **Videos:** sin contratar servicio por ahora. Versión 1 = MP4 en R2 con enlace temporal. Sin calidad automática por ahora. El código para Cloudflare Stream existe; si hiciera falta, se evalúan Mux o Bunny.
- **PDFs:** marca de agua con nombre y fecha, en todos los PDFs siempre, hecha por el propio sitio. Sin registro de descargas.
- **Almacenamiento:** se queda en R2 mientras haya pocas horas de video. Al acercarse a unos cientos de horas, se compara con Backblaze B2 u otros compatibles con S3 (migrar es copiar archivos).
- **OneDrive / Google Drive:** no sirven para entregar videos a alumnos; solo como copia de respaldo de los originales.
- **Mi panel:** compartido por todos los roles, para que admin y profesor verifiquen lo que ve el alumno.
- **Cloudflare Workers:** no se usan por ahora (plan gratuito); el propio sitio hace de portero.

## Qué necesita el dueño del proyecto
- Cuenta de vendedor de Mercado Pago (credenciales de prueba y reales).
- Cuenta de Cloudflare (R2 y Stream).
- Dominio y servidor (más adelante).
- Contenido real: videos, PDFs, textos, fotos de profesores.
