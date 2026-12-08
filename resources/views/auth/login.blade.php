<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | Beervana</title>
    <link rel="stylesheet" href="{{ asset('assets/css/admin-login.css') }}">
</head>
<body class="admin-login">
    <main class="login-card" aria-labelledby="login-title">
        <header class="login-header">
            <img src="{{ asset('assets/logo.jpeg') }}" class="login-logo" alt="Beervana" width="136" height="136">
            <h1 id="login-title">Iniciar sesión</h1>
            <p>Panel de administración</p>
        </header>

        @if (session('error'))
            <div class="login-alert" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="login-alert" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login') }}" method="post" class="login-form">
            @csrf
            <div class="login-field">
                <label for="email">Correo electrónico</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                    placeholder="Ingresá tu correo electrónico" autocomplete="username" required
                    @error('email') aria-invalid="true" @enderror>
            </div>
            <div class="login-field">
                <label for="password">Contraseña</label>
                <div class="login-password">
                    <input id="password" type="password" name="password" placeholder="Ingresá tu contraseña"
                        autocomplete="current-password" required
                        @error('password') aria-invalid="true" @enderror>
                    <button class="password-toggle" type="button" aria-label="Mostrar contraseña"
                        aria-controls="password" aria-pressed="false" hidden>
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path class="eye-slash" d="m4 4 16 16"/>
                        </svg>
                    </button>
                </div>
            </div>
            <button class="login-submit" type="submit">Ingresar</button>
        </form>
    </main>
    <script>
        const toggle = document.querySelector('.password-toggle');
        const password = document.getElementById('password');
        toggle.hidden = false;
        toggle.addEventListener('click', () => {
            const visible = password.type === 'password';
            password.type = visible ? 'text' : 'password';
            toggle.setAttribute('aria-pressed', String(visible));
            toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    </script>
</body>
</html>
