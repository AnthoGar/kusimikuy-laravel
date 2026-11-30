@extends('layouts.dashboard')

@section('title', 'Alimentos Disponibles | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Alimentos disponibles para rescate</h1>
        <p>Solicita los lotes que tu comedor necesita antes de su hora límite de recojo.</p>
    </div>
</div>
{{-- Barra de filtros y urgencia --}}
<section class="lote-card" style="padding: 1.15rem; margin-bottom: 1.5rem;">
    @if (($urgentesCount ?? 0) > 0)
        <div style="background: rgba(239, 68, 68, 0.14); border: 1px solid rgba(239, 68, 68, 0.45); color: #fca5a5; padding: 0.65rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.9rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <span>
                <strong>Prioridad de rescate:</strong> Hay {{ $urgentesCount }} lote(s) que vencen entre hoy y mañana.
            </span>
            <a href="{{ route('comedor.catalogo', ['urgencia' => '48h']) }}" class="btn btn-sm" style="background: #ef4444; color: #fff; padding: 0.3rem 0.75rem; border-radius: 6px; text-decoration: none;">
                Ver urgentes
            </a>
        </div>
    @endif

    <form method="GET" action="{{ route('comedor.catalogo') }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 0.85rem; align-items: end;">
        <div>
            <label for="buscar" style="display: block; font-size: 0.82rem; margin-bottom: 0.3rem; opacity: 0.85;">Buscar alimento</label>
            <input
                type="text"
                id="buscar"
                name="buscar"
                value="{{ request('buscar') }}"
                placeholder="Ej. Papa, quinua, pan..."
                style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid rgba(255,255,255,0.18); background: rgba(15,23,42,0.6); color: inherit;"
            >
        </div>

        <div>
            <label for="categoria" style="display: block; font-size: 0.82rem; margin-bottom: 0.3rem; opacity: 0.85;">Categoría</label>
            <select
                id="categoria"
                name="categoria"
                style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid rgba(255,255,255,0.18); background: rgba(15,23,42,0.85); color: inherit;"
            >
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $cat)
                    <option value="{{ $cat->id }}" @selected((string) request('categoria') === (string) $cat->id)>
                        {{ $cat->nombre }}
                    </option>
                                    @php
                        $diasRestantes = $lote->fecha_caducidad
                            ? now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($lote->fecha_caducidad)->startOfDay(), false)
                            : null;
                    @endphp
                    
                    @if ($diasRestantes !== null)
                        @if ($diasRestantes <= 0)
                            <span style="background: rgba(239,68,68,0.2); color: #f87171; border: 1px solid rgba(239,68,68,0.45); padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600;">
                                Vence hoy
                            </span>
                        @elseif ($diasRestantes <= 2)
                            <span style="background: rgba(245,158,11,0.2); color: #fbbf24; border: 1px solid rgba(245,158,11,0.45); padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600;">
                                Vence en {{ $diasRestantes }} {{ $diasRestantes === 1 ? 'día' : 'días' }}
                            </span>
                        @else
                            <span style="background: rgba(16,185,129,0.16); color: #34d399; border: 1px solid rgba(16,185,129,0.35); padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem;">
                                Vence: {{ \Carbon\Carbon::parse($lote->fecha_caducidad)->format('d/m/Y') }}
                            </span>
                        @endif
                    @endif
                @endforeach
            </select>
        </div>

        <div>
            <label for="urgencia" style="display: block; font-size: 0.82rem; margin-bottom: 0.3rem; opacity: 0.85;">Urgencia / Condición</label>
            <select
                id="urgencia"
                name="urgencia"
                style="width: 100%; padding: 0.55rem 0.75rem; border-radius: 8px; border: 1px solid rgba(255,255,255,0.18); background: rgba(15,23,42,0.85); color: inherit;"
            >
                <option value="">Todos los disponibles</option>
                <option value="hoy" @selected(request('urgencia') === 'hoy')>Vencen hoy (Crítico)</option>
                <option value="48h" @selected(request('urgencia') === '48h')>Vencen en 48 horas</option>
                <option value="refrigerados" @selected(request('urgencia') === 'refrigerados')>Requieren refrigeración</option>
            </select>
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary" style="flex: 1; padding: 0.58rem 1rem;">
                Filtrar
            </button>
            @if (request()->hasAny(['buscar', 'categoria', 'urgencia']))
                <a href="{{ route('comedor.catalogo') }}" class="btn" style="padding: 0.58rem 0.85rem; border: 1px solid rgba(255,255,255,0.2); border-radius: 8px; text-decoration: none;">
                    Limpiar
                </a>
            @endif
        </div>
    </form>
</section>

<section class="dashboard-section">
    @forelse ($lotes as $lote)
        <article class="lote-card">
            @if ($lote->imagen)
                <img src="{{ asset('storage/' . $lote->imagen) }}" alt="{{ $lote->nombre }}" class="lote-image">
            @else
                <div class="lote-image-placeholder">Sin imagen</div>
            @endif

            <div class="lote-information">
                <div class="lote-title-row">
                    <h3>{{ $lote->nombre }}</h3>
                    <span class="lote-status lote-status-disponible">{{ ucfirst($lote->estado_conservacion) }}</span>
                </div>

                <p class="lote-category">{{ $lote->categoria->nombre }} • Donado por: {{ $lote->donante->name }}</p>
                <p>{{ $lote->descripcion ?: 'Sin descripción adicional.' }}</p>

                <div class="lote-details">
                    <span><strong>Disponible: {{ number_format((float) $lote->disponible_kg, 2) }} kg</strong></span>
                    <span>Recojo máx: {{ $lote->recojo_maximo->format('d/m/Y H:i') }}</span>
                    <span>Vence: {{ $lote->expiracion->format('d/m/Y H:i') }}</span>
                </div>

                <form action="{{ route('comedor.lotes.solicitar', $lote) }}" method="POST" class="lote-actions" style="align-items:center; gap:0.5rem; margin-top:1rem;">
                    @csrf
                    <input
                        type="number"
                        name="cantidad_kg"
                        step="0.01"
                        min="0.1"
                        max="{{ $lote->disponible_kg }}"
                        value="{{ $lote->disponible_kg }}"
                        required
                        style="width:120px;">
                    <span>kg</span>
                    <button type="submit" class="btn-primary">Solicitar rescate</button>
                </form>
            </div>
        </article>
    @empty
        <div class="lote-empty">
            <h3>No hay lotes disponibles en este momento</h3>
            <p>Vuelve pronto, nuestros donantes publican alimentos todos los días.</p>
        </div>
    @endforelse

    <div class="lote-pagination">{{ $lotes->links() }}</div>
</section>
@endsection
