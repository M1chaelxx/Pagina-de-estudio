<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use App\Models\Leccion;
use App\Models\Materia;
use Illuminate\Http\Response;

/** robots.txt y sitemap.xml con la dirección real del sitio. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $texto = "User-agent: *\n"
            .implode('', array_map(fn ($ruta) => "Disallow: {$ruta}\n", [
                '/admin', '/panel', '/suscripcion', '/documentos', '/videos', '/foro', '/materias/*/foro',
                '/verificar-correo', '/avisos', '/webhooks', '/salud', '/ingresar', '/registro', '/olvide-mi-clave', '/restablecer-clave',
            ]))
            .'Sitemap: '.rtrim((string) config('app.url'), '/')."/sitemap.xml\n";

        return response($texto, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public function sitemap(): Response
    {
        $urls = [
            [route('inicio'), null], [route('materias.index'), null], [route('clase-gratis'), null],
            [route('blog.index'), null], [route('contacto'), null],
        ];

        foreach (Materia::where('publicada', true)->get() as $materia) {
            $urls[] = [route('materias.show', $materia->slug), $materia->updated_at];
        }

        foreach (Leccion::where('publicada', true)->where('es_gratis', true)->whereHas('materia', fn ($q) => $q->where('publicada', true))->with('materia')->get() as $leccion) {
            $urls[] = [route('lecciones.show', [$leccion->materia->slug, $leccion->id]), $leccion->updated_at];
        }

        foreach (Articulo::visibles()->get() as $articulo) {
            $urls[] = [route('blog.show', $articulo->slug), $articulo->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$url, $fecha]) {
            $xml .= '  <url><loc>'.e($url).'</loc>'.($fecha ? '<lastmod>'.$fecha->toAtomString().'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }
}
