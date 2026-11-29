<?php

namespace App\Http\Controllers;

use App\Models\CategoriaAlimento;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD de categorías de alimentos (solo administrador).
 */
class AdminCategoriaController extends Controller
{
    public function index()
    {
        $categorias = CategoriaAlimento::withCount('lotes')->orderBy('nombre')->get();

        return view('dashboards.admin.categorias', compact('categorias'));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:categorias_alimentos,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        CategoriaAlimento::create($datos);

        return back()->with('success', 'Categoría creada.');
    }

    public function update(Request $request, CategoriaAlimento $categoria)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('categorias_alimentos', 'nombre')->ignore($categoria->id)],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $categoria->update($datos);

        return back()->with('success', 'Categoría actualizada.');
    }

    public function destroy(CategoriaAlimento $categoria)
    {
        if ($categoria->lotes()->exists()) {
            return back()->with('error', 'No se puede eliminar una categoría que tiene lotes asociados.');
        }

        $categoria->delete();

        return back()->with('success', 'Categoría eliminada.');
    }
}
