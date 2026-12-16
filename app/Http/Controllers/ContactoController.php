<?php

namespace App\Http\Controllers;

use App\Mail\ContactoRecibido;
use App\Models\MensajeContacto;
use App\Support\Turnstile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactoController extends Controller
{
    public function create(): View
    {
        return view('publico.contacto', ['whatsapp' => config('estudio.whatsapp')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'mensaje' => ['required', 'string', 'min:10', 'max:3000'],
            'sitio_web' => ['nullable', 'max:0'], // trampa para robots: una persona no lo completa
            'cf-turnstile-response' => Turnstile::reglas(),
        ], Turnstile::mensajes());

        $mensaje = MensajeContacto::create(collect($datos)->only(['nombre', 'email', 'mensaje'])->all());

        Mail::to(config('estudio.email_contacto'))->send(new ContactoRecibido($mensaje));

        return redirect()->route('contacto')->with('estado', '¡Gracias! Recibimos tu mensaje y te respondemos a la brevedad.');
    }
}
