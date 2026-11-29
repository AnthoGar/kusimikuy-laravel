@extends('layouts.dashboard')

@section('title', 'Panel Administrador | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Supervisión e Impacto Global</h1>
        <p>Monitorea las operaciones, entregas reales y transparencia de KusiMikuy.</p>
    </div>
</div>

<section class="dashboard-stats">
    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Kilogramos rescatados</span>
        <strong>{{ number_format($impacto['kg_rescatados'], 2) }} kg</strong>
        <span class="dashboard-stat-description">Alimentos entregados con éxito</span>
    </article>

    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Entregas completadas</span>
        <strong>{{ $impacto['entregas_completadas'] }}</strong>
        <span class="dashboard-stat-description">Traslados finalizados</span>
    </article>

    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Comedores beneficiados</span>
        <strong>{{ $impacto['comedores_beneficiados'] }}</strong>
        <span class="dashboard-stat-description">Comedores con recepción activa</span>
    </article>

    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Usuarios / Lotes activos</span>
        <strong>{{ $totalUsuarios }} / {{ $lotesActivos }}</strong>
        <span class="dashboard-stat-description">Comunidad registrada y lotes vigentes</span>
    </article>
</section>
<section class="dashboard-stats">
    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Raciones complementadas</span>
        <strong>{{ number_format($impacto['raciones_complementadas']) }}</strong>
        <span class="dashboard-stat-description">ODS 2 · Hambre cero</span>
    </article>

    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">CO₂ evitado</span>
        <strong>{{ number_format($impacto['co2_evitado_kg'], 1) }} kg</strong>
        <span class="dashboard-stat-description">ODS 12 · Consumo responsable</span>
    </article>

    <article class="dashboard-stat-card">
        <span class="dashboard-stat-label">Tasa de rescate</span>
        <strong>{{ number_format($impacto['tasa_rescate'], 1) }}%</strong>
        <span class="dashboard-stat-description">{{ number_format($impacto['kg_rescatados'], 2) }} de {{ number_format($impacto['kg_publicados'], 2) }} kg publicados</span>
    </article>
</section>
@endsection
