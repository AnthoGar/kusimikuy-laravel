@extends('layouts.dashboard')

@section('title', 'Resumen General | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Panel de control general</h1>
        <p>Monitoreo en tiempo real del rescate de alimentos, impacto social y logística en Cusco.</p>
    </div>
</div>

{{-- Tarjetas KPI --}}
<section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
    <article class="lote-card" style="padding: 1.25rem; border-left: 4px solid #10b981;">
        <span style="font-size: 0.85rem; opacity: 0.75;">Alimentos rescatados</span>
        <h2 style="font-size: 1.85rem; margin: 0.35rem 0; color: #10b981;">
            {{ number_format($impacto['kilos_rescatados'] ?? 0, 1) }} kg
        </h2>
        <small style="opacity: 0.7;">Entregados a comedores populares</small>
    </article>

    <article class="lote-card" style="padding: 1.25rem; border-left: 4px solid #38bdf8;">
        <span style="font-size: 0.85rem; opacity: 0.75;">Raciones estimadas</span>
        <h2 style="font-size: 1.85rem; margin: 0.35rem 0; color: #38bdf8;">
            {{ number_format($impacto['raciones_estimadas'] ?? (($impacto['kilos_rescatados'] ?? 0) * 3)) }}
        </h2>
        <small style="opacity: 0.7;">Impacto nutricional generado</small>
    </article>

    <article class="lote-card" style="padding: 1.25rem; border-left: 4px solid #f59e0b;">
        <span style="font-size: 0.85rem; opacity: 0.75;">Lotes activos ahora</span>
        <h2 style="font-size: 1.85rem; margin: 0.35rem 0; color: #f59e0b;">
            {{ $lotesActivos }}
        </h2>
        <small style="opacity: 0.7;">Disponibles para solicitud</small>
    </article>

    <article class="lote-card" style="padding: 1.25rem; border-left: 4px solid #a78bfa;">
        <span style="font-size: 0.85rem; opacity: 0.75;">Usuarios / Traslados activos</span>
        <h2 style="font-size: 1.85rem; margin: 0.35rem 0; color: #a78bfa;">
            {{ $totalUsuarios }} <span style="font-size: 1rem; opacity: 0.75;">/ {{ $trasladosPendientes }} en curso</span>
        </h2>
        <small style="opacity: 0.7;">Comunidad y logística activa</small>
    </article>
</section>

{{-- Gráficos principales --}}
<section style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
    <article class="lote-card" style="padding: 1.25rem;">
        <h3 style="margin-bottom: 0.25rem;">Kilos por categoría</h3>
        <p style="font-size: 0.85rem; opacity: 0.7; margin-bottom: 1rem;">Distribución total ofertada por tipo de alimento</p>
        <div style="position: relative; height: 250px;">
            <canvas id="chartCategorias"></canvas>
        </div>
    </article>

    <article class="lote-card" style="padding: 1.25rem;">
        <h3 style="margin-bottom: 0.25rem;">Estado de los lotes</h3>
        <p style="font-size: 0.85rem; opacity: 0.7; margin-bottom: 1rem;">Disponibles, agotados, pausados y rechazados</p>
        <div style="position: relative; height: 250px;">
            <canvas id="chartEstados"></canvas>
        </div>
    </article>

    <article class="lote-card" style="padding: 1.25rem;">
        <h3 style="margin-bottom: 0.25rem;">Solicitudes (últimos 7 días)</h3>
        <p style="font-size: 0.85rem; opacity: 0.7; margin-bottom: 1rem;">Demanda diaria de los comedores populares</p>
        <div style="position: relative; height: 250px;">
            <canvas id="chartTendencia"></canvas>
        </div>
    </article>
</section>

{{-- Mapa Territorial de Cobertura en Cusco --}}
<section class="lote-card" style="padding: 1.25rem; margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.75rem;">
        <div>
            <h3 style="margin: 0;">Cobertura territorial en Cusco</h3>
            <p style="font-size: 0.85rem; opacity: 0.75; margin: 0;">
                Comedores populares activos ({{ $comedoresMapa->count() }} georreferenciados) y entregas en curso.
            </p>
        </div>

        <div style="display: flex; gap: 1rem; font-size: 0.82rem; flex-wrap: wrap;">
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="width: 11px; height: 11px; border-radius: 50%; background: #10b981; display: inline-block;"></span>
                Comedor abastecido
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="width: 11px; height: 11px; border-radius: 50%; background: #f59e0b; display: inline-block;"></span>
                Comedor sin entregas aún
            </span>
            <span style="display: inline-flex; align-items: center; gap: 0.35rem;">
                <span style="width: 11px; height: 11px; border-radius: 50%; background: #38bdf8; display: inline-block;"></span>
                Traslado activo
            </span>
        </div>
    </div>

    <div id="mapa-admin-cusco" style="width: 100%; height: 390px; border-radius: 10px; overflow: hidden; border: 1px solid rgba(255,255,255,0.12);"></div>
</section>

{{-- Últimas publicaciones --}}
<section class="lote-card" style="padding: 1.25rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; flex-wrap: wrap; gap: 0.5rem;">
        <div>
            <h3 style="margin: 0;">Últimos lotes publicados</h3>
            <p style="font-size: 0.85rem; opacity: 0.7; margin: 0;">Actividad reciente de los donantes</p>
        </div>
        <a href="{{ route('admin.lotes.index') }}" class="btn-secondary" style="font-size: 0.85rem;">
            Ir a moderación →
        </a>
    </div>

    <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.9rem;">
            <thead>
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.12); opacity: 0.75;">
                    <th style="padding: 0.65rem;">Alimento</th>
                    <th style="padding: 0.65rem;">Donante</th>
                    <th style="padding: 0.65rem;">Categoría</th>
                    <th style="padding: 0.65rem;">Disponible / Total</th>
                    <th style="padding: 0.65rem;">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ultimosLotes as $lote)
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.06);">
                        <td style="padding: 0.65rem;"><strong>{{ $lote->nombre }}</strong></td>
                        <td style="padding: 0.65rem;">{{ $lote->donante->name ?? 'N/A' }}</td>
                        <td style="padding: 0.65rem;">{{ $lote->categoria->nombre ?? 'Sin categoría' }}</td>
                        <td style="padding: 0.65rem;">{{ number_format($lote->disponible_kg, 1) }} / {{ number_format($lote->cantidad_kg, 1) }} kg</td>
                        <td style="padding: 0.65rem;">
                            <span class="lote-status lote-status-{{ $lote->estado }}">
                                {{ ucfirst($lote->estado) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="padding: 1rem; text-align: center; opacity: 0.7;">No hay lotes registrados todavía.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    Chart.defaults.color = 'rgba(255, 255, 255, 0.75)';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.08)';

    // 1. Gráfico de barras: Kilos por categoría
    const categoriasLabels = @json($kilosPorCategoria->pluck('nombre'));
    const categoriasData = @json($kilosPorCategoria->pluck('total_kg'));

    new Chart(document.getElementById('chartCategorias'), {
        type: 'bar',
        data: {
            labels: categoriasLabels.length ? categoriasLabels : ['Sin datos'],
            datasets: [{
                label: 'Kilogramos (kg)',
                data: categoriasData.length ? categoriasData : [0],
                backgroundColor: ['#10b981', '#38bdf8', '#f59e0b', '#a78bfa', '#ec4899', '#14b8a6'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. Gráfico de dona: Estado de los lotes
    const estadosRaw = @json($lotesPorEstado);
    const estadosLabels = Object.keys(estadosRaw).map(e => e.charAt(0).toUpperCase() + e.slice(1));
    const estadosData = Object.values(estadosRaw);
    const coloresEstado = {
        disponible: '#10b981',
        agotado: '#38bdf8',
        pausado: '#f59e0b',
        rechazado: '#ef4444'
    };

    new Chart(document.getElementById('chartEstados'), {
        type: 'doughnut',
        data: {
            labels: estadosLabels.length ? estadosLabels : ['Sin lotes'],
            datasets: [{
                data: estadosData.length ? estadosData : [1],
                backgroundColor: Object.keys(estadosRaw).length
                    ? Object.keys(estadosRaw).map(k => coloresEstado[k] || '#94a3b8')
                    : ['rgba(255,255,255,0.1)'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });

    // 3. Gráfico de línea: Solicitudes en los últimos 7 días
    new Chart(document.getElementById('chartTendencia'), {
        type: 'line',
        data: {
            labels: @json($fechasUltimos7Dias),
            datasets: [{
                label: 'Solicitudes',
                data: @json($conteosUltimos7Dias),
                borderColor: '#38bdf8',
                backgroundColor: 'rgba(56, 189, 248, 0.15)',
                fill: true,
                tension: 0.35,
                pointRadius: 4,
                pointBackgroundColor: '#38bdf8'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            }
        }
    });
});
</script>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const comedores = @json($comedoresMapa);
    const trasladosActivos = @json($trasladosActivosMapa);

    const map = L.map('mapa-admin-cusco').setView([-13.52264, -71.96734], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const bounds = [];

    // 1. Marcadores circulares por cada comedor (tamaño proporcional a raciones diarias)
    comedores.forEach((c) => {
        const tieneApoyo = c.entregas > 0;
        const color = tieneApoyo ? '#10b981' : '#f59e0b';
        const radio = Math.min(22, Math.max(9, Math.round(c.raciones_diarias / 12)));

        const marker = L.circleMarker([c.lat, c.lng], {
            radius: radio,
            fillColor: color,
            color: '#ffffff',
            weight: 2,
            opacity: 1,
            fillOpacity: 0.85
        }).addTo(map);

        marker.bindPopup(`
            <div style="color: #111827; min-width: 190px;">
                <strong style="font-size: 0.95rem;">${c.nombre}</strong><br>
                <span style="font-size: 0.8rem; color: #4b5563;">${c.distrito} · ${c.direccion}</span>
                <hr style="margin: 6px 0; border-color: #e5e7eb;">
                <div style="font-size: 0.82rem;">
                    <strong>Raciones/día:</strong> ${c.raciones_diarias}<br>
                    <strong>Refrigeración:</strong> ${c.refrigeracion ? 'Sí' : 'No'}<br>
                    <strong>Rescates entregados:</strong> ${c.entregas}
                </div>
            </div>
        `);

        bounds.push([c.lat, c.lng]);
    });

    // 2. Indicador de traslados activos en curso
    trasladosActivos.forEach((t) => {
        const pulseMarker = L.circleMarker([t.lat, t.lng], {
            radius: 6,
            fillColor: '#38bdf8',
            color: '#0284c7',
            weight: 2,
            fillOpacity: 1
        }).addTo(map);

        pulseMarker.bindPopup(`
            <div style="color: #111827; min-width: 190px;">
                <strong style="color: #0284c7;">🚚 Traslado #${t.id} (${t.estado.replace('_', ' ')})</strong><br>
                <div style="font-size: 0.82rem; margin-top: 4px;">
                    <strong>Destino:</strong> ${t.comedor}<br>
                    <strong>Carga:</strong> ${t.alimento} (${t.cantidad_kg} kg)<br>
                    <strong>Colaborador:</strong> ${t.colaborador}
                </div>
            </div>
        `);
    });

    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    }
});
</script>
@endpush
