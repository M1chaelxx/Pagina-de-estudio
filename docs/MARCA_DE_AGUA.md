# Marca de agua en PDFs

Al descargar un PDF, el sitio lo estampa con el **nombre del alumno** y la **fecha**: una marca grande y tenue en diagonal en cada página,
más una línea pequeña al pie («Descargado por … el dd/mm/aaaa»). Se hace en el momento de la descarga, con el nombre de quien descarga.

## Cómo se maneja
- En **Documentos → Crear / Editar**, interruptor **«Con marca de agua»**: **activado por defecto**. Solo afecta a PDF (Word, Excel y PowerPoint se entregan tal cual).
- La tabla de documentos tiene la columna **«Marca de agua»**: *Con marca*, *Sin marca*, *No aplica* o **No se pudo estampar**.
- Al subir o editar un PDF, el sitio prueba de inmediato si se puede estampar, así te enteras en el panel y no cuando un alumno lo descarga.
- Si un PDF no se puede estampar, **el alumno recibe el original** y el panel lo marca como «No se pudo estampar».
- No se guarda registro de descargas.

## PDFs que pueden fallar
| Caso | Qué pasa |
|---|---|
| PDF común (la mayoría de los exportados desde Google Docs, LibreOffice, imprimir a PDF) | Se estampa |
| PDF con compresión moderna (muchos generados por Word o escaneados) | Se estampa **solo si el servidor tiene `qpdf`** |
| PDF con contraseña o dañado | No se puede; se entrega el original |

### Activar `qpdf` (opcional)
- **En el servidor Linux** (cuando publiques): `apt install qpdf` y en el `.env`: `ESTUDIO_QPDF=qpdf`.
- **En tu PC con Windows** no hace falta: es solo para pruebas. Si quieres probarlo, descarga qpdf desde https://github.com/qpdf/qpdf/releases y pon en el `.env` la ruta, por ejemplo `ESTUDIO_QPDF=C:\qpdf\bin\qpdf.exe`.
- Si un documento queda marcado «No se pudo estampar», prueba volver a exportarlo desde su programa original con «PDF estándar» o «Guardar como → PDF (versión 1.4/compatible)».

## Lo que NO impide
La marca disuade, pero no es una barrera técnica: alguien con conocimientos puede recortarla o retocar el PDF.
Su fuerza está en que se sabe de quién es la cuenta si el archivo circula.
