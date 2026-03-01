<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - SmartFixLabs</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- CSS (Vite) -->
    @vite(['resources/css/app.css', 'resources/css/styles.css'])
    <style>
        body {
            background: var(--bg-dark);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-color);
            width: 100%;
            max-width: 450px;
            padding: 2rem;
            color: var(--text-main);
        }
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(37, 99, 234, 0.25);
            border-color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="fa-solid fa-user-plus fa-3x text-success mb-3"></i>
            <h4 class="fw-bold text-theme">Crear Cuenta</h4>
            <p class="text-muted-theme small">Únete a SmartFixLabs</p>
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

        <form action="{{ route('register') }}" method="POST">
            @csrf
            
            <div class="mb-3">
                <label class="form-label small fw-bold">Nombre Completo</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-user text-muted-theme"></i></span>
                    <input type="text" name="name" class="form-control form-control-theme border-start-0 ps-0" placeholder="Tu Nombre" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Correo Electrónico</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-envelope text-muted-theme"></i></span>
                    <input type="email" name="email" class="form-control form-control-theme border-start-0 ps-0" placeholder="nombre@ejemplo.com" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Clave de Licencia (Opcional)</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-certificate text-warning"></i></span>
                    <input type="text" name="license_key" class="form-control form-control-theme border-start-0 ps-0 text-uppercase" placeholder="AAAA-BBBB-CCCC-DDDD">
                </div>
                <div class="form-text text-muted-theme small">Si tienes una licencia comprada, ingrésala aquí.</div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-lock text-muted-theme"></i></span>
                    <input type="password" name="password" class="form-control form-control-theme border-start-0 ps-0" placeholder="••••••••" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold">Confirmar Contraseña</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0"><i class="fa-solid fa-check-double text-muted-theme"></i></span>
                    <input type="password" name="password_confirmation" class="form-control form-control-theme border-start-0 ps-0" placeholder="••••••••" required>
                </div>
            </div>

            <div class="d-grid mb-4">
                <button type="submit" class="btn btn-success fw-bold py-2">Registrarse</button>
            </div>

            <div class="text-center small">
                <span class="text-muted-theme">¿Ya tienes cuenta?</span>
                <a href="{{ route('login') }}" class="text-decoration-none fw-bold ms-1 text-primary">Inicia Sesión</a>
            </div>
        </form>
    </div>
</body>
</html>
