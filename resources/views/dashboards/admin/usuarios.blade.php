@extends('layouts.dashboard')

@section('title', 'Usuarios y Roles | KusiMikuy')

@section('content')
<div class="dashboard-heading">
    <div>
        <h1>Gestión de usuarios</h1>
        <p>Aprueba o rechaza solicitudes de apertura de cuenta y supervisa los perfiles activos por rol.</p>
    </div>
</div>

@if (($pendientesCount ?? 0) > 0)
    <div class="alert-info" style="margin-bottom: 1rem;">
        Tienes <strong>{{ $pendientesCount }}</strong> {{ $pendientesCount === 1 ? 'solicitud de apertura de cuenta pendiente' : 'solicitudes de apertura de cuenta pendientes' }} de revisión.
    </div>
@endif

<section class="dashboard-section">
    @foreach ($usuarios as $usuario)
    <article class="lote-card">
        <div class="lote-information">
            <div class="lote-title-row">
                <h3>{{ $usuario->name }} ({{ $usuario->email }})</h3>
                <span class="lote-status {{ $usuario->is_active ? 'lote-status-disponible' : 'lote-status-pausado' }}">
                    {{ $usuario->is_active ? 'Activo' : 'Pendiente / Inactivo' }}
                </span>
            </div>

            <p class="lote-category">
                Rol: <strong>{{ $usuario->role?->name ?? 'Sin rol' }}</strong>
                @if ($usuario->phone)
                    · Teléfono: {{ $usuario->phone }}
                @endif
                · Registrado: {{ $usuario->created_at->format('d/m/Y H:i') }}
            </p>

            @if ($usuario->role?->slug === 'comedor' && $usuario->comedor)
                <p style="font-size: 0.9rem; opacity: 0.85;">
                    <strong>Comedor:</strong> {{ $usuario->comedor->nombre }} ({{ $usuario->comedor->distrito }} · {{ $usuario->comedor->direccion }}) ·
                    <strong>Raciones/día:</strong> {{ $usuario->comedor->raciones_diarias }}
                </p>
            @endif

            <div class="lote-actions" style="display: flex; gap: 0.75rem; flex-wrap: wrap; margin-top: 0.75rem;">
                @if (!$usuario->is_active)
                    <form action="{{ route('admin.usuarios.aprobar', $usuario) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-primary">
                            ✓ Aprobar cuenta
                        </button>
                    </form>

                    <form action="{{ route('admin.usuarios.rechazar', $usuario) }}" method="POST"
                          onsubmit="return confirm('¿Rechazar y eliminar esta solicitud de registro? Esta acción no se puede deshacer.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger">
                            ✕ Rechazar solicitud
                        </button>
                    </form>
                @else
                    <form action="{{ route('admin.usuarios.toggle', $usuario) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="btn-secondary">
                            Desactivar cuenta
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </article>
    @endforeach

    <div class="lote-pagination">{{ $usuarios->links() }}</div>
</section>
@endsection
