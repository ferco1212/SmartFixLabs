<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Software de gestion SaaS para talleres de reparacion de celulares. Administra tu flujo de trabajo, ordenes, clientes e inventario de la mejor manera con SmartFixLabs.">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <title>SmartFixLabs | Software de Gestion para Talleres de Reparacion</title>
    <link rel="canonical" href="{{ url('/') }}">

    @php
        $termsUrl = \Illuminate\Support\Facades\Route::has('legal.terms')
            ? route('legal.terms')
            : url('/terminos');
        $privacyUrl = \Illuminate\Support\Facades\Route::has('legal.privacy')
            ? route('legal.privacy')
            : url('/privacidad');

        $schemaData = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => 'SmartFixLabs',
                'url' => url('/'),
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'SmartFixLabs',
                'url' => url('/'),
                'logo' => asset('favicon.ico'),
                'sameAs' => [],
            ]
        ];

        $legacyStylesPath = public_path('css/styles.css');
        $stylesHref = asset('css/styles.css');

        if (file_exists(public_path('build/manifest.json'))) {
            $stylesHref = \Illuminate\Support\Facades\Vite::asset('resources/css/styles.css');
        } elseif (file_exists($legacyStylesPath)) {
            $stylesHref .= '?v=' . filemtime($legacyStylesPath);
        }
    @endphp
    <script type="application/ld+json">{!! json_encode($schemaData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="preload" href="{{ asset('vendor/fontawesome/css/all.min.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}"></noscript>
    <link rel="stylesheet" href="{{ $stylesHref }}">
</head>

<body class="landing-page">
    <a href="#contenido-principal" class="skip-link">Saltar al contenido principal</a>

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
                    <li class="nav-item"><a class="nav-link custom-nav-link active" href="#" aria-current="page">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="#funciones">Servicios</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="{{ route('tracking.index') }}">Rastrear Ticket</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="#marketplace-grid">Tiendas</a></li>
                    <li class="nav-item"><a class="nav-link custom-nav-link" href="#faq">FAQ</a></li>
                    <li class="nav-item ms-lg-2 mt-3 mt-lg-0">
                        <a href="{{ route('login') }}" class="btn btn-primary-glow btn-sm px-4 py-2 fw-bold text-uppercase tracking-wide" style="font-size: 0.85rem;">
                            <i class="fa-solid fa-right-to-bracket me-2" aria-hidden="true"></i>Iniciar Sesion
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main id="contenido-principal">
        <header class="hero-section landing-hero-section">
            <div class="hero-bg-circle landing-hero-bg-circle" aria-hidden="true"></div>
            <div class="hero-grid-overlay" aria-hidden="true"></div>
            <div class="container mt-5">
                <div class="row justify-content-center">
                    <div class="col-lg-9">
                        <div class="hero-pill mb-3 animate-fade-in-up">
                            <i class="fa-solid fa-rocket me-2" aria-hidden="true"></i>
                            El software definitivo para talleres y servicios tecnicos
                        </div>
                        <h1 class="display-3 fw-bold text-theme mb-4 animate-fade-in-up delay-100">Lleva la Gestion de tu Taller al Siguiente Nivel</h1>
                        
                        <div class="hero-text-box animate-fade-in-up delay-200 mb-5 text-start mx-auto p-4 rounded-4">
                            <p class="lead text-theme fw-normal mb-3" style="line-height: 1.6;">
                                <i class="fa-solid fa-star text-warning me-2 fs-5"></i>
                                <strong>Plataforma integral</strong> para administrar tu flujo de trabajo. Transforma el control de las reparaciones, clientes e inventario con una herramienta disenada a tu medida.
                            </p>
                            <div class="border-bottom border-theme opacity-25 mb-3"></div>
                            <p class="text-theme mb-0" style="font-size: 1.05rem; opacity: 0.9;">
                                Digitaliza tus ingresos de equipos, automatiza la comunicacion con tus clientes y aumenta la rentabilidad de tu negocio en un solo flujo.
                            </p>
                        </div>

                        <div class="d-flex gap-3 justify-content-center flex-wrap animate-fade-in-up delay-300">
                            <a href="#funciones" class="btn btn-primary-glow px-5 py-3 fs-5 fw-bold">
                                <i class="fa-solid fa-gears me-2" aria-hidden="true"></i>Ver Funciones
                            </a>
                            <a href="{{ route('register') }}" class="btn btn-outline-light px-5 py-3 fs-5 fw-bold">
                                <i class="fa-solid fa-laptop-code me-2" aria-hidden="true"></i>Probar Ahora
                            </a>
                        </div>
                        <div class="hero-stats mt-4">
                            <div class="hero-stat-item">
                                <span class="hero-stat-value">+500</span>
                                <span class="hero-stat-label">Talleres Activos</span>
                            </div>
                            <div class="hero-stat-item">
                                <span class="hero-stat-value">100%</span>
                                <span class="hero-stat-label">En la Nube</span>
                            </div>
                            <div class="hero-stat-item">
                                <span class="hero-stat-value">24/7</span>
                                <span class="hero-stat-label">Portal para Clientes</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <section id="funciones" class="py-5">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="fw-bold text-theme mb-2">Servicios</h2>
                    <p class="text-muted-theme landing-copy">Desde el ingreso del equipo hasta la entrega final y la venta de tus productos, te brindamos procesos organizados y automaticos.</p>
                </div>
                <div class="row g-4">
                    <div class="col-md-6 col-lg-3 animate-fade-in-up delay-100">
                        <article class="card-glass p-4 h-100 text-center feature-card">
                            <div class="mb-3"><i class="fa-solid fa-file-invoice fs-1 text-info" aria-hidden="true"></i></div>
                            <h2 class="h4 fw-bold text-theme">Gestion de Ordenes</h2>
                            <p class="text-muted-theme">Crea tickets de reparacion detallados y administra el historial de todos los equipos ingresados.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-lg-3 animate-fade-in-up delay-200">
                        <article class="card-glass p-4 h-100 text-center feature-card">
                            <div class="mb-3"><i class="fa-solid fa-satellite-dish fs-1 text-warning" aria-hidden="true"></i></div>
                            <h2 class="h4 fw-bold text-theme">Trazabilidad Online</h2>
                            <p class="text-muted-theme">Tus clientes pueden consultar el estado de su equipo en tiempo real mediante un codigo unico.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-lg-3 animate-fade-in-up delay-300">
                        <article class="card-glass p-4 h-100 text-center feature-card">
                            <div class="mb-3"><i class="fa-solid fa-boxes-stacked fs-1 text-success" aria-hidden="true"></i></div>
                            <h2 class="h4 fw-bold text-theme">Inventario y Taller</h2>
                            <p class="text-muted-theme">Controla tus piezas, organiza a tus tecnicos y mejora la eficiencia de tu equipo de trabajo.</p>
                        </article>
                    </div>
                    <div class="col-md-6 col-lg-3 animate-fade-in-up delay-400">
                        <article class="card-glass p-4 h-100 text-center feature-card">
                            <div class="mb-3"><i class="fa-solid fa-store fs-1 text-primary" aria-hidden="true"></i></div>
                            <h2 class="h4 fw-bold text-theme">Tu Tienda Online</h2>
                            <p class="text-muted-theme">Publica tus repuestos y accesorios. Comparte tu link personalizado para vender 24/7 a todo el mundo.</p>
                        </article>
                    </div>
                </div>
            </div>
        </section>

        <section id="flujo" class="py-5 landing-alt-section">
            <div class="container">
                <div class="text-center mb-5 animate-fade-in-up">
                    <h2 class="fw-bold text-theme mb-2">¿Como optimiza tu flujo de trabajo?</h2>
                    <p class="text-muted-theme landing-copy">Un proceso digital transparente y efectivo para tu centro de reparaciones.</p>
                </div>
                <div class="row g-4 position-relative">
                    <div class="d-none d-md-block position-absolute border-top border-info border-2 opacity-25" style="top: 25%; left: 15%; right: 15%; z-index: 0;"></div>
                    <div class="col-md-4 position-relative z-1 animate-fade-in-up delay-100">
                        <div class="text-center">
                            <div class="bg-card-theme text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3 border border-info shadow-lg" style="width: 70px; height: 70px; font-size: 1.8rem;">
                                <i class="fa-solid fa-desktop"></i>
                            </div>
                            <h3 class="h5 fw-bold text-theme">1. Registra el equipo</h3>
                            <p class="text-muted-theme small">El cliente llega al taller. Generas un ticket digital registrando el problema y se le asigna un codigo unico.</p>
                        </div>
                    </div>
                    <div class="col-md-4 position-relative z-1 animate-fade-in-up delay-200">
                        <div class="text-center">
                            <div class="bg-card-theme text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3 border border-info shadow-lg" style="width: 70px; height: 70px; font-size: 1.8rem;">
                                <i class="fa-solid fa-sliders"></i>
                            </div>
                            <h3 class="h5 fw-bold text-theme">2. Actualiza el estado</h3>
                            <p class="text-muted-theme small">Tus tecnicos registran avances o cotizaciones en el sistema. El cliente puede revisar esto desde su smartphone.</p>
                        </div>
                    </div>
                    <div class="col-md-4 position-relative z-1 animate-fade-in-up delay-300">
                        <div class="text-center">
                            <div class="bg-card-theme text-info rounded-circle d-inline-flex align-items-center justify-content-center mb-3 border border-info shadow-lg" style="width: 70px; height: 70px; font-size: 1.8rem;">
                                <i class="fa-solid fa-check-double"></i>
                            </div>
                            <h3 class="h5 fw-bold text-theme">3. Entrega y Cierra</h3>
                            <p class="text-muted-theme small">Notifica que esta listo, finaliza el ticket y manten el registro de tus servicios terminados de forma ordenada.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="marketplace" class="py-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-end mb-5 flex-wrap gap-3">
                    <div>
                        <h2 class="fw-bold text-theme">Tienda online</h2>
                        <p class="text-muted-theme mb-0">Explora talleres con tienda online publica y descubre sus catalogos destacados.</p>
                    </div>
                </div>

                @if(isset($publicStores) && $publicStores->count() > 0)
                    <div id="marketplace-grid" class="row g-4">
                        @foreach($publicStores as $store)
                            <div class="col-md-6 col-lg-4">
                                <article class="card-glass p-0 overflow-hidden d-flex flex-column h-100 feature-card">
                                    <div class="p-4 border-bottom border-light border-opacity-10 d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center gap-3">
                                            @if($store->profile_image_url)
                                                <img src="{{ $store->profile_image_url }}" alt="Logo {{ $store->display_store_name }}" class="rounded-circle border border-info" style="width: 45px; height: 45px; object-fit: cover;" loading="lazy" decoding="async">
                                            @else
                                                <div class="user-avatar shadow-sm d-flex align-items-center justify-content-center text-white fw-bold" style="width: 45px; height: 45px; border-radius: 50%; background: linear-gradient(to bottom right, var(--bs-primary), var(--bs-info));">
                                                    {{ strtoupper(substr($store->display_store_name, 0, 2)) }}
                                                </div>
                                            @endif
                                            <div>
                                                <h3 class="h6 fw-bold mb-0 text-theme">{{ $store->display_store_name }}</h3>
                                                <span class="text-muted small"><i class="fa-solid fa-store text-info"></i> Taller Verificado</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="p-4 flex-grow-1">
                                        <p class="text-muted small text-center mb-0">
                                            {{ Str::limit($store->public_bio ?? 'Visita esta tienda para conocer sus productos destacados y repuestos disponibles.', 80) }}
                                        </p>
                                        <p class="text-info small fw-bold text-center mt-3 mb-0">
                                            <i class="fa-solid fa-box-open me-1"></i>
                                            {{ $store->public_products_count ?? 0 }} productos publicados
                                        </p>
                                    </div>
                                    <div class="p-3 mt-auto border-top border-theme">
                                        <a href="{{ route('store.show', $store->store_slug) }}" class="btn btn-outline-info w-100" aria-label="Ver Tienda Online de {{ $store->display_store_name }}">Ver Tienda Online</a>
                                    </div>
                                </article>
                            </div>
                        @endforeach
                    </div>
                    <div class="text-center mt-4">
                        <a href="{{ route('store.index') }}" class="btn btn-outline-info px-4">
                            Ver Todas Las Tiendas
                        </a>
                    </div>
                @else
                    <div class="text-center py-4">
                        <p class="text-muted mb-3"><i class="fa-solid fa-boxes-stacked fs-1 opacity-50"></i></p>
                        <p class="text-muted-theme">Aun no hay tiendas de talleres asociados disponibles para mostrar.</p>
                    </div>
                @endif
            </div>
        </section>

        <section id="colaboradores" class="py-5 landing-alt-section">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="fw-bold text-theme">Talleres que confian en nosotros</h2>
                    <p class="text-muted-theme">Cientos de servicios tecnicos ya gestionan su flujo de trabajo con nuestra plataforma.</p>
                </div>

                @if(isset($publicProfiles) && $publicProfiles->count() > 0)
                    @php
                        $featuredProfiles = $publicProfiles->take(3);
                    @endphp
                    <div class="row g-4 justify-content-center">
                        @foreach($featuredProfiles as $profile)
                        <div class="col-md-6 col-lg-4">
                            <article class="card-glass h-100 p-4 feature-card text-center d-flex flex-column">
                                <div class="mb-3 d-flex justify-content-center">
                                    @if($profile->profile_image_url)
                                        <img src="{{ $profile->profile_image_url }}" alt="Perfil {{ $profile->name }}" class="rounded-circle border border-info" style="width: 64px; height: 64px; object-fit: cover;" loading="lazy" decoding="async">
                                    @else
                                        <div class="user-avatar shadow-sm">{{ strtoupper(substr($profile->name, 0, 2)) }}</div>
                                    @endif
                                </div>
                                <h3 class="h5 fw-bold text-theme mb-1">{{ $profile->display_store_name }}</h3>
                                <p class="text-info small mb-3"><span class="text-warning" aria-hidden="true">*</span> Taller Asociado</p>
                                <p class="text-muted-theme small mb-4 flex-grow-1 profile-bio-clamp">
                                    {{ $profile->public_bio ?: 'Servicio tecnico profesional que utiliza SmartFixLabs para garantizar su calidad.' }}
                                </p>
                                <a href="{{ route('profile.public', ['user' => $profile->id]) }}" class="btn btn-outline-info w-100 mt-auto" aria-label="Ver perfil de {{ $profile->name }}">
                                    <i class="fa-regular fa-id-card me-2" aria-hidden="true"></i>Ver Perfil
                                </a>
                            </article>
                        </div>
                        @endforeach
                    </div>
                    @if($publicProfiles->count() > 3)
                        <div class="text-center mt-4">
                            <a href="{{ route('store.index') }}" class="btn btn-outline-info px-4">
                                <i class="fa-solid fa-list me-2" aria-hidden="true"></i>Ver todos los talleres
                            </a>
                        </div>
                    @endif
                @else
                    <div class="text-center text-muted py-4">
                        <span class="d-block fs-1 mb-3 text-secondary" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                        <p>Unete a la red de talleres modernos y haz crecer tu negocio con nosotros.</p>
                        <a href="{{ route('register') }}" class="btn btn-primary-glow mt-2">Crear Cuenta Gratis</a>
                    </div>
                @endif
            </div>
        </section>

        <section id="faq" class="py-5 landing-alt-section">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <h2 class="fw-bold text-theme text-center mb-4">Preguntas Frecuentes</h2>
                        <p class="text-muted-theme text-center mb-5">
                            Resolvemos las inquietudes mas comunes sobre nuestra plataforma de gestion.
                        </p>
                        <div class="faq-grid">
                            <article class="card-glass p-4">
                                <h3 class="h5 text-theme">¿Tengo que instalar algo en mi PC?</h3>
                                <p class="text-muted-theme mb-0">No, nuestra plataforma es 100% en la nube. Solo necesitas un navegador web y conexion a internet.</p>
                            </article>
                            <article class="card-glass p-4">
                                <h3 class="h5 text-theme">¿Ofrecen un portal para mis clientes?</h3>
                                <p class="text-muted-theme mb-0">Si, cada reparacion genera un codigo con el que tu cliente puede revisar el estado de su equipo online.</p>
                            </article>
                            <article class="card-glass p-4">
                                <h3 class="h5 text-theme">¿Mi informacion y base de datos esta segura?</h3>
                                <p class="text-muted-theme mb-0">Completamente. Utilizamos servidores de alta seguridad y realizamos respaldos periodicos de tu informacion.</p>
                            </article>
                            <article class="card-glass p-4">
                                <h3 class="h5 text-theme">¿Es dificil adaptar esto a mi negocio?</h3>
                                <p class="text-muted-theme mb-0">Para nada, la interfaz esta disenada para ser ultra intuitiva, pensando exclusivamente en talleres de reparacion.</p>
                            </article>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-5">
            <div class="container animate-fade-in-up">
                <div class="card-glass cta-band p-4 p-lg-5 d-flex flex-column flex-lg-row align-items-start align-items-lg-center justify-content-between gap-3">
                    <div>
                        <h2 class="h3 text-theme mb-2">¿Listo para modernizar tu taller?</h2>
                        <p class="text-muted-theme mb-0">Crea tu cuenta, organiza tus ordenes y brindale a tus clientes la mejor experiencia.</p>
                    </div>
                    <a href="{{ route('register') }}" class="btn btn-primary-glow px-4 py-3 fw-bold" style="background-color: #1d4ed8; color: #ffffff; border-color: #1d4ed8; text-shadow: 0 1px 2px rgba(0,0,0,0.5);">Comenzar Ahora</a>
                </div>
            </div>
        </section>

        <footer class="py-5 mt-5 border-top border-secondary">
            <div class="container">
                <div class="row gy-4">
                    <div class="col-lg-4 col-md-6">
                        <a class="d-flex align-items-center gap-2 text-decoration-none mb-3" href="{{ route('home') }}">
                            <i class="fa-solid fa-microchip fa-xl text-info"></i>
                            <span class="fs-4 fw-bold text-theme">SmartFixLabs</span>
                        </a>
                        <p class="text-muted-theme small mb-0 pe-lg-4">
                            Transformando la administracion de los servicios tecnicos. Herramientas disenadas para agilizar tu flujo de trabajo de inicio a fin.
                        </p>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <h3 class="h5 text-theme mb-3">Navegacion</h3>
                        <ul class="list-unstyled text-muted-theme small">
                            <li class="mb-2"><a href="#funciones" class="text-decoration-none text-muted-theme hero-stat-label">Servicios</a></li>
                            <li class="mb-2"><a href="{{ route('tracking.index') }}" class="text-decoration-none text-muted-theme hero-stat-label">Seguimiento de Ticket</a></li>
                            <li class="mb-2"><a href="#marketplace-grid" class="text-decoration-none text-muted-theme hero-stat-label">Tiendas</a></li>
                            <li class="mb-2"><a href="#colaboradores" class="text-decoration-none text-muted-theme hero-stat-label">Talleres</a></li>
                            <li class="mb-2"><a href="#faq" class="text-decoration-none text-muted-theme hero-stat-label">FAQ</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <h3 class="h5 text-theme mb-3">Accesos Directos</h3>
                        <ul class="list-unstyled text-muted-theme small">
                            <li class="mb-2"><a href="{{ route('login') }}" class="text-decoration-none text-info fw-bold"><i class="fa-solid fa-right-to-bracket me-1"></i> Iniciar Sesion</a></li>
                            <li class="mb-2"><a href="{{ route('tracking.index') }}" class="text-decoration-none text-muted-theme hero-stat-label">Portal de Rastreo</a></li>
                            <li class="mb-2"><a href="{{ $termsUrl }}" class="text-decoration-none text-muted-theme hero-stat-label">Terminos del Servicio</a></li>
                            <li class="mb-2"><a href="{{ $privacyUrl }}" class="text-decoration-none text-muted-theme hero-stat-label">Politicas de Privacidad</a></li>
                        </ul>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <h3 class="h5 text-theme mb-3">Soporte</h3>
                        <ul class="list-unstyled text-muted-theme small">
                            <li class="mb-2"><i class="fa-solid fa-envelope me-2 text-info"></i> soporte@smartfixlabs.com</li>
                            <li class="mb-3"><i class="fa-solid fa-phone me-2 text-info"></i> +51 987 654 321</li>
                            <li class="d-flex gap-3 mt-3">
                                <a href="#" rel="nofollow" class="text-theme fs-5" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                                <a href="#" rel="nofollow" class="text-theme fs-5" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                                <a href="#" rel="nofollow" class="text-theme fs-5" aria-label="Tiktok"><i class="fa-brands fa-tiktok"></i></a>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-5 pt-4 border-top border-dark text-muted-theme small">
                    <p class="mb-2 mb-md-0">&copy; {{ date('Y') }} SmartFixLabs. Todos los derechos reservados.</p>
                    <p class="mb-0">Disenado para simplificar <i class="fa-solid fa-heart text-danger mx-1"></i> la administracion del taller.</p>
                </div>
            </div>
        </footer>
    </main>

    <!-- Boton Flotante WhatsApp -->
    <a href="https://wa.me/51987654321?text=Hola,%20quisiera%20consultar%20sobre%20el%20software" class="whatsapp-float animate-fade-in-up delay-300" target="_blank" rel="noopener noreferrer" aria-label="Contactar por WhatsApp">
        <i class="fa-brands fa-whatsapp"></i>
    </a>

    <script src="{{ asset('js/public-navbar.js') }}" defer></script>
</body>

</html>
