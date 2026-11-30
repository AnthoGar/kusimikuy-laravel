@extends('layouts.public')

@section('title', 'Iniciar sesión | KusiMikuy')

@section('content')
<section class="register-section">
    <div class="register-container">

        <div class="register-heading">
            <span class="register-eyebrow">QUÉ BUENO TENERTE DE VUELTA</span>
            <h1>Bienvenido a KusiMikuy</h1>
            <p>
                Inicia sesión para continuar formando parte
                de una comunidad que transforma alimentos en oportunidades.
            </p>
        </div>

        <div class="register-card login-card">

            @if ($errors->any())
            <div class="register-alert">
                @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
            </div>
            @endif

            <form action="{{ route('login.store') }}" method="POST">
                @csrf

                <div class="register-group">
                    <h2>Accede a tu cuenta</h2>
                    <p>Ingresa tus credenciales para continuar.</p>

                    <div class="register-field">
                        <label for="email">Correo electrónico</label>
                        <input
                            type="email"
                            name="email"
                            id="email"
                            value="{{ old('email') }}"
                            placeholder="ejemplo@correo.com"
                            autocomplete="email"
                            required
                            autofocus>
                    </div>

                    <div class="register-field">
                        <label for="password">Contraseña</label>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Ingresa tu contraseña"
                            autocomplete="current-password"
                            required>
                    </div>

                    <label class="login-remember">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1">
                        <span>Recordar mi sesión</span>
                    </label>
                </div>

                <button type="submit" class="register-button">
                    Iniciar sesión
                </button>

                <div class="demo-accounts-box" style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid rgba(255,255,255,0.12);">
                    <p style="font-size: 0.85rem; opacity: 0.8; margin-bottom: 0.75rem; text-align: center;">
                        <strong>Cuentas de demostración</strong> (haz clic para autocompletar)
                    </p>
                
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.65rem;">
                        <button type="button" class="demo-card-btn"
                            data-email="admin@kusimikuy.pe"
                            data-password="Admin@kusi2026"
                            style="text-align: left; padding: 0.65rem 0.8rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.04); color: inherit; cursor: pointer; transition: all 0.2s;">
                            <strong style="display: block; font-size: 0.9rem; color: #38bdf8;">Administrador</strong>
                            <span style="font-size: 0.75rem; opacity: 0.75; word-break: break-all;">admin@kusimikuy.pe</span>
                        </button>
                
                        <button type="button" class="demo-card-btn"
                            data-email="aaga2912@gmail.com"
                            data-password="Antho2912@kusicomedor"
                            style="text-align: left; padding: 0.65rem 0.8rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.04); color: inherit; cursor: pointer; transition: all 0.2s;">
                            <strong style="display: block; font-size: 0.9rem; color: #10b981;">Comedor Popular</strong>
                            <span style="font-size: 0.75rem; opacity: 0.75; word-break: break-all;">aaga2912@gmail.com</span>
                        </button>
                
                        <button type="button" class="demo-card-btn"
                            data-email="aaga291205@gmail.com"
                            data-password="Antho2912@kusi"
                            style="text-align: left; padding: 0.65rem 0.8rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.04); color: inherit; cursor: pointer; transition: all 0.2s;">
                            <strong style="display: block; font-size: 0.9rem; color: #f59e0b;">Donante</strong>
                            <span style="font-size: 0.75rem; opacity: 0.75; word-break: break-all;">aaga291205@gmail.com</span>
                        </button>
                
                        <button type="button" class="demo-card-btn"
                            data-email="72005720@continental.edu.pe"
                            data-password="Antho2912@kusicolaborador"
                            style="text-align: left; padding: 0.65rem 0.8rem; border-radius: 10px; border: 1px solid rgba(255,255,255,0.15); background: rgba(255,255,255,0.04); color: inherit; cursor: pointer; transition: all 0.2s;">
                            <strong style="display: block; font-size: 0.9rem; color: #a78bfa;">Colaborador</strong>
                            <span style="font-size: 0.75rem; opacity: 0.75; word-break: break-all;">72005720@continental.edu.pe</span>
                        </button>
                    </div>
                </div>

                <p class="register-login">
                    ¿Todavía no tienes una cuenta?
                    <a href="{{ route('register') }}">Regístrate aquí</a>
                </p>
            </form>
        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.querySelector('input[name="email"]');
    const passwordInput = document.querySelector('input[name="password"]');
    const demoButtons = document.querySelectorAll('.demo-card-btn');

    demoButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (emailInput) emailInput.value = btn.dataset.email;
            if (passwordInput) passwordInput.value = btn.dataset.password;

            demoButtons.forEach((b) => {
                b.style.borderColor = 'rgba(255,255,255,0.15)';
                b.style.background = 'rgba(255,255,255,0.04)';
            });

            btn.style.borderColor = '#10b981';
            btn.style.background = 'rgba(16, 185, 129, 0.12)';

            const submitBtn = document.querySelector('form button[type="submit"]');
            if (submitBtn) submitBtn.focus();
        });
    });
});
</script>
@endsection
