<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'SmartFixLabs: sistema de gestion para reparacion, inventario, ventas y seguimiento de servicios tecnicos.')">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <title>SmartFixLabs - @yield('title', 'Sistema')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <!-- CSS (Vite) -->
    @vite(['resources/css/app.css', 'resources/css/styles.css'])
    @php
        $layoutUser = auth()->user();
        $dashboardAccentColor = null;
        $dashboardBackgroundUrl = null;

        if ($layoutUser) {
            $candidateAccent = trim((string) ($layoutUser->dashboard_accent_color ?? ''));
            if ($candidateAccent !== '' && preg_match('/^#(?:[A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $candidateAccent) === 1) {
                $dashboardAccentColor = $candidateAccent;
            }

            $dashboardBackgroundUrl = $layoutUser->dashboard_background_url;
        }
    @endphp
    @if($dashboardAccentColor || $dashboardBackgroundUrl)
        <style>
            @if($dashboardAccentColor)
                :root {
                    --primary-color: {{ $dashboardAccentColor }};
                    --accent-color: {{ $dashboardAccentColor }};
                }

                body.app-shell .nav-link:hover,
                body.app-shell .nav-link.active {
                    border-left-color: {{ $dashboardAccentColor }};
                }
            @endif

            @if($dashboardBackgroundUrl)
                body.app-shell {
                    background-image: linear-gradient(rgba(15, 23, 42, 0.3), rgba(15, 23, 42, 0.35)), url('{{ $dashboardBackgroundUrl }}') !important;
                    background-size: cover !important;
                    background-position: center !important;
                    background-attachment: fixed !important;
                }
            @endif
        </style>
    @endif
    @stack('styles')
</head>

<body class="app-shell"
    data-presence-url="{{ route('presence.ping') }}"
    data-logout-url="{{ route('logout') }}"
    data-login-url="{{ route('login') }}"
    data-notifications-read-url="{{ route('notifications.mark-all-read') }}"
    data-user-id="{{ auth()->id() }}">
    @php
        $clientsActive = request()->routeIs('reception.*');
        $productsActive = request()->routeIs('inventory.*') || request()->routeIs('ecommerce.*');
        $salesActive = request()->routeIs('quotes.*');
        $repairsActive = request()->routeIs('repairs.*');
        $reportsActive = request()->routeIs('dashboard');
        $usersRolesActive = request()->routeIs('settings.users*') || request()->routeIs('admin.licenses*') || request()->routeIs('admin.roles*') || request()->routeIs('admin.users*');
        $settingsActive = request()->routeIs('settings.index') || request()->routeIs('settings.license*');
        $scheduledDeletionAt = $layoutUser?->scheduled_for_deletion_at;
        $scheduledDeletionDateLabel = null;
        $scheduledDeletionDaysRemaining = null;

        if ($scheduledDeletionAt !== null) {
            $scheduledDeletionDateLabel = $scheduledDeletionAt->format('d/m/Y H:i');
            $scheduledDeletionDaysRemaining = max(
                0,
                now()->startOfDay()->diffInDays($scheduledDeletionAt->copy()->startOfDay(), false)
            );
        }

        $realtimeNotificationsEnabled = config('broadcasting.default') === 'pusher'
            && filled((string) config('broadcasting.connections.pusher.key'));
    @endphp

    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="d-flex align-items-center gap-2 text-theme">
                <i class="fa-solid fa-microchip fa-xl text-info"></i>
                <span class="fs-5 fw-bold logo-text">SmartFixLabs</span>
            </div>
        </div>

        <div class="sidebar-nav-wrap">
            <ul class="nav flex-column sidebar-primary-nav">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link nav-dropdown-toggle {{ $clientsActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#sidebarClientsMenu" role="button" aria-expanded="{{ $clientsActive ? 'true' : 'false' }}"
                        aria-controls="sidebarClientsMenu">
                        <i class="fa-solid fa-users"></i>
                        <span class="menu-label">Clientes</span>
                        <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                    </a>
                    <div class="collapse submenu {{ $clientsActive ? 'show' : '' }}" id="sidebarClientsMenu">
                        <a href="{{ route('reception.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('reception.*') ? 'active' : '' }}">Recepcion</a>
                        <a href="{{ route('customers.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">Directorio</a>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link nav-dropdown-toggle {{ $productsActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#sidebarProductsMenu" role="button" aria-expanded="{{ $productsActive ? 'true' : 'false' }}"
                        aria-controls="sidebarProductsMenu">
                        <i class="fa-solid fa-boxes-stacked"></i>
                        <span class="menu-label">Productos</span>
                        <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                    </a>
                    <div class="collapse submenu {{ $productsActive ? 'show' : '' }}" id="sidebarProductsMenu">
                        <a href="{{ route('inventory.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">Inventario</a>
                        <a href="{{ route('ecommerce.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('ecommerce.*') ? 'active' : '' }}">Catalogo online</a>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link nav-dropdown-toggle {{ $salesActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#sidebarSalesMenu" role="button" aria-expanded="{{ $salesActive ? 'true' : 'false' }}"
                        aria-controls="sidebarSalesMenu">
                        <i class="fa-solid fa-cash-register"></i>
                        <span class="menu-label">Ventas</span>
                        <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                    </a>
                    <div class="collapse submenu {{ $salesActive ? 'show' : '' }}" id="sidebarSalesMenu">
                        <a href="{{ route('quotes.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('quotes.*') ? 'active' : '' }}">Cotizaciones</a>
                    </div>
                </li>

                <li class="nav-item">
                    <a class="nav-link nav-dropdown-toggle {{ $repairsActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#sidebarRepairsMenu" role="button" aria-expanded="{{ $repairsActive ? 'true' : 'false' }}"
                        aria-controls="sidebarRepairsMenu">
                        <i class="fa-solid fa-screwdriver-wrench"></i>
                        <span class="menu-label">Reparaciones</span>
                        <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                    </a>
                    <div class="collapse submenu {{ $repairsActive ? 'show' : '' }}" id="sidebarRepairsMenu">
                        <a href="{{ route('repairs.mine') }}"
                            class="nav-link submenu-link {{ request()->routeIs('repairs.mine') ? 'active' : '' }}">Mis reparaciones</a>
                        @if(Auth::check() && Auth::user()->can('repairs_list'))
                            <a href="{{ route('repairs.team') }}"
                                class="nav-link submenu-link {{ request()->routeIs('repairs.team') ? 'active' : '' }}">Reparaciones del taller</a>
                        @endif
                    </div>
                </li>

                <li class="nav-item">
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-chart-column"></i>
                        <span>Reportes</span>
                    </a>
                </li>

                @if(Auth::check() && Auth::user()->isSuperAdmin())
                    <li class="nav-item">
                        <a class="nav-link nav-dropdown-toggle {{ $usersRolesActive ? 'active' : '' }}" data-bs-toggle="collapse"
                            href="#sidebarUsersRolesMenu" role="button" aria-expanded="{{ $usersRolesActive ? 'true' : 'false' }}"
                            aria-controls="sidebarUsersRolesMenu">
                            <i class="fa-solid fa-user-shield"></i>
                            <span class="menu-label">Usuarios / Roles</span>
                            <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                        </a>
                        <div class="collapse submenu {{ $usersRolesActive ? 'show' : '' }}" id="sidebarUsersRolesMenu">
                            <a href="{{ route('admin.users.index') }}"
                                class="nav-link submenu-link {{ request()->routeIs('admin.users*') ? 'active' : '' }}">Gestion de usuarios</a>
                            <a href="{{ route('admin.roles.index') }}"
                                class="nav-link submenu-link {{ request()->routeIs('admin.roles*') ? 'active' : '' }}">Roles y permisos</a>
                            <a href="{{ route('admin.licenses') }}"
                                class="nav-link submenu-link {{ request()->routeIs('admin.licenses*') ? 'active' : '' }}">Licencias</a>
                        </div>
                    </li>
                @endif
            </ul>

            <ul class="nav flex-column sidebar-secondary-nav">
                <li class="nav-item">
                    <a class="nav-link nav-dropdown-toggle {{ $settingsActive ? 'active' : '' }}" data-bs-toggle="collapse"
                        href="#sidebarSettingsMenu" role="button" aria-expanded="{{ $settingsActive ? 'true' : 'false' }}"
                        aria-controls="sidebarSettingsMenu">
                        <i class="fa-solid fa-gear"></i>
                        <span class="menu-label">Configuracion</span>
                        <i class="fa-solid fa-chevron-down submenu-arrow ms-auto"></i>
                    </a>
                    <div class="collapse submenu {{ $settingsActive ? 'show' : '' }}" id="sidebarSettingsMenu">
                        <a href="{{ route('settings.index') }}"
                            class="nav-link submenu-link {{ request()->routeIs('settings.index') ? 'active' : '' }}">General</a>
                        <a href="{{ route('settings.license') }}"
                            class="nav-link submenu-link {{ request()->routeIs('settings.license*') ? 'active' : '' }}">Licencia</a>
                    </div>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-link text-theme p-0 d-none d-md-block" id="sidebarToggle">
                    <i class="fa-solid fa-bars fs-4"></i>
                </button>
                <button class="btn btn-link text-theme p-0 d-md-none" id="mobileToggle">
                    <i class="fa-solid fa-bars fs-4"></i>
                </button>

                <form class="search-bar d-none d-md-flex" method="GET" action="{{ route('repairs.index') }}">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" name="q" id="globalSearchInput" placeholder="Buscar ticket/cliente/falla...">
                </form>
            </div>

            <div class="d-flex align-items-center gap-4">
                @php
                    $unreadNotifications = collect();
                    $unreadNotificationsCount = 0;

                    try {
                        if (auth()->check()) {
                            // unreadNotifications() already inherits latest() from HasDatabaseNotifications.
                            $unreadNotifications = auth()->user()->unreadNotifications()->latest()->take(5)->get();
                            $unreadNotificationsCount = $unreadNotifications->count();
                        }
                    } catch (\Throwable $e) {
                        report($e);
                    }
                @endphp
                <div class="dropdown" id="notification-dropdown">
                    <div class="position-relative cursor-pointer" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-regular fa-bell fs-5 text-muted"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $unreadNotificationsCount > 0 ? '' : 'd-none' }}"
                            style="font-size: 0.6rem;" id="notification-badge">
                            {{ $unreadNotificationsCount }}
                        </span>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-theme glass-modal" style="width: 300px;" id="notification-list">
                        <li>
                            <h6 class="dropdown-header text-theme border-bottom border-theme mb-2">Notificaciones
                            </h6>
                        </li>
                        @forelse($unreadNotifications as $notification)
                        <li>
                            <a class="dropdown-item text-theme d-flex align-items-start gap-2 py-2 notification-item" href="#">
                                <i class="fa-solid fa-info-circle text-primary mt-1"></i>
                                <div>
                                    <div class="small fw-bold">{{ $notification->data['title'] ?? 'Notificacion' }}</div>
                                    <div class="text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</div>
                                </div>
                            </a>
                        </li>
                        @empty
                        <li class="text-center py-2 text-muted small" id="notification-empty">Sin notificaciones nuevas</li>
                        @endforelse
                        <li>
                            <hr class="dropdown-divider border-theme my-2">
                        </li>
                        <li><a class="dropdown-item text-primary text-center small" href="{{ route('notifications.index') }}">Ver todas las
                                notificaciones</a></li>
                    </ul>
                </div>

                <div class="dropdown user-profile d-flex align-items-center">
                    <button class="btn p-0 border-0 bg-transparent text-start text-theme d-flex align-items-center gap-3"
                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="text-end d-none d-md-block">
                            <div class="fw-bold fs-6">{{ Auth::user()->name ?? 'Usuario' }}</div>
                            <div class="text-muted" style="font-size: 0.75rem;">{{ Auth::user()->role ?? 'Invitado' }}</div>
                        </div>
                        @if(!empty(Auth::user()?->profile_image_url))
                            <img src="{{ Auth::user()->profile_image_url }}" alt="Avatar de {{ Auth::user()->name ?? 'Usuario' }}" class="user-avatar user-avatar-image" loading="lazy" decoding="async">
                        @else
                            <div class="user-avatar">{{ substr(Auth::user()->name ?? 'U', 0, 2) }}</div>
                        @endif
                        <i class="fa-solid fa-chevron-down text-muted small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-theme">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('settings.index') }}">
                                <i class="fa-regular fa-user"></i> Perfil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('settings.index') }}">
                                <i class="fa-solid fa-gear"></i> Configuracion
                            </a>
                        </li>
                        <li><hr class="dropdown-divider border-theme my-2"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesion
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        @if($scheduledDeletionAt !== null)
            <div class="px-3 px-md-4 pt-3">
                <div class="alert alert-warning d-flex align-items-start gap-3 mb-0 shadow-sm border-0" role="alert" data-testid="grace-period-banner">
                    <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                    <div>
                        <div class="fw-bold">Modo solo lectura activo.</div>
                        <div class="small">Eliminacion programada: {{ $scheduledDeletionDateLabel }}</div>
                        <div class="small">Dias restantes: {{ $scheduledDeletionDaysRemaining }}</div>
                    </div>
                </div>
            </div>
        @endif

        <!-- Dynamic Content -->
        <section class="content-scroll-area">
            @yield('content')
        </section>

    </main>

    <!-- Scripts -->
    <!-- Scripts -->
    @if($realtimeNotificationsEnabled)
        @vite(['resources/js/app.js'])
    @endif
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    @vite(['resources/js/main.js', 'resources/js/rbac-sidebar.js', 'resources/js/layout-shell.js'])
    @stack('scripts')
</body>

</html>
