<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SesionController extends Controller
{
    public function create(): View
    {
        return view('auth.ingresar');
    }

    public function store(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Máximo 5 intentos fallidos por correo desde la misma conexión: frena el adivinar contraseñas.
        $clave = 'ingreso:'.Str::lower($credenciales['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos e inténtalo de nuevo.',
            ]);
        }

        if (! Auth::attempt($credenciales, $request->boolean('remember'))) {
            RateLimiter::hit($clave, 60);

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($clave);
        $request->session()->regenerate();

        return redirect()->to($this->destino($request));
    }

    /**
     * A dónde ir después de ingresar: a la página que se había pedido, salvo que sea la administración
     * y la cuenta no sea del equipo (un enlace guardado de otra sesión no debe llevar a un error de acceso).
     */
    private function destino(Request $request): string
    {
        $panel = route('panel');
        $pedido = $request->session()->pull('url.intended');

        if (! $pedido) {
            return $panel;
        }

        $ruta = parse_url($pedido, PHP_URL_PATH) ?? '';

        if (str_starts_with($ruta, '/admin') && ! $request->user()->hasAnyRole(['admin', 'profesor'])) {
            return $panel;
        }

        return $pedido;
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('estado', 'Cerraste sesión. ¡Hasta pronto!');
    }
}
