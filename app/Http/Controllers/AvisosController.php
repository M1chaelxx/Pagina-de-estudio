<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Preferencia de recibir avisos por correo (novedades, recordatorios y foro). Los correos de pagos y cuenta se envían siempre. */
class AvisosController extends Controller
{
    /** Enlace del pie de los correos (firmado): funciona sin iniciar sesión. */
    public function baja(User $usuario): View
    {
        $usuario->update(['avisos_por_correo' => false]);

        return view('auth.baja-avisos');
    }

    public function cambiar(Request $request): RedirectResponse
    {
        $recibir = $request->boolean('avisos_por_correo');
        $request->user()->update(['avisos_por_correo' => $recibir]);

        return back()->with('estado', $recibir ? 'Volverás a recibir avisos por correo.' : 'Dejaste de recibir avisos por correo. Seguirás recibiendo los de tus pagos y tu cuenta.');
    }
}
