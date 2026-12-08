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

## Pendientes acordados (fuera de las etapas)
- ☐ **Marca de agua en PDFs** (después de la Etapa 7): estampar en cada página el nombre del alumno y la fecha al descargar.
  - Solo PDFs. Interruptor "Marca de agua" por documento en el panel.
  - Probar antes con PDFs reales: algunos (compresión PDF 1.5+) necesitan un paso previo con qpdf.
  - Decidir si lleva solo nombre y fecha, o también el correo.
  - Mencionarlo en la política de privacidad (Etapa 12).
- ☐ Registro de descargas (quién bajó qué y cuándo), como complemento de la marca de agua.
- ☐ **Rotar el token de R2**: el actual se vio en una captura de pantalla. Eliminarlo en Cloudflare, crear otro y actualizar el `.env`.
- ☐ Decidir el servicio de video (Stream, Mux o Bunny) cuando haya videos y fecha de publicación.
- ☐ Decidir el nombre definitivo del sitio (finalistas: Ágora, Ariadna, Studium, Atlante) y comprobar dominio, marca y redes. Antes de la Etapa 7, porque el nombre aparece en Mercado Pago.
- ☐ Borrar las copias locales de archivos (`storage/app/private`) una vez confirmado que todo se descarga bien desde R2.

## Qué necesita el dueño del proyecto
- Cuenta de vendedor de Mercado Pago (credenciales de prueba y reales).
- Cuenta de Cloudflare (R2 y Stream).
- Dominio y servidor (más adelante).
- Contenido real: videos, PDFs, textos, fotos de profesores.
