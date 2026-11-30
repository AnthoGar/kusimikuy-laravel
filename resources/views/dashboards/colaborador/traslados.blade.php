@extends('layouts.dashboard')

@section('title', 'Traslados y Rutas | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Traslados de alimentos</h1>
        <p>Postúlate a un traslado pendiente e inicia el recorrido cuando recojas el lote.</p>
    </div>
</div>


<section class="dashboard-section">
    @forelse ($traslados as $traslado)
    @php
    $estoyAsignado = $traslado->colaboradores->contains('id', auth()->id());
    @endphp

    <article class="lote-card">
        <div class="lote-information">
            <div class="lote-title-row">
                <h3>
                    {{ $traslado->solicitud->lote->nombre }}
                    ({{ number_format($traslado->solicitud->cantidad_kg, 2) }} kg)
                </h3>
                <span class="lote-status lote-status-{{ $traslado->estado }}">
                    {{ ucfirst(str_replace('_', ' ', $traslado->estado)) }}
                </span>
            </div>

            <p class="lote-category">
                <strong>Origen (Donante):</strong> {{ $traslado->solicitud->lote->donante->name }}
            </p>
            <p>
                <strong>Destino (Comedor):</strong> {{ $traslado->solicitud->comedor->nombre }} —
                {{ $traslado->solicitud->comedor->direccion }} ({{ $traslado->solicitud->comedor->distrito }})
            </p>
            <p>
                <strong>Recojo máximo:</strong> {{ $traslado->solicitud->lote->recojo_maximo->format('d/m/Y H:i') }}
            </p>

            @if ($traslado->colaboradores->isNotEmpty())
            <p style="margin-top:0.5rem;">
                <strong>Voluntarios asignados:</strong> {{ $traslado->colaboradores->pluck('name')->join(', ') }}
            </p>
            @endif

            <div class="lote-actions">
                @if ($traslado->estado === 'pendiente' && !$estoyAsignado)
                <form action="{{ route('colaborador.traslados.asignar', $traslado) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-primary">Asignarme este traslado</button>
                </form>
                @endif

                @if ($traslado->estado === 'pendiente' && $estoyAsignado)
                <form action="{{ route('colaborador.traslados.iniciar', $traslado) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-primary">Ya recogí el lote — Iniciar traslado</button>
                </form>
                @endif

                @if ($traslado->estado === 'en_camino' && $estoyAsignado)
                <span class="text-ok">
                    En camino hacia el comedor. El comedor confirmará al recibir.
                </span>
                @endif

                <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

                @if ($estoyAsignado && in_array($traslado->estado, ['pendiente', 'en_camino']))
                @php
                    $origenLat = -13.52264;
                    $origenLng = -71.96734;
                    $destinoLat = $traslado->solicitud->comedor->latitud ?? -13.53195;
                    $destinoLng = $traslado->solicitud->comedor->longitud ?? -71.95500;
                @endphp
            
                <div style="margin-top: 1rem; border-radius: 12px; overflow: hidden; border: 1px solid rgba(255,255,255,0.12);">
                    <div
                        id="mapa-traslado-{{ $traslado->id }}"
                        class="mapa-ruta-osm"
                        data-origen-lat="{{ $origenLat }}"
                        data-origen-lng="{{ $origenLng }}"
                        data-destino-lat="{{ $destinoLat }}"
                        data-destino-lng="{{ $destinoLng }}"
                        data-comedor="{{ $traslado->solicitud->comedor->nombre }}"
                        style="width: 100%; height: 260px;"
                    ></div>
            
                    <div style="padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; background: rgba(255,255,255,0.03);">
                        <span id="ruta-info-{{ $traslado->id }}" style="font-size: 0.9rem;">
                            Calculando ruta por calles de Cusco...
                        </span>
            
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <button
                                type="button"
                                class="btn-secondary btn-ubicacion-colaborador"
                                data-target="{{ $traslado->id }}"
                                style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"
                            >
                                📍 Usar mi ubicación actual
                            </button>
            
                            <a
                                id="gps-link-{{ $traslado->id }}"
                                href="https://www.google.com/maps/dir/?api=1&origin={{ $origenLat }},{{ $origenLng }}&destination={{ $destinoLat }},{{ $destinoLng }}&travelmode=driving"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn-secondary"
                                style="font-size: 0.85rem; padding: 0.35rem 0.75rem;"
                            >
                                Abrir navegación GPS ↗
                            </a>
                        </div>
                    </div>
                </div>
            @endif
            </div>
        </div>
    </article>
    @empty
    <div class="lote-empty">
        <h3>No hay traslados registrados</h3>
        <p>Cuando un donante acepte una solicitud de rescate aparecerá aquí.</p>
    </div>
    @endforelse

    <div class="lote-pagination">{{ $traslados->links() }}</div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapasInstancias = {};

    async function trazarRuta(id) {
        const inst = mapasInstancias[id];
        if (!inst) return;

        const { map, origenMarker, oLat, oLng, dLat, dLng, comedor, info, gpsLink } = inst;

        origenMarker.setLatLng([oLat, oLng]);

        if (gpsLink) {
            gpsLink.href = `https://www.google.com/maps/dir/?api=1&origin=${oLat},${oLng}&destination=${dLat},${dLng}&travelmode=driving`;
        }

        if (inst.polyline) {
            map.removeLayer(inst.polyline);
        }

        info.textContent = 'Calculando ruta óptima...';

        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${oLng},${oLat};${dLng},${dLat}?overview=full&geometries=geojson`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.routes && data.routes.length) {
                const route = data.routes[0];
                const km = (route.distance / 1000).toFixed(2);
                const min = Math.max(1, Math.round(route.duration / 60));

                const coords = route.geometry.coordinates.map(c => [c[1], c[0]]);
                inst.polyline = L.polyline(coords, { color: '#10b981', weight: 5 }).addTo(map);
                map.fitBounds(inst.polyline.getBounds(), { padding: [30, 30] });

                info.textContent = `Distancia: ${km} km · Tiempo aprox.: ${min} min`;
            } else {
                info.textContent = `Destino: ${comedor}`;
            }
        } catch (e) {
            info.textContent = `Destino: ${comedor}`;
        }
    }

    document.querySelectorAll('.mapa-ruta-osm').forEach((el) => {
        const id = el.id.replace('mapa-traslado-', '');
        const oLat = parseFloat(el.dataset.origenLat);
        const oLng = parseFloat(el.dataset.origenLng);
        const dLat = parseFloat(el.dataset.destinoLat);
        const dLng = parseFloat(el.dataset.destinoLng);
        const comedor = el.dataset.comedor;

        const map = L.map(el).setView([(oLat + dLat) / 2, (oLng + dLng) / 2], 14);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const origenMarker = L.marker([oLat, oLng])
            .addTo(map)
            .bindPopup('<strong>Punto de partida</strong>');

        L.marker([dLat, dLng])
            .addTo(map)
            .bindPopup('<strong>Destino:</strong> ' + comedor);

        mapasInstancias[id] = {
            map,
            origenMarker,
            polyline: null,
            oLat,
            oLng,
            dLat,
            dLng,
            comedor,
            info: document.getElementById('ruta-info-' + id),
            gpsLink: document.getElementById('gps-link-' + id),
        };

        trazarRuta(id);
    });

    document.querySelectorAll('.btn-ubicacion-colaborador').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.target;
            const inst = mapasInstancias[id];
            if (!inst) return;

            if (!navigator.geolocation) {
                alert('Tu navegador no soporta geolocalización.');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Obteniendo GPS...';

            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    inst.oLat = pos.coords.latitude;
                    inst.oLng = pos.coords.longitude;
                    inst.origenMarker.setPopupContent('<strong>Tu ubicación actual</strong>').openPopup();
                    trazarRuta(id);

                    btn.disabled = false;
                    btn.textContent = '📍 Ubicación actualizada';
                },
                () => {
                    alert('No se pudo obtener tu ubicación. Verifica los permisos de GPS en tu navegador.');
                    btn.disabled = false;
                    btn.textContent = '📍 Usar mi ubicación actual';
                },
                { enableHighAccuracy: true, timeout: 10000 }
            );
        });
    });
});
</script>

@endsection
