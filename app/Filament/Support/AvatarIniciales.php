<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Avatar con la inicial del nombre, generado aquí mismo (sin servicios externos). */
class AvatarIniciales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $nombre = trim((string) Filament::getNameForDefaultAvatar($record));
        $inicial = e(mb_strtoupper(mb_substr($nombre, 0, 1)) ?: '?');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="32" fill="#0ea5e9"/>'
            .'<text x="32" y="43" font-family="Arial, sans-serif" font-size="30" font-weight="700" fill="#fff" text-anchor="middle">'.$inicial.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
