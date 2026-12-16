<?php

use App\Http\Controllers\ArchivoEjercicioController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ClaseGratisController;
use App\Http\Controllers\ClaveController;
use App\Http\Controllers\ContactoController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\LeccionController;
use App\Http\Controllers\MateriaController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PortadaController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\SubidaVideoController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\VideoLeccionController;
use Illuminate\Support\Facades\Route;

// ---------- Sitio público ----------
Route::get('/', PortadaController::class)->name('inicio');
Route::get('/materias', [MateriaController::class, 'index'])->name('materias.index');
Route::get('/materias/{slug}', [MateriaController::class, 'show'])->name('materias.show');
Route::get('/materias/{slug}/clases/{leccion}', [LeccionController::class, 'show'])->whereNumber('leccion')->name('lecciones.show');
Route::get('/clases/{leccion}/video', VideoLeccionController::class)->whereNumber('leccion')->middleware('throttle:240,1')->name('lecciones.video');
Route::get('/clase-gratis', ClaseGratisController::class)->name('clase-gratis');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/contacto', [ContactoController::class, 'create'])->name('contacto');
Route::post('/contacto', [ContactoController::class, 'store'])->middleware('throttle:5,1')->name('contacto.enviar');

Route::post('/webhooks/mercadopago', MercadoPagoWebhookController::class)->name('webhooks.mercadopago');

// ---------- Cuentas ----------
Route::middleware('guest')->group(function () {
    Route::get('/registro', [RegistroController::class, 'create'])->name('registro');
    Route::post('/registro', [RegistroController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/ingresar', [SesionController::class, 'create'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/olvide-mi-clave', [ClaveController::class, 'solicitar'])->name('password.request');
    Route::post('/olvide-mi-clave', [ClaveController::class, 'enviarEnlace'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/restablecer-clave/{token}', [ClaveController::class, 'formulario'])->name('password.reset');
    Route::post('/restablecer-clave', [ClaveController::class, 'restablecer'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/salir', [SesionController::class, 'destroy'])->name('logout');
    Route::get('/panel', PanelController::class)->name('panel');

    // ---------- Zona del alumno ----------
    Route::post('/materias/{slug}/clases/{leccion}/completar', [LeccionController::class, 'completar'])->whereNumber('leccion')->name('lecciones.completar');
    Route::get('/ejercicios/{ejercicio}/archivos/{indice}', ArchivoEjercicioController::class)->whereNumber('indice')->name('ejercicios.archivo');
    Route::middleware('acceso')->group(function () {
        Route::get('/documentos', [DocumentoController::class, 'index'])->name('documentos.index');
        Route::get('/documentos/{documento}/descargar', [DocumentoController::class, 'descargar'])->name('documentos.descargar');
    });

    // ---------- Subida de videos (solo equipo) ----------
    Route::middleware(['role:admin|profesor', 'throttle:120,1'])->prefix('/videos/subida')->name('videos.subida.')->group(function () {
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
    Route::post('/suscripcion/{plan:clave}', [SuscripcionController::class, 'suscribir'])->middleware('throttle:10,1')->name('suscripcion.suscribir');
});
