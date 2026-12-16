@if (\App\Support\Turnstile::activo())
    <div>
        <div class="cf-turnstile" data-sitekey="{{ config('estudio.turnstile.site_key') }}" data-language="es"></div>
        @error('cf-turnstile-response')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
