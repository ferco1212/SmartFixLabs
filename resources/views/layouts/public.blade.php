<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('meta_description', 'Marketplace publico de SmartFixLabs para talleres y catalogos de repuestos.')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <title>SmartFixLabs | @yield('title', 'Marketplace')</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    @vite(['resources/css/app.css', 'resources/css/styles.css'])
    @stack('styles')
</head>
<body class="landing-page">
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top landing-navbar py-3 transition-all">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 brand-hover" href="{{ route('home') }}" aria-label="Ir al inicio de SmartFixLabs">
                <div class="logo-icon-wrapper rounded-circle bg-dark border border-info d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="fa-solid fa-microchip text-info fs-5" aria-hidden="true"></i>
                </div>
                <span class="fs-4 fw-bold logo-text text-white">SmartFixLabs</span>
            </a>

            <button class="navbar-toggler border-0 shadow-none" type="button" id="navbarToggle" aria-label="Abrir menu" aria-controls="navbarNav" aria-expanded="false">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center gap-2 gap-lg-4">
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('home') }}">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('home') }}#funciones">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('home') }}#marketplace">Productos Online</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('home') }}#marketplace">Tiendas</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('home') }}#faq">FAQ</a></li>
                    <li class="nav-item ms-lg-2 mt-3 mt-lg-0">
                        <a href="{{ route('login') }}" class="btn btn-primary-glow btn-sm px-4 py-2 fw-bold text-uppercase tracking-wide" style="font-size: 0.85rem;">
                            <i class="fa-solid fa-right-to-bracket me-2" aria-hidden="true"></i>Iniciar Sesion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    @vite(['resources/js/public-navbar.js'])
    @stack('scripts')
</body>
</html>
