<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegistroController extends Controller
{
    public function create(): View
    {
        return view('auth.registro');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'cf-turnstile-response' => Turnstile::reglas(),
        ], Turnstile::mensajes());

        $usuario = User::create(collect($datos)->except('cf-turnstile-response')->all() + [
            'trial_hasta' => now()->addDays((int) config('estudio.dias_de_prueba', 7)),
        ]);
        $usuario->assignRole('alumno');

        $usuario->sendEmailVerificationNotification();

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
