<?php

use App\Http\Controllers\ClaveController;
use App\Http\Controllers\RegistroController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('inicio');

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

    Route::view('/panel', 'panel')->name('panel');

    // Provisorio: en la Etapa 3 lo reemplaza el panel de administración (Filament).
    Route::view('/admin', 'admin')->middleware('role:admin')->name('admin');
});
