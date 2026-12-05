<div>
    <label for="{{ $nombre }}" class="mb-1 block text-sm font-semibold">{{ $etiqueta }}</label>
    <input id="{{ $nombre }}" name="{{ $nombre }}" type="{{ $tipo ?? 'text' }}"
           value="{{ ($tipo ?? 'text') === 'password' ? '' : old($nombre, $valor ?? '') }}"
           @if(!empty($autofocus)) autofocus @endif
           autocomplete="{{ $auto ?? 'off' }}" required
           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-200 @error($nombre) border-red-400 @enderror">
    @error($nombre)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
