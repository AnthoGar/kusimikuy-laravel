@extends('layouts.dashboard')

@section('title', 'Mis Rescates y Entregas | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Mis solicitudes de rescate</h1>
        <p>Haz seguimiento a tus pedidos y confirma la recepción cuando lleguen a tu comedor.</p>
    </div>
</div>


<section class="dashboard-section">
    @forelse ($solicitudes as $solicitud)
        <article class="lote-card">
            <div class="lote-information">
                <div class="lote-title-row">
                    <h3>{{ $solicitud->lote->nombre }} ({{ number_format($solicitud->cantidad_kg, 2) }} kg)</h3>
                    <span class="lote-status lote-status-{{ $solicitud->estado }}">
                        Solicitud: {{ ucfirst($solicitud->estado) }}
                    </span>
                </div>

                <p class="lote-category">Donante: {{ $solicitud->lote->donante->name }}</p>

                @php $cancelPendiente = $solicitud->cancelaciones->firstWhere('estado', 'pendiente'); @endphp

                @if ($solicitud->estado === 'pendiente')
                    <form action="{{ route('comedor.solicitudes.cancelar', $solicitud) }}" method="POST"
                        onsubmit="return confirm('¿Cancelar esta solicitud?')" style="margin-top:0.75rem;">
                        @csrf
                        <button type="submit" class="btn-secondary">Cancelar solicitud</button>
                    </form>
                @elseif ($solicitud->estado === 'aceptada' && optional($solicitud->traslado)->estado === 'pendiente')
                    @if ($cancelPendiente)
                        <p style="margin-top:0.5rem;">⏳ Pediste cancelar este rescate; esperando respuesta del donante.</p>
                    @else
                        <form action="{{ route('comedor.solicitudes.cancelar', $solicitud) }}" method="POST"
                            style="margin-top:0.75rem; display:flex; gap:0.5rem; flex-wrap:wrap;">
                            @csrf
                            <input type="text" name="razon" required minlength="5" maxlength="500"
                                placeholder="Motivo de la cancelación" style="flex:1; min-width:200px;">
                            <button type="submit" class="btn-secondary">Pedir cancelación</button>
                        </form>
                    @endif
                @endif

                @if ($solicitud->traslado)
                    <p>
                        <strong>Estado de traslado:</strong> {{ ucfirst(str_replace('_', ' ', $solicitud->traslado->estado)) }}
                        @if($solicitud->traslado->colaboradores->isNotEmpty())
                            • Trasladado por: {{ $solicitud->traslado->colaboradores->pluck('name')->join(', ') }}
                        @endif
                    </p>

                    {{-- Si el traslado está en camino, mostrar formulario para confirmar entrega --}}
                    @if ($solicitud->traslado->estado === 'en_camino')
                        <form action="{{ route('comedor.entregas.store', $solicitud->traslado) }}" method="POST" class="delivery-box">
                            @csrf
                            <strong>Confirmar recepción de alimentos:</strong>
                            <div class="delivery-fields">
                                <div>
                                    <label>Kg recibidos:</label>
                                    <input type="number" name="cantidad_recibida_kg" step="0.01" max="{{ $solicitud->cantidad_kg }}" value="{{ $solicitud->cantidad_kg }}" required style="width:110px;">
                                </div>
                                <div>
                                    <label>Conservación:</label>
                                    <select name="estado_conservacion" required>
                                        <option value="bueno">Bueno</option>
                                        <option value="regular">Regular</option>
                                        <option value="malo">Malo</option>
                                    </select>
                                </div>
                                <div>
                                    <label>Calidad (1-5):</label>
                                    <select name="calificacion_calidad">
                                        <option value="5">5 - Excelente</option>
                                        <option value="4">4 - Muy buena</option>
                                        <option value="3">3 - Aceptable</option>
                                        <option value="2">2 - Baja</option>
                                        <option value="1">1 - Mala</option>
                                    </select>
                                </div>
                            </div>
                            <input type="text" name="comentarios" placeholder="Comentarios opcionales sobre la entrega...">
                            <div>
                                <button type="submit" class="btn-primary">Confirmar entrega recibida</button>
                            </div>
                        </form>
                    @elseif ($solicitud->traslado->entrega)
                        <p class="text-ok" style="margin-top:0.5rem;">
                            ✓ Entregado el {{ $solicitud->traslado->entrega->recibido_at->format('d/m/Y H:i') }}
                            ({{ number_format($solicitud->traslado->entrega->cantidad_recibida_kg, 2) }} kg recibidos).
                        </p>
                    @endif
                @endif
            </div>
        </article>
    @empty
        <div class="lote-empty">
            <h3>Aún no has realizado solicitudes</h3>
            <a href="{{ route('comedor.catalogo') }}" class="btn-primary">Ver alimentos disponibles</a>
        </div>
    @endforelse

    <div class="lote-pagination">{{ $solicitudes->links() }}</div>
</section>
@endsection
