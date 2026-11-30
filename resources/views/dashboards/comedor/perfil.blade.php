@extends('layouts.dashboard')

@section('title', 'Datos del Comedor | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Perfil del Comedor Popular</h1>
        <p>Mantén actualizada la ubicación y capacidad de atención de tu comedor.</p>
    </div>
</div>



<section class="dashboard-section">
    <form action="{{ route('comedor.perfil.store') }}" method="POST" style="display:grid; gap:1rem; max-width:600px;">
        @csrf
        <div>
            <label><strong>Nombre del Comedor Popular *</strong></label><br>
            <input type="text" name="nombre" value="{{ old('nombre', $comedor->nombre ?? '') }}" required>
        </div>

        <div>
            <label><strong>Distrito *</strong></label><br>
            <input type="text" name="distrito" value="{{ old('distrito', $comedor->distrito ?? '') }}" required>
        </div>

        <div>
            <label><strong>Dirección exacta de entrega *</strong></label><br>
            <input type="text" name="direccion" value="{{ old('direccion', $comedor->direccion ?? '') }}" required>
        </div>

        <div>
            <label><strong>Raciones diarias atendidas *</strong></label><br>
            <input type="number" name="raciones_diarias" min="1" value="{{ old('raciones_diarias', $comedor->raciones_diarias ?? 50) }}" required>
        </div>

        <div>
            <label><strong>Persona de contacto</strong></label><br>
            <input type="text" name="nombre_contacto" value="{{ old('nombre_contacto', $comedor->nombre_contacto ?? auth()->user()->name) }}">
        </div>

        <div>
            <label>
                <input type="checkbox" name="tiene_refrigeracion" value="1" {{ old('tiene_refrigeracion', $comedor->tiene_refrigeracion ?? false) ? 'checked' : '' }}>
                El comedor cuenta con refrigeración para alimentos perecibles
            </label>
        </div>

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

        <div style="margin: 1rem 0;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                <label><strong>Ubicación exacta en el mapa (Cusco)</strong></label>
                <button type="button" id="btn-mi-ubicacion" class="btn-secondary" style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">
                    📍 Usar mi ubicación actual
                </button>
            </div>

            <div id="mapa-selector-comedor" style="height: 260px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15);"></div>
            <small style="opacity: 0.8;">Arrastra el marcador azul hasta la puerta del comedor para facilitar la entrega.</small>

            <input type="hidden" name="latitud" id="input-latitud" value="{{ old('latitud', $comedor->latitud ?? -13.53195) }}">
            <input type="hidden" name="longitud" id="input-longitud" value="{{ old('longitud', $comedor->longitud ?? -71.96746) }}">
        </div>

        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const latInput = document.getElementById('input-latitud');
                const lngInput = document.getElementById('input-longitud');
                const latInicial = parseFloat(latInput.value) || -13.53195;
                const lngInicial = parseFloat(lngInput.value) || -71.96746;

                const map = L.map('mapa-selector-comedor').setView([latInicial, lngInicial], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);

                const marker = L.marker([latInicial, lngInicial], {
                    draggable: true
                }).addTo(map);

                function actualizarCoords(lat, lng) {
                    latInput.value = lat.toFixed(7);
                    lngInput.value = lng.toFixed(7);
                }

                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    actualizarCoords(pos.lat, pos.lng);
                });

                map.on('click', (e) => {
                    marker.setLatLng(e.latlng);
                    actualizarCoords(e.latlng.lat, e.latlng.lng);
                });

                document.getElementById('btn-mi-ubicacion').addEventListener('click', () => {
                    if (!navigator.geolocation) return alert('Tu navegador no soporta geolocalización.');
                    navigator.geolocation.getCurrentPosition((pos) => {
                        const {
                            latitude,
                            longitude
                        } = pos.coords;
                        map.setView([latitude, longitude], 17);
                        marker.setLatLng([latitude, longitude]);
                        actualizarCoords(latitude, longitude);
                    }, () => alert('No se pudo obtener la ubicación. Arrastra el marcador manualmente.'));
                });
            });
        </script>

        <div>
            <button type="submit" class="btn-primary">Guardar datos del comedor</button>
        </div>
    </form>
</section>
@endsection