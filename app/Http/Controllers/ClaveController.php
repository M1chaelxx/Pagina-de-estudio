<?php

namespace App\Http\Controllers;

use App\Support\Turnstile;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as ReglaClave;
use Illuminate\View\View;

class ClaveController extends Controller
{
    public function solicitar(): View
    {
        return view('auth.olvide-clave');
    }

    public function enviarEnlace(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email'], 'cf-turnstile-response' => Turnstile::reglas()], Turnstile::mensajes());

        Password::sendResetLink($request->only('email'));

        // Siempre la misma respuesta: no se revela si el correo está registrado o no.
        return back()->with('estado', 'Si ese correo está registrado, te enviamos un enlace para elegir una contraseña nueva. Revisa también el spam.');
    }

    public function formulario(Request $request, string $token): View
    {
        return view('auth.restablecer-clave', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function restablecer(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaClave::defaults()],
        ]);

        $estado = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($usuario, string $clave) {
                $usuario->forceFill([
                    'password' => Hash::make($clave),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($usuario));
            }
        );

        return $estado === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('estado', __($estado))
            : back()->withErrors(['email' => __($estado)]);
    }
}
