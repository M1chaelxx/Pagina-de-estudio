<?php

namespace App\Http\Controllers;

use App\Models\Articulo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $categoria = $request->query('categoria');

        $articulos = Articulo::visibles()
            ->when($categoria, fn ($q) => $q->where('categoria', $categoria))
            ->orderByDesc('publicado_en')->orderByDesc('id')
            ->paginate(9)->withQueryString();

        $categorias = Articulo::visibles()->whereNotNull('categoria')->distinct()->orderBy('categoria')->pluck('categoria');

        return view('publico.blog-index', compact('articulos', 'categorias', 'categoria'));
    }

    public function show(string $slug): View
    {
        $articulo = Articulo::visibles()->where('slug', $slug)->firstOrFail();

        return view('publico.blog-show', compact('articulo'));
    }
}
