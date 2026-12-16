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
- ☑ Subir videos directamente desde el panel (video propio; el ID de Stream queda como opción).

## Etapa 7 – Cobros con Mercado Pago
- ☑ Prueba gratis de 7 días **sin tarjeta**: se activa sola al registrarse.
- ☑ Planes mensual y anual **editables desde el panel** (el precio nuevo vale solo para suscripciones nuevas).
- ☑ Suscripción con Mercado Pago: el alumno autoriza el pago en su sitio; nosotros no vemos la tarjeta.
- ☑ Avisos (webhooks) con firma verificada; el sitio siempre vuelve a consultar a Mercado Pago antes de dar acceso.
- ☑ Acceso hasta el final del período pagado (más 2 días de gracia); cancelar conserva el acceso ya pagado.
- ☑ "Mi suscripción": estado, plan, próximo cobro, historial de pagos y cancelar.
- ☑ Panel: planes, suscripciones, pagos, cifras de cobros, y fechas de prueba/cortesía por usuario.
- ☑ Contenido de pago bloqueado al terminar la prueba (clases, documentos), con aviso y botón para suscribirse.
- ☑ Sincronización automática cada hora y comando manual `estudio:sincronizar-suscripciones`.
- ☑ Guía en `docs/MERCADOPAGO.md`.
- ☑ **Cuenta de prueba de Mercado Pago conectada** y primer pago de prueba aprobado de punta a punta (suscripción activa, cobro leído y acceso concedido).
- ☑ La lectura del cobro quedó confirmada con una respuesta real de Mercado Pago.
- ☑ Probado por ti: panel de cobros, sincronizar, acceso con suscripción activa tras terminar la prueba, cancelar conservando el acceso hasta la fecha pagada.
- ☐ Probar un pago rechazado con una tarjeta de prueba (opcional).
- ☐ Configurar los webhooks cuando el sitio tenga dirección pública (Etapa 11).
- ☐ Cambio de plan (mensual ↔ anual) desde "Mi suscripción": por ahora se cancela y se vuelve a suscribir.
- ⏸ Facturación (AFIP): pospuesta por decisión del dueño (ver Etapa 12).

## Etapa 8 – Foro (y chat opcional)
- ☑ Foro por materia: preguntas (opcionalmente ligadas a una clase), respuestas, «marcar como solución», fijar / cerrar / ocultar, reportes de alumnos, silenciar usuarios, moderación en el panel (grupo «Foro»). Solo con acceso a la plataforma. Ver `docs/FORO.md`.
- ☐ Pendiente del foro: avisos por correo cuando te responden (Etapa 9), editar publicaciones propias, fórmulas matemáticas.
- ☐ Chat en tiempo real (Laravel Reverb) solo si hace falta.

## Mejora de diseño del panel (hecha después de la Etapa 8)
- ☑ Escritorio nuevo: saludo con accesos rápidos, «Requiere tu atención» (reportes del foro, preguntas sin responder, pagos vencidos, mensajes sin leer, clases sin video, PDF sin estampar), cifras del negocio con tendencia, gráficos (altas y cobros) y tablas (preguntas sin responder, últimos pagos). El profesor ve solo lo suyo.
- ☑ Marca con logo, colores de la plataforma, búsqueda global (Ctrl + K), menú lateral con grupos plegados, aviso al salir con cambios sin guardar, botones Guardar siempre visibles, tablas con filtros recordados.
- ☑ Listas más claras (video / gratis / estado con íconos y etiquetas) y filtros «Sin video», «Sin responder», «PDF que no se pudo estampar».
- ☑ «Mi panel» del equipo muestra preguntas sin responder y reportes.

## Auditoría completa con usuarios simulados (después de la Etapa 11 preparatoria)
- ☑ 6 auditores independientes (visitante/alumna nueva, alumnos en cada estado de acceso, profesores, administración, diseño/accesibilidad/rendimiento/SEO, seguridad) con copias aisladas del sitio.
- ☑ Corregido: límites de pedidos por ruta, enlaces inyectados en correos, contraseñas débiles, errores 500 con parámetros raros, contraste de colores, menú móvil, favicon, vista previa al compartir, sitemap, páginas privadas sin indexar, adornos que tapaban texto, panel (cobros protegidos, escritorio fiel, acceso visible en Usuarios, mensajes con «Responder», avisos de borrado), textos y etiquetas.
- ⏳ Decisiones tuyas pendientes: tuteo o voseo; nombre definitivo; si un PDF que no se puede estampar debe quedar en borrador automáticamente; si «Documentos» nace publicado o en borrador; editor con fórmulas matemáticas; páginas legales (Etapa 12).

## Etapa 9 – Emails y avisos
- ☑ Confirmación del correo (hace de bienvenida) y la prueba gratis empieza al confirmar.
- ☑ Correos de pagos: suscripción activa / pago recibido, pago rechazado y suscripción cancelada.
- ☑ Recordatorio de fin de prueba (2 días antes), aviso de nueva clase (opcional al publicar) y «te respondieron en el foro».
- ☑ Preferencia de avisos (Mi panel y enlace de baja en cada correo), diseño de correos con la marca, recuperación de contraseña en español.
- ☑ Los enlaces de los correos usan siempre la dirección configurada (APP_URL): cierra el hallazgo de seguridad del enlace de contraseña manipulable.
- ☐ Pendiente para el servidor (Etapa 11): servicio SMTP con SPF/DKIM/DMARC, trabajador de cola y programador. Guía: `docs/CORREOS.md`.

## Etapa 10 – Pruebas y seguridad
- ☑ Revisión de permisos: matriz de 11 tipos de usuario contra todo el contenido de pago, con pruebas automáticas (no se encontraron fugas).
- ☑ Librerías actualizadas (`composer audit` y `npm audit` sin avisos).
- ☑ Cabeceras de seguridad, dirección de confianza (solo `APP_URL` en producción), límite de intentos de ingreso por correo, respuestas neutras al recuperar contraseña, límite de descargas.
- ☑ Captcha de Cloudflare (Turnstile) listo: se activa poniendo las claves en el `.env`.
- ☑ Comando `php artisan estudio:comprobar-seguridad` para revisar el servidor antes de abrir el sitio. Detalle: `docs/SEGURIDAD.md`.
- ☐ Pruebas de cobro con tarjeta rechazada en Mercado Pago de prueba (hacer tú en el navegador).

## Etapa 11 – Publicación
- ☑ Preparado (no depende del hosting): guía `docs/PUBLICACION.md`, modelo de `.env` de producción, comando para crear el primer administrador, copias de seguridad de la base (`estudio:respaldar`, diarias), estado del sitio en `/salud`, `robots.txt`, soporte para proxies (Cloudflare).
- ☐ Decidir nombre, dominio y hosting; después publicar siguiendo la guía.
- ☐ Servicio de correo real (SMTP con SPF/DKIM/DMARC) y Mercado Pago de producción (con webhooks).

## Etapa 12 – Legal y operación (con contador/abogado)
- ☐ Términos y condiciones, política de privacidad.
- ⏸ Facturación (AFIP): **pospuesta por decisión del dueño**. Por ahora no se emite factura ni se construye nada para eso. Se retoma cuando el negocio esté más establecido.

## Hoja de ruta ordenada (lo que sigue)

### Ahora, antes de la Etapa 7
1. ☐ **Elegir el nombre del sitio** (finalistas: Ágora, Ariadna, Studium, Atlante) y comprobar el dominio `.com.ar`, la marca en el INPI y las redes. *Tú.* Va antes de los cobros porque el nombre aparece en Mercado Pago.
2. ☐ **Rotar el token de R2** (el actual se vio en una captura): eliminarlo en Cloudflare, crear otro y actualizar el `.env`. *Tú, unos 5 minutos.*
3. ☑ **Decidir los 4 puntos de la Etapa 7:** prueba gratis sin tarjeta, planes y precios, qué pasa si un pago falla o se cancela, y tu cuenta de vendedor de Mercado Pago. *Tú y yo.*

### Etapa 7 · Cobros con Mercado Pago
4. ☑ Armada, probada con datos simulados y conectada a tu cuenta de **prueba** de Mercado Pago. Funcionando.

### Después de la Etapa 7, en este orden (acá estamos: paso 6)
5. ☑ **Videos, versión 1: servicio propio** (construido; falta probarlo en tu PC con R2 real, ver `docs/VIDEOS.md`). Los videos (MP4) se guardan en R2, que solo funciona como almacenamiento. El propio sitio decide quién puede verlos, genera el enlace temporal (2 horas) y muestra el reproductor en la clase. Sin Workers ni plataformas de video de terceros.
   - Subida: **botón en el panel** (decidido). El navegador sube el video directo a R2 con un permiso temporal que genera el sitio, con barra de progreso. Requiere configurar CORS en el bucket. Videos grandes se suben "por partes" (con reintentos). Comando `php artisan estudio:limpiar-videos` para borrar subidas abandonadas.
6. ☑ **Marca de agua en PDFs** (construida; falta probarla con tus PDFs reales, ver `docs/MARCA_DE_AGUA.md`): nombre y fecha del alumno, estampada por el propio sitio.
   - Interruptor **"Con marca de agua"** por documento, **activado por defecto**.
   - Si no se puede estampar un PDF, se entrega el original y el panel lo marca como "No se pudo estampar".
   - Probar antes con PDFs reales.
   - **Nombre del alumno flotando sobre el video** (agregado): visible también en pantalla completa mediante el botón ⛶.

Descartado por ahora: varias calidades automáticas y registro de descargas.

### Etapas 8 a 12
Foro (y chat), correos, pruebas y seguridad, publicación y lo legal.

### Cuando quieras
- ☐ Borrar las copias locales de archivos (`storage/app/private`) una vez confirmado que todo se descarga bien desde R2.

## Decisiones ya tomadas
- **Archivos:** en Cloudflare R2, bucket privado, descargas con enlace temporal de 5 minutos. Funcionando.
- **Videos:** sin contratar servicio por ahora. Versión 1 = servicio propio (subida con botón en el panel): MP4 en R2 (solo almacenamiento), con permisos, enlace temporal y reproductor hechos por el propio sitio. Sin calidad automática por ahora. El código para Cloudflare Stream existe; si hiciera falta, se evalúan Mux o Bunny.
- **PDFs:** marca de agua con nombre y fecha, con interruptor por documento (activado por defecto), hecha por el propio sitio. Sin registro de descargas.
- **Almacenamiento:** se queda en R2 mientras haya pocas horas de video. Al acercarse a unos cientos de horas, se compara con Backblaze B2 u otros compatibles con S3 (migrar es copiar archivos).
- **OneDrive / Google Drive:** no sirven para entregar videos a alumnos; solo como copia de respaldo de los originales.
- **Mi panel:** compartido por todos los roles, para que admin y profesor verifiquen lo que ve el alumno.
- **Cloudflare Workers:** no se usan por ahora (plan gratuito); el propio sitio hace de portero.

## Qué necesita el dueño del proyecto
- Cuenta de vendedor de Mercado Pago (credenciales de prueba y reales).
- Cuenta de Cloudflare (R2 y Stream).
- Dominio y servidor (más adelante).
- Contenido real: videos, PDFs, textos, fotos de profesores.
