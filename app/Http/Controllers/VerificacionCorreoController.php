<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerificacionCorreoController extends Controller
{
    /** Pantalla «Revisa tu correo». */
    public function aviso(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('panel');
        }

        return view('auth.verificar-correo');
    }

    /** Se abre desde el enlace del correo (firmado). Funciona aunque se abra en otro navegador o dispositivo. */
    public function verificar(Request $request, int $id, string $hash): RedirectResponse
    {
        $usuario = User::findOrFail($id);
        abort_unless(hash_equals(sha1($usuario->getEmailForVerification()), $hash), 403);

        if (! $usuario->hasVerifiedEmail()) {
            $usuario->markEmailAsVerified();

            // La prueba gratuita empieza a contar desde que confirma su correo.
            $inicio = now()->addDays((int) config('estudio.dias_de_prueba', 7));

            if ($usuario->trial_hasta === null || $usuario->trial_hasta->lt($inicio)) {
                $usuario->forceFill(['trial_hasta' => $inicio])->save();
            }

            event(new Verified($usuario));
        }

        $mensaje = '¡Correo confirmado! Ya puedes usar toda la plataforma.';

        return $request->user()?->is($usuario)
            ? redirect()->route('panel')->with('estado', $mensaje)
            : redirect()->route('login')->with('estado', '¡Correo confirmado! Ingresa para empezar.');
    }

    public function reenviar(Request $request): RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario->hasVerifiedEmail()) {
            return redirect()->route('panel');
        }

        $usuario->sendEmailVerificationNotification();

        return back()->with('estado', 'Te enviamos un correo nuevo. Revisa también la carpeta de spam.');
    }
}
