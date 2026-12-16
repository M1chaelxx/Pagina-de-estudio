<?php

use App\Http\Controllers\ArchivoEjercicioController;
use App\Http\Controllers\AvisosController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ClaseGratisController;
use App\Http\Controllers\ClaveController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\ForoController;
use App\Http\Controllers\LeccionController;
use App\Http\Controllers\MateriaController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PortadaController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\SaludController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\SubidaVideoController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\VerificacionCorreoController;
use App\Http\Controllers\VideoLeccionController;
use Illuminate\Support\Facades\Route;

// ---------- Sitio público ----------
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('/salud', SaludController::class)->middleware('throttle:salud')->name('salud');
Route::get('/', PortadaController::class)->name('inicio');
Route::get('/materias', [MateriaController::class, 'index'])->name('materias.index');
Route::get('/materias/{slug}', [MateriaController::class, 'show'])->name('materias.show');
Route::get('/materias/{slug}/clases/{leccion}', [LeccionController::class, 'show'])->name('lecciones.show');
Route::get('/clases/{leccion}/video', VideoLeccionController::class)->middleware('throttle:video')->name('lecciones.video');
Route::get('/clase-gratis', ClaseGratisController::class)->name('clase-gratis');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/contacto', [ContactoController::class, 'create'])->name('contacto');
Route::post('/contacto', [ContactoController::class, 'store'])->middleware('throttle:contacto')->name('contacto.enviar');

// Enlaces de los correos (firmados; no necesitan sesión).
Route::get('/verificar-correo/{id}/{hash}', [VerificacionCorreoController::class, 'verificar'])->middleware(['signed:relative', 'throttle:verificar'])->name('verification.verify');
Route::get('/avisos/baja/{usuario}', [AvisosController::class, 'baja'])->middleware(['signed:relative', 'throttle:baja-avisos'])->name('avisos.baja');

Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class)->name('webhooks.mercadopago');

// ---------- Cuentas ----------
Route::middleware('guest')->group(function () {
    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:registro');

    Route::get('/ingresar', [SesionController::class, 'create'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'store'])->middleware('throttle:ingreso');

    Route::get('/olvide-mi-clave', [ClaveController::class, 'solicitar'])->name('password.request');
    Route::post('/olvide-mi-clave', [ClaveController::class, 'enviarEnlace'])->middleware('throttle:olvido')->name('password.email');
    Route::get('/restablecer-clave/{token}', [ClaveController::class, 'formulario'])->name('password.reset');
    Route::post('/restablecer-clave', [ClaveController::class, 'restablecer'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [SesionController::class, 'destroy'])->name('logout');
    Route::get('/panel', PanelController::class)->name('panel');
    Route::post('/panel/avisos', [AvisosController::class, 'cambiar'])->name('avisos.cambiar');

    // ---------- Confirmación del correo ----------
    Route::get('/verificar-correo', [VerificacionCorreoController::class, 'aviso'])->name('verification.notice');
    Route::post('/verificar-correo/reenviar', [VerificacionCorreoController::class, 'reenviar'])->middleware('throttle:reenviar-correo')->name('verification.send');

    // ---------- Zona del alumno ----------
    Route::post('/materias/{slug}/clases/{leccion}/completar', [LeccionController::class, 'completar'])->name('lecciones.completar');
    Route::get('/ejercicios/{ejercicio}/archivos/{indice}', ArchivoEjercicioController::class)->middleware('throttle:archivos-ejercicio')->name('ejercicios.archivo');
    Route::middleware('acceso')->group(function () {
        Route::get('/documentos', [DocumentoController::class, 'index'])->name('documentos.index');
        Route::get('/documentos/{documento}/descargar', [DocumentoController::class, 'descargar'])->middleware('throttle:descargas')->name('documentos.descargar');
    });

    // ---------- Foro (con acceso a la plataforma) ----------
    Route::middleware('acceso')->group(function () {
        Route::get('/materias/{slug}/foro', [ForoController::class, 'index'])->name('foro.index');
        Route::get('/materias/{slug}/foro/nueva', [ForoController::class, 'create'])->name('foro.crear');
        Route::post('/materias/{slug}/foro', [ForoController::class, 'store'])->middleware('throttle:foro-pregunta')->name('foro.guardar');
        Route::get('/materias/{slug}/foro/{hilo}', [ForoController::class, 'show'])->name('foro.hilo');
        Route::post('/materias/{slug}/foro/{hilo}/respuestas', [ForoController::class, 'responder'])->middleware('throttle:foro-respuesta')->name('foro.responder');

        Route::prefix('/foro')->name('foro.')->middleware('throttle:foro-acciones')->group(function () {
            Route::post('/respuestas/{respuesta}/solucion', [ForoController::class, 'solucion'])->name('solucion');
            Route::post('/respuestas/{respuesta}/ocultar', [ForoController::class, 'ocultarRespuesta'])->name('respuesta.ocultar');
            Route::post('/respuestas/{respuesta}/reportar', [ForoController::class, 'reportarRespuesta'])->name('respuesta.reportar');
            Route::delete('/respuestas/{respuesta}', [ForoController::class, 'eliminarRespuesta'])->name('respuesta.eliminar');
            Route::post('/hilos/{hilo}/fijar', [ForoController::class, 'fijar'])->name('fijar');
            Route::post('/hilos/{hilo}/cerrar', [ForoController::class, 'cerrar'])->name('cerrar');
            Route::post('/hilos/{hilo}/ocultar', [ForoController::class, 'ocultar'])->name('ocultar');
            Route::post('/hilos/{hilo}/reportar', [ForoController::class, 'reportarHilo'])->name('reportar');
            Route::delete('/hilos/{hilo}', [ForoController::class, 'eliminar'])->name('eliminar');
        });
    });

    // ---------- Subida de videos (solo equipo) ----------
    Route::middleware(['role:admin|profesor', 'throttle:subida-video'])->prefix('/videos/subida')->name('videos.subida.')->group(function () {
        Route::post('/', [SubidaVideoController::class, 'iniciar'])->name('iniciar');
        Route::post('/parte', [SubidaVideoController::class, 'parte'])->name('parte');
        Route::post('/completar', [SubidaVideoController::class, 'completar'])->name('completar');
        Route::post('/abortar', [SubidaVideoController::class, 'abortar'])->name('abortar');
        Route::post('/servidor', [SubidaVideoController::class, 'servidor'])->name('servidor');
    });

    // ---------- Suscripción ----------
    Route::get('/suscripcion', [SuscripcionController::class, 'index'])->name('suscripcion');
    Route::post('/suscripcion/cancelar', [SuscripcionController::class, 'cancelar'])->name('suscripcion.cancelar');
    Route::get('/suscripcion/retorno', [SuscripcionController::class, 'retorno'])->name('suscripcion.retorno');
    Route::post('/suscripcion/{plan:clave}', [SuscripcionController::class, 'suscribir'])->middleware(['verified', 'throttle:suscribir'])->name('suscripcion.suscribir');
});
