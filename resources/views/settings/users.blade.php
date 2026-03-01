@extends('layouts.app')

@section('title', 'Gestionar Usuarios')

@push('styles')
<style>
    .users-settings-page .card-glass {
        overflow: hidden;
    }

    .users-settings-page .users-table-wrap {
        overflow-x: auto;
    }

    .users-settings-page .users-team-table {
        width: 100%;
    }

    .users-settings-page .users-team-table th,
    .users-settings-page .users-team-table td {
        padding-top: 0.7rem;
        padding-bottom: 0.7rem;
        vertical-align: middle;
    }

    .users-settings-page .users-team-table .col-name {
        width: auto;
    }

    .users-settings-page .users-team-table .col-email {
        max-width: 280px;
    }

    .users-settings-page .users-team-table .col-role {
        min-width: 130px;
    }

    .users-settings-page .users-team-table .col-actions {
        min-width: 120px;
        position: sticky;
        right: 0;
        z-index: 3;
        background-color: rgba(15, 23, 42, 0.92);
    }

    .users-settings-page .users-team-table .col-email,
    .users-settings-page .users-team-table .col-section,
    .users-settings-page .users-team-table .col-last-seen,
    .users-settings-page .users-team-table .col-owner {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .users-settings-page .users-team-table .col-actions .d-flex {
        flex-wrap: nowrap;
    }

    @media (max-width: 1400px) {
        .users-settings-page .users-team-table {
            font-size: 0.92rem;
        }
    }

    body.light-mode .users-settings-page .users-team-table .col-actions {
        background-color: rgba(255, 255, 255, 0.95);
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0 users-settings-page">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">{{ ($isGlobalView ?? false) ? 'Supervision Global de Trabajadores' : 'Gestionar Mi Equipo' }}</h2>
        
        @if($isSuperAdminView ?? false)
            <div class="btn-group" role="group">
                <a href="{{ route('settings.users') }}" class="btn {{ !($isGlobalView ?? false) ? 'btn-primary-glow' : 'btn-outline-theme text-theme' }}">
                    <i class="fa-solid fa-users me-2"></i> Mi Equipo
                </a>
                <a href="{{ route('settings.users', ['global' => 1]) }}" class="btn {{ ($isGlobalView ?? false) ? 'btn-primary-glow' : 'btn-outline-theme text-theme' }}">
                    <i class="fa-solid fa-globe me-2"></i> Vista Global
                </a>
            </div>
        @endif
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-4 col-xl-3">
            <div class="card-glass p-0 overflow-hidden h-100">
                <div class="list-group list-group-flush bg-transparent h-100">
                    <a href="{{ route('settings.index') }}"
                        class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3 text-nowrap">
                        <i class="fa-solid fa-user me-2"></i> Perfil
                    </a>
                    <a href="{{ route('settings.license') }}"
                        class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3 text-nowrap">
                        <i class="fa-solid fa-id-card me-2"></i> Licencia y Plan
                    </a>
                    @if(auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->isTalle()))
                        <a href="{{ route('settings.users') }}"
                            class="list-group-item list-group-item-action bg-transparent text-theme active border-theme px-4 py-3 text-nowrap">
                            <i class="fa-solid fa-users-gear me-2"></i> Sub-cuentas / Usuarios
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8 col-xl-9">
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-lg-4">
                    <div class="card-glass h-100 p-4">
                        <div class="small text-muted text-uppercase mb-2 fw-semibold">Trabajadores</div>
                        <div class="display-6 fw-bold text-theme mb-1">{{ (int) ($teamMetrics['workers_total'] ?? 0) }}</div>
                        <div class="small text-muted-theme">{{ ($isSuperAdminView ?? false) ? 'Total global' : 'Total en tu equipo' }}</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <div class="card-glass h-100 p-4">
                        <div class="small text-muted text-uppercase mb-2 fw-semibold">En linea ahora</div>
                        <div class="display-6 fw-bold text-success mb-1">{{ (int) ($teamMetrics['workers_online'] ?? 0) }}</div>
                        <div class="small text-muted-theme">Presencia en tiempo real</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-4">
                    <div class="card-glass h-100 p-4">
                        <div class="small text-muted text-uppercase mb-2 fw-semibold">Tickets hoy</div>
                        <div class="display-6 fw-bold text-theme mb-1">{{ (int) ($teamMetrics['tickets_created_today'] ?? 0) }}</div>
                        <div class="small text-muted-theme">Creados por tu equipo</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-6">
                    <div class="card-glass h-100 p-4">
                        <div class="small text-muted text-uppercase mb-2 fw-semibold">Activos</div>
                        <div class="display-6 fw-bold text-warning mb-1">{{ (int) ($teamMetrics['tickets_assigned_active'] ?? 0) }}</div>
                        <div class="small text-muted-theme">Asignados en proceso</div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-6">
                    <div class="card-glass h-100 p-4">
                        <div class="small text-muted text-uppercase mb-2 fw-semibold">Entregados hoy</div>
                        <div class="display-6 fw-bold text-primary mb-1">{{ (int) ($teamMetrics['tickets_delivered_today'] ?? 0) }}</div>
                        <div class="small text-muted-theme">Completados hoy</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(!($isGlobalView ?? false))
        <div class="card-glass mb-4">
            <h5 class="mb-3 text-theme"><i class="fa-solid fa-user-plus text-primary me-2"></i> Nuevo Empleado</h5>

            @if($users->count() >= 10)
                        <div class="alert alert-warning border-0 bg-opacity-10 bg-warning">
                            <i class="fa-solid fa-triangle-exclamation me-2"></i>
                            Has alcanzado el limite de 10 sub-cuentas.
                        </div>
                    @else
                        <form action="{{ route('settings.users.store') }}" method="POST">
                            @csrf
                            <div class="row g-3 align-items-end">
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Nombre</label>
                                    <input type="text" name="name" class="form-control form-control-theme" required placeholder="Ej. Juan Perez">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Email</label>
                                    <input type="email" name="email" class="form-control form-control-theme" required placeholder="juan@taller.com">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small text-muted">Contrasena</label>
                                    <input type="password" name="password" class="form-control form-control-theme" required placeholder="******">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary-glow w-100">
                                        <i class="fa-solid fa-plus"></i> Crear
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endif
                </div>
            @endif

            <div class="card-glass">
                <h5 class="mb-3 text-theme">{{ ($isGlobalView ?? false) ? 'Trabajadores Globales' : 'Empleados Activos' }} ({{ $users->count() }}{{ ($isGlobalView ?? false) ? '' : '/10' }})</h5>

                @if($users->isEmpty())
                    <div class="text-center py-4 text-muted">
                        <i class="fa-solid fa-users-slash fa-2x mb-2"></i>
                        <p>No tienes empleados registrados aun.</p>
                    </div>
                @else
                    <div class="table-responsive users-table-wrap">
                        <table class="table table-hover align-middle bg-transparent mb-0 users-team-table">
                            <thead>
                                <tr class="text-muted small border-theme text-uppercase text-nowrap">
                                    <th class="bg-transparent border-theme ps-3 col-name">Nombre</th>
                                    <th class="bg-transparent border-theme d-none d-md-table-cell col-email text-center">Email</th>
                                    @if($isGlobalView ?? false)
                                        <th class="bg-transparent border-theme d-none d-xl-table-cell col-owner">Dueno</th>
                                    @endif
                                    <th class="bg-transparent border-theme col-role">Rol / Estado</th>
                                    <th class="bg-transparent border-theme d-none d-xl-table-cell col-section">Seccion abierta</th>
                                    <th class="bg-transparent border-theme d-none d-xl-table-cell col-last-seen">Ultima actividad</th>
                                    <th class="bg-transparent border-theme d-none d-xxl-table-cell">Sesiones</th>
                                    <th class="bg-transparent border-theme text-center d-none d-xxl-table-cell" title="Tickets creados hoy">Nuevos</th>
                                    <th class="bg-transparent border-theme text-center d-none d-xxl-table-cell" title="Tickets activos (asignados)">Activos</th>
                                    <th class="bg-transparent border-theme text-center d-none d-xxl-table-cell" title="Tickets entregados hoy">Entregados</th>
                                    <th class="bg-transparent border-theme text-end pe-3 col-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($users as $user)
                                    @php
                                        $isOnline = (bool) ($user->is_online_now ?? false);
                                    @endphp
                                    <tr>
                                        <td class="bg-transparent border-theme ps-3 col-name">
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar small flex-shrink-0" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                                    {{ substr($user->name, 0, 2) }}
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-theme">{{ $user->name }}</div>
                                                    <div class="small text-muted d-md-none">{{ $user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="bg-transparent border-theme text-muted-theme d-none d-md-table-cell col-email text-center">
                                            <button type="button" class="btn btn-link text-theme p-0" data-bs-toggle="modal" data-bs-target="#emailModal-{{ $user->id }}" title="Ver Email">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>
                                        </td>
                                        @if($isGlobalView ?? false)
                                            <td class="bg-transparent border-theme text-theme d-none d-xl-table-cell col-owner">
                                                <span class="small">{{ $user->owner_name ?: 'Sin dueno' }}</span>
                                            </td>
                                        @endif
                                        <td class="bg-transparent border-theme col-role">
                                            <div class="small text-muted text-nowrap">{{ $user->role }}</div>
                                            @if($user->status === 'active')
                                                <span class="badge bg-opacity-10 bg-success text-success border border-success rounded-pill fw-normal">Activo</span>
                                            @else
                                                <span class="badge bg-opacity-10 bg-warning text-warning border border-warning rounded-pill fw-normal">Suspendido</span>
                                            @endif
                                        </td>
                                        <td class="bg-transparent border-theme d-none d-xl-table-cell col-section">
                                            <div class="small text-theme text-nowrap">{{ $user->current_section ?: 'Sin actividad' }}</div>
                                            <div class="small text-nowrap {{ $isOnline ? 'text-success' : 'text-muted' }}">
                                                {{ $isOnline ? 'En linea' : 'Fuera de linea' }}
                                            </div>
                                        </td>
                                        <td class="bg-transparent border-theme text-theme d-none d-xl-table-cell col-last-seen">
                                            @if($user->last_seen_at)
                                                <div class="text-nowrap">{{ $user->last_seen_at->diffForHumans() }}</div>
                                                <div class="small text-muted text-nowrap">{{ $user->last_seen_at->format('d/m/Y H:i') }}</div>
                                            @else
                                                <span class="text-muted small">Sin registro</span>
                                            @endif
                                        </td>
                                        <td class="bg-transparent border-theme text-theme d-none d-xxl-table-cell">
                                            @if($user->sessions_count > 0)
                                                <span class="badge bg-success text-white rounded-pill text-nowrap">{{ $user->sessions_count }} de {{ $user->max_sessions }}</span>
                                            @else
                                                <span class="text-muted small text-nowrap">0 de {{ $user->max_sessions }}</span>
                                            @endif
                                        </td>
                                        <td class="bg-transparent border-theme text-theme text-center d-none d-xxl-table-cell">
                                            <span class="fw-semibold">{{ (int) ($user->tickets_created_today ?? 0) }}</span>
                                        </td>
                                        <td class="bg-transparent border-theme text-theme text-center d-none d-xxl-table-cell">
                                            <span class="fw-semibold">{{ (int) ($user->tickets_assigned_active ?? 0) }}</span>
                                        </td>
                                        <td class="bg-transparent border-theme text-theme text-center d-none d-xxl-table-cell">
                                            <span class="fw-semibold">{{ (int) ($user->tickets_delivered_today ?? 0) }}</span>
                                        </td>
                                        <td class="bg-transparent border-theme text-end pe-3 col-actions">
                                            <div class="d-flex justify-content-end gap-2">
                                                <button type="button" class="btn btn-link text-primary p-0"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#resetPwd-{{ $user->id }}"
                                                    aria-expanded="false"
                                                    aria-controls="resetPwd-{{ $user->id }}"
                                                    title="Restablecer contrasena">
                                                    <i class="fa-solid fa-key"></i>
                                                </button>

                                                @if(!($isGlobalView ?? false))
                                                    <form action="{{ route('settings.users.toggle', $user->id) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-link p-0 {{ $user->status === 'active' ? 'text-warning' : 'text-success' }}"
                                                            title="{{ $user->status === 'active' ? 'Suspender acceso' : 'Reactivar acceso' }}">
                                                            <i class="fa-solid {{ $user->status === 'active' ? 'fa-ban' : 'fa-check' }}"></i>
                                                        </button>
                                                    </form>

                                                    <form action="{{ route('settings.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Eliminar empleado permanentemente?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-link text-danger p-0" title="Eliminar">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="{{ ($isGlobalView ?? false) ? 11 : 10 }}" class="bg-transparent border-theme py-0">
                                            <div class="collapse" id="resetPwd-{{ $user->id }}">
                                                <form action="{{ route('settings.users.password', $user->id) }}" method="POST" class="p-3">
                                                    @csrf
                                                    @method('PATCH')
                                                    <div class="row g-2 align-items-end">
                                                        <div class="col-md-5">
                                                            <label class="form-label small text-muted">Nueva contrasena</label>
                                                            <input type="password" name="password" class="form-control form-control-theme" minlength="8" required>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label class="form-label small text-muted">Confirmar contrasena</label>
                                                            <input type="password" name="password_confirmation" class="form-control form-control-theme" minlength="8" required>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <button type="submit" class="btn btn-primary-glow w-100">Guardar</button>
                                                        </div>
                                                    </div>
                                                    <div class="small text-muted mt-2">Esto cierra todas las sesiones activas del trabajador.</div>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>


                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
</div>

@if(isset($users) && !$users->isEmpty())
    @foreach($users as $user)
        <!-- Email Modal -->
        <div class="modal fade" id="emailModal-{{ $user->id }}" tabindex="-1" aria-labelledby="emailModalLabel-{{ $user->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content card-glass border-theme">
                    <div class="modal-header border-theme">
                        <h6 class="modal-title fw-bold text-theme" id="emailModalLabel-{{ $user->id }}">Correo electrónico</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="input-group input-group-lg">
                            <input type="text" class="form-control form-control-theme" value="{{ $user->email }}" readonly>
                            <button class="btn btn-primary-glow px-4" type="button" onclick="navigator.clipboard.writeText('{{ $user->email }}'); this.innerHTML='<i class=\'fa-solid fa-check me-2\'></i>Copiado'; setTimeout(() => this.innerHTML='<i class=\'fa-solid fa-copy me-2\'></i>Copiar', 2000);" title="Copiar al portapapeles">
                                <i class="fa-solid fa-copy me-2"></i>Copiar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endif

@endsection
