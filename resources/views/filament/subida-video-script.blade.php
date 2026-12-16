<script>
    // Subida de videos desde el panel: directo a R2 con enlaces firmados (simple o por partes).
    window.subidaDeVideo = function (config) {
        const TIPOS = { mp4: 'video/mp4', webm: 'video/webm' };
        const pausa = (ms) => new Promise((r) => setTimeout(r, ms));
        const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        return {
            estado: 'inactivo',
            progreso: 0,
            error: '',
            partes: 0,
            parteActual: 0,
            xhr: null,
            cancelado: false,
            activa: null,
            antesDeSalir: (e) => { e.preventDefault(); e.returnValue = ''; },

            async api(url, datos) {
                const respuesta = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify(datos),
                    credentials: 'same-origin',
                });
                const cuerpo = await respuesta.json().catch(() => ({}));
                if (!respuesta.ok) throw new Error(cuerpo.mensaje || cuerpo.message || 'No se pudo completar la operación (error ' + respuesta.status + ').');
                return cuerpo;
            },

            enviar(metodo, url, cuerpo, { cabeceras = {}, alProgresar = () => {}, necesitaEtag = false } = {}) {
                return new Promise((resolver, rechazar) => {
                    const xhr = new XMLHttpRequest();
                    this.xhr = xhr;
                    xhr.open(metodo, url);
                    Object.entries(cabeceras).forEach(([k, v]) => xhr.setRequestHeader(k, v));
                    xhr.upload.onprogress = (e) => { if (e.lengthComputable) alProgresar(e.loaded); };
                    xhr.onload = () => {
                        if (xhr.status >= 200 && xhr.status < 300) {
                            const etag = xhr.getResponseHeader('ETag');
                            if (necesitaEtag && !etag) return rechazar(new Error('El navegador no pudo leer la confirmación de la nube. Falta «ExposeHeaders: ETag» en la regla CORS del bucket (ver docs/VIDEOS.md).'));
                            return resolver({ etag, texto: xhr.responseText });
                        }
                        let detalle = '';
                        try { detalle = JSON.parse(xhr.responseText).mensaje || ''; } catch (e) {}
                        rechazar(new Error(detalle || (xhr.status === 413 ? 'El video es demasiado grande para subirse de esta forma. Pide a quien administra el servidor que suba los límites de subida de PHP (ver docs/VIDEOS.md).' : xhr.status === 403 ? 'La nube no aceptó el envío (permiso denegado). Revisa las claves de R2 y la regla CORS del bucket (ver docs/VIDEOS.md).' : 'No se pudo subir el video (error ' + xhr.status + '). Inténtalo de nuevo.')));
                    };
                    xhr.onerror = () => rechazar(new Error('No se pudo conectar. Revisa tu internet y la regla CORS del bucket de R2 (ver docs/VIDEOS.md).'));
                    xhr.onabort = () => rechazar(new Error('cancelado'));
                    xhr.send(cuerpo);
                });
            },

            async elegir(evento) {
                const archivo = evento.target.files[0];
                if (!archivo) return;

                this.error = '';
                const extension = archivo.name.split('.').pop().toLowerCase();
                const tipo = TIPOS[extension] && (!archivo.type || Object.values(TIPOS).includes(archivo.type)) ? (archivo.type || TIPOS[extension]) : null;

                if (!tipo) { this.error = 'Solo se aceptan videos MP4 o WebM.'; evento.target.value = ''; return; }
                if (archivo.size > config.tamanoMaximo) { this.error = 'El video pesa demasiado (máximo ' + Math.round(config.tamanoMaximo / 1073741824) + ' GB). Comprímelo con HandBrake.'; evento.target.value = ''; return; }

                this.estado = 'subiendo';
                this.progreso = 0;
                this.partes = 0;
                this.cancelado = false;
                window.addEventListener('beforeunload', this.antesDeSalir);

                try {
                    const clave = await this.subir(archivo, tipo);
                    this.$wire.set(config.rutaNombre, archivo.name, false);
                    this.$wire.set(config.rutaTamano, archivo.size, false);
                    this.$wire.set(config.rutaClave, clave);
                    this.estado = 'listo';
                    this.progreso = 100;
                } catch (e) {
                    this.estado = 'inactivo';
                    if (!this.cancelado) this.error = e.message;
                    if (this.activa) { try { await this.api(config.urls.abortar, this.activa); } catch (x) {} }
                    evento.target.value = '';
                } finally {
                    this.activa = null;
                    window.removeEventListener('beforeunload', this.antesDeSalir);
                }
            },

            async subir(archivo, tipo) {
                const plan = await this.api(config.urls.iniciar, { tipo, tamano: archivo.size });

                if (plan.modo === 'servidor') {
                    const datos = new FormData();
                    datos.append('video', archivo);
                    const r = await this.enviar('POST', config.urls.servidor, datos, {
                        cabeceras: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
                        alProgresar: (n) => { this.progreso = Math.floor((n / archivo.size) * 100); },
                    });
                    return JSON.parse(r.texto).clave;
                }

                if (plan.modo === 'simple') {
                    await this.enviar('PUT', plan.url, archivo, {
                        cabeceras: { 'Content-Type': tipo },
                        alProgresar: (n) => { this.progreso = Math.floor((n / archivo.size) * 100); },
                    });
                    return plan.clave;
                }

                // Por partes: si una parte falla se reintenta sola; una caída de internet no obliga a empezar de cero.
                this.activa = { clave: plan.clave, subida: plan.subida };
                this.partes = plan.total_partes;
                const hechas = [];
                let enviados = 0;

                for (let numero = 1; numero <= plan.total_partes; numero++) {
                    this.parteActual = numero;
                    const desde = (numero - 1) * plan.tamano_parte;
                    const trozo = archivo.slice(desde, Math.min(desde + plan.tamano_parte, archivo.size));
                    let etag = null;

                    for (let intento = 1; intento <= 4 && etag === null; intento++) {
                        try {
                            const { url } = await this.api(config.urls.parte, { clave: plan.clave, subida: plan.subida, numero });
                            const r = await this.enviar('PUT', url, trozo, {
                                necesitaEtag: true,
                                alProgresar: (n) => { this.progreso = Math.floor(((enviados + n) / archivo.size) * 100); },
                            });
                            etag = r.etag;
                        } catch (e) {
                            if (this.cancelado || intento === 4 || /ExposeHeaders/.test(e.message)) throw e;
                            await pausa(1500 * intento);
                        }
                    }

                    enviados += trozo.size;
                    hechas.push({ numero, etag });
                }

                await this.api(config.urls.completar, { clave: plan.clave, subida: plan.subida, partes: hechas });
                this.activa = null;
                return plan.clave;
            },

            cancelar() {
                this.cancelado = true;
                this.xhr?.abort();
            },

            quitar() {
                this.estado = 'inactivo';
                this.$wire.set(config.rutaNombre, null, false);
                this.$wire.set(config.rutaTamano, null, false);
                this.$wire.set(config.rutaClave, null);
            },
        };
    };
</script>
