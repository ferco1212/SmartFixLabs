<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartFixLabs - Acceso Tecnicos</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- CSS (Vite) -->
    @vite(['resources/css/app.css', 'resources/css/styles.css'])

    <style>
        body {
            background: var(--bg-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .login-card {
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border-radius: 1rem;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            border: 1px solid var(--border-color);
            width: 100%;
            max-width: 560px;
            padding: 2rem;
            color: var(--text-main);
        }

        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(37, 99, 234, 0.25);
            border-color: var(--primary-color);
        }

        .demo-access-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
        }

        .demo-access-btn {
            text-align: left;
            border: 1px solid var(--border-color);
            color: var(--text-main);
            background: transparent;
            border-radius: 0.5rem;
            padding: 0.6rem 0.75rem;
        }

        .demo-access-btn small {
            display: block;
            color: var(--text-muted);
            font-size: 0.72rem;
            line-height: 1.1;
        }

        @media (max-width: 576px) {
            .demo-access-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <div class="login-card">
        <div class="text-center mb-4">
            <i class="fa-solid fa-microchip fa-3x text-primary mb-3"></i>
            <h4 class="fw-bold text-theme">Acceso Tecnicos</h4>
            <p class="text-muted-theme small">Ingresa tus credenciales para continuar</p>
        </div>

        @if(session('success'))
            <div class="alert alert-success small mb-4">
                <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
            </div>
        @endif

        <form id="loginForm">
            <div class="mb-3">
                <label for="email" class="form-label small fw-bold">Correo</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0">
                        <i class="fa-regular fa-user text-muted-theme"></i>
                    </span>
                    <input type="email" class="form-control form-control-theme border-start-0 ps-0" id="email"
                        placeholder="demo@example.com" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-bold">Contrasena</label>
                <div class="input-group">
                    <span class="input-group-text bg-card-theme border-theme border-end-0">
                        <i class="fa-solid fa-lock text-muted-theme"></i>
                    </span>
                    <input type="password" class="form-control form-control-theme border-start-0 border-end-0 ps-0"
                        id="password" placeholder="********" required>
                    <button class="btn btn-outline-secondary border-start-0 bg-card-theme border-theme" type="button"
                        id="togglePassword">
                        <i class="fa-regular fa-eye-slash" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="remember" id="rememberMe">
                    <label class="form-check-label small" for="rememberMe">
                        Recordarme
                    </label>
                </div>
                <a href="{{ route('password.request') }}" class="small text-decoration-none text-primary fw-bold">Olvidaste tu contrasena?</a>
            </div>

            <div class="d-grid mb-4">
                <button type="submit" class="btn btn-primary fw-bold py-2">Ingresar al Panel</button>
            </div>

            <div class="text-center small">
                <span class="text-muted-theme">No tienes cuenta?</span>
                <a href="{{ route('register') }}" class="text-decoration-none fw-bold ms-1">Registrate aqui</a>
            </div>
        </form>

        @if(!app()->environment('production'))
            <div class="mt-4 pt-3 border-top border-theme">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small text-theme">Accesos Demo por Plan</strong>
                    <span class="small text-muted-theme">Password: <code>password</code></span>
                </div>
                <div class="demo-access-grid">
                    <button type="button" class="demo-access-btn" data-demo-email="demo@example.com">
                        Demo Publica
                        <small>Vista limitada para demostracion</small>
                    </button>
                    <button type="button" class="demo-access-btn" data-demo-email="individual@example.com">
                        Plan Individual
                        <small>Uso personal sin equipo</small>
                    </button>
                    <button type="button" class="demo-access-btn" data-demo-email="teamowner@example.com">
                        Plan Teams (Dueno)
                        <small>Gestiona trabajadores y sub-cuentas</small>
                    </button>
                    <button type="button" class="demo-access-btn" data-demo-email="worker@example.com">
                        Plan Teams (Trabajador)
                        <small>Operacion diaria del taller</small>
                    </button>
                </div>
            </div>
        @endif

        <div class="mt-4 text-center">
            <a href="{{ url('/') }}" class="text-decoration-none small text-muted-theme">
                <i class="fa-solid fa-arrow-left me-1"></i> Volver a la Tienda
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const eyeIcon = document.querySelector('#eyeIcon');
        const loginForm = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const demoButtons = document.querySelectorAll('[data-demo-email]');

        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);

            if (type === 'text') {
                eyeIcon.classList.remove('fa-eye-slash');
                eyeIcon.classList.add('fa-eye');
            } else {
                eyeIcon.classList.remove('fa-eye');
                eyeIcon.classList.add('fa-eye-slash');
            }
        });

        demoButtons.forEach((button) => {
            button.addEventListener('click', () => {
                emailInput.value = button.dataset.demoEmail || '';
                passwordInput.value = 'password';
                emailInput.focus();
            });
        });

        loginForm.addEventListener('submit', async function (e) {
            e.preventDefault();

            const email = emailInput.value.trim();
            const pass = passwordInput.value.trim();
            const remember = document.getElementById('rememberMe').checked;
            const btn = this.querySelector('button[type="submit"]');
            const originalText = btn.innerText;

            btn.innerText = 'Verificando...';
            btn.disabled = true;

            try {
                const response = await fetch('{{ route("api.login", [], false) }}', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ email: email, password: pass, remember: remember })
                });

                const contentType = (response.headers.get('content-type') || '').toLowerCase();
                let data = {};

                if (contentType.includes('application/json')) {
                    data = await response.json();
                } else {
                    const rawBody = await response.text();
                    try {
                        data = JSON.parse(rawBody);
                    } catch {
                        data = {
                            message: rawBody?.trim() || null
                        };
                    }
                }

                if (response.ok && data.success) {
                    window.location.href = data.redirect || "{{ route('dashboard', [], false) }}";
                } else {
                    const fallbackMessage = response.status === 419
                        ? 'La sesion expiro. Recarga la pagina e intenta de nuevo.'
                        : 'Credenciales incorrectas';

                    alert('Error: ' + (data.message || fallbackMessage));
                }
            } catch (error) {
                console.error('Error:', error);
                alert('No se pudo conectar con el servidor. Verifica tu conexion e intenta de nuevo.');
            } finally {
                btn.innerText = originalText;
                btn.disabled = false;
            }
        });
    </script>
</body>

</html>
