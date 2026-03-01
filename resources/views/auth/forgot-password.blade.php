<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - SmartFixLabs</title>
    <!-- Fonts & Bootstrap (Same as login) -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/styles.css'])
    <style>
        body { background: var(--bg-dark); height: 100vh; display: flex; align-items: center; justifyContent: center; }
        .login-card {
            background: var(--bg-card); backdrop-filter: blur(10px); border-radius: 1rem;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3); border: 1px solid var(--border-color);
            width: 100%; max-width: 450px; padding: 2rem; color: var(--text-main);
        }
        .form-control:focus { box-shadow: 0 0 0 0.25rem rgba(37, 99, 234, 0.25); border-color: var(--primary-color); }
    </style>
</head>
<body>
    <div class="d-flex align-items-center justify-content-center w-100 h-100">
        <div class="login-card">
            <div class="text-center mb-4">
                <i class="fa-solid fa-key fa-3x text-warning mb-3"></i>
                <h4 class="fw-bold text-theme">Recuperar Acceso</h4>
                <p class="text-muted-theme small">Usa tu Clave de Recuperación Única</p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger mb-3">{{ session('error') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger mb-3">
                    <ul class="mb-0 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('password.recover.key') }}" method="POST">
                @csrf
                
                <div class="mb-3">
                    <label class="form-label small fw-bold">Correo Electrónico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-envelope text-muted-theme"></i></span>
                        <input type="email" name="email" class="form-control form-control-theme border-start-0 ps-0" placeholder="nombre@ejemplo.com" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Clave de Recuperación</label>
                    <div class="input-group">
                        <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-shield-halved text-muted-theme"></i></span>
                        <input type="text" name="recovery_key" class="form-control form-control-theme border-start-0 ps-0" placeholder="XXXX-XXXX-XXXX-XXXX" required>
                    </div>
                    <div class="form-text text-muted-theme small">Esta clave te fue entregada al registrarte.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Nueva Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-lock text-muted-theme"></i></span>
                        <input type="password" name="password" class="form-control form-control-theme border-start-0 ps-0" placeholder="Nueva contraseña" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-bold">Confirmar Nueva Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-check-double text-muted-theme"></i></span>
                        <input type="password" name="password_confirmation" class="form-control form-control-theme border-start-0 ps-0" placeholder="Confirmar contraseña" required>
                    </div>
                </div>

                <div class="d-grid mb-4">
                    <button type="submit" class="btn btn-warning fw-bold py-2 text-dark">Restablecer Contraseña</button>
                </div>

                <div class="text-center small">
                    <a href="{{ route('login') }}" class="text-decoration-none fw-bold text-muted-theme"><i class="fa-solid fa-arrow-left me-1"></i> Volver al Login</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
