@extends('layouts.dashboard')

@section('title', 'Revisión de Alimentos | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Revisión y moderación de lotes</h1>
        <p>Supervisa las publicaciones de los donantes y rechaza o elimina lotes que incumplan las condiciones sanitarias.</p>
    </div>
</div>

<section class="dashboard-section">
    @forelse ($lotes as $lote)
    <article class="lote-card">
        <div class="lote-information">
            <div class="lote-title-row">
                <h3>
                    {{ $lote->nombre }}
                    ({{ number_format($lote->disponible_kg, 2) }} / {{ number_format($lote->cantidad_kg, 2) }} kg)
                </h3>
                <span class="lote-status lote-status-{{ $lote->estado }}">
                    {{ ucfirst($lote->estado) }}
                </span>
            </div>

            <p class="lote-category">
                <strong>Donante:</strong> {{ $lote->donante->name ?? 'Sin donante' }} ·
                <strong>Categoría:</strong> {{ $lote->categoria->nombre ?? 'Sin categoría' }}
            </p>

            @if ($lote->descripcion)
            <p>{{ $lote->descripcion }}</p>
            @endif

            <p>
                <strong>Conservación:</strong> {{ ucfirst($lote->estado_conservacion) }} ·
                <strong>Recojo máximo:</strong> {{ $lote->recojo_maximo->format('d/m/Y H:i') }} ·
                <strong>Expiración:</strong> {{ $lote->expiracion->format('d/m/Y H:i') }}
            </p>

            @if ($lote->imagen)
            @php
            $rutaLimpia = ltrim(preg_replace('#^storage/#', '', $lote->imagen), '/');
            @endphp
            <p style="margin-top: 0.5rem;">
                <a href="{{ asset('storage/' . $rutaLimpia) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary" style="font-size: 0.85rem; padding: 0.3rem 0.7rem;">
                    Ver fotografía adjunta ↗
                </a>
            </p>
            @endif

            <div class="lote-actions" style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.75rem;">
                @if ($lote->estado !== 'rechazado')
                <form action="{{ route('admin.lotes.rechazar', $lote) }}" method="POST"
                    onsubmit="return confirm('¿Rechazar este lote y retirarlo del catálogo de comedores?');">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-secondary">Rechazar lote</button>
                </form>
                @endif

                <form action="{{ route('admin.lotes.destroy', $lote) }}" method="POST"
                    onsubmit="return confirm('¿Eliminar este lote permanentemente? Esta acción no se puede deshacer.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Eliminar lote</button>
                </form>
            </div>
        </div>
    </article>
    @empty
    <div class="lote-empty">
        <h3>No hay lotes publicados</h3>
        <p>Aún no se han registrado alimentos en la plataforma.</p>
    </div>
    @endforelse

    <div class="lote-pagination">{{ $lotes->links() }}</div>
</section>
@endsection