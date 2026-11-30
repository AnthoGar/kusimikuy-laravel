<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">

    <title>@yield('title', 'Panel | KusiMikuy')</title>

    <meta name="theme-color" content="#05080a">

    <link rel="preload" href="{{ asset('fonts/space-grotesk-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

    <link rel="icon" href="{{ asset('img/logo.jpg') }}" type="image/jpeg">
    <link rel="stylesheet" href="{{ asset('css/kusimikuy.css') }}">

    @stack('styles')
</head>

<body class="dashboard-body">
    <div class="dashboard-layout">

        {{-- Barra lateral --}}
        <aside class="dashboard-sidebar">
            <a href="{{ route('home') }}" class="dashboard-brand">
                <img src="{{ asset('img/logo.jpg') }}" alt="Logo de KusiMikuy">
                <span>KusiMikuy</span>
            </a>

            <a href="{{ route('admin.lotes.index') }}" class="{{ request()->routeIs('admin.lotes.*') ? 'active' : '' }}">
                Revisión de alimentos
            </a>

            <div class="dashboard-user">
                <span class="dashboard-user-name">{{ auth()->user()->name }}</span>
                <span class="dashboard-user-role">{{ auth()->user()->role?->name ?? 'Sin rol' }}</span>
            </div>

            @include('components.dashboard.navegacion')

            <div class="dashboard-sidebar-footer">
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="dashboard-logout">Cerrar sesión</button>
                </form>
            </div>
        </aside>

        {{-- Contenido --}}
        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <span>Conectamos alimentos, creamos impacto.</span>
                <a href="{{ route('home') }}">← Volver al sitio</a>
            </header>

            <main class="dashboard-content">
                @if (session('success'))
                <div class="alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                <div class="alert-error">{{ session('error') }}</div>
                @endif
                @if (session('info'))
                <div class="alert-info">{{ session('info') }}</div>
                @endif
                @if ($errors->any())
                <div class="alert-error">
                    <ul>
                        @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    @stack('scripts')
</body>

</html>