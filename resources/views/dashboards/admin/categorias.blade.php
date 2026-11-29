@extends('layouts.dashboard')

@section('title', 'Categorías de alimentos | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Categorías de alimentos</h1>
        <p>Administra las categorías que los donantes usan al publicar un lote.</p>
    </div>
</div>

<section class="dashboard-section">
    <div class="dashboard-section-header">
        <h2>Nueva categoría</h2>
    </div>

    <form action="{{ route('admin.categorias.store') }}" method="POST" class="lote-actions" style="gap:0.5rem; flex-wrap:wrap;">
        @csrf
        <input type="text" name="nombre" placeholder="Nombre" required maxlength="80" style="padding:0.5rem;">
        <input type="text" name="descripcion" placeholder="Descripción (opcional)" maxlength="255" style="padding:0.5rem; min-width:260px;">
        <button type="submit" class="btn-primary">Crear categoría</button>
    </form>
</section>

<section class="dashboard-section">
    <div class="dashboard-section-header">
        <h2>Categorías registradas</h2>
        <span>{{ $categorias->count() }} categorías</span>
    </div>

    @foreach ($categorias as $categoria)
    <article class="lote-card">
        <div class="lote-information">
            <form action="{{ route('admin.categorias.update', $categoria) }}" method="POST" class="lote-actions" style="gap:0.5rem; flex-wrap:wrap;">
                @csrf
                @method('PUT')
                <input type="text" name="nombre" value="{{ $categoria->nombre }}" required maxlength="80" style="padding:0.5rem;">
                <input type="text" name="descripcion" value="{{ $categoria->descripcion }}" maxlength="255" style="padding:0.5rem; min-width:260px;">
                <span>{{ $categoria->lotes_count }} lotes</span>
                <button type="submit" class="btn-secondary">Guardar</button>
            </form>

            <form action="{{ route('admin.categorias.destroy', $categoria) }}" method="POST"
                onsubmit="return confirm('¿Eliminar esta categoría?')" style="margin-top:0.5rem;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-secondary">Eliminar</button>
            </form>
        </div>
    </article>
    @endforeach
</section>
@endsection