@extends('layouts.app')

@section('title', 'Mi Licencia')

@section('content')
<div class="container-fluid p-0">
    <h2 class="mb-4">Mi Licencia</h2>

    <div class="row g-4">
        <!-- Settings Menu (Shared) -->
        <div class="col-md-4 col-xl-3">
            <div class="card-glass p-0 overflow-hidden">
                <div class="list-group list-group-flush bg-transparent">
                    <a href="{{ route('settings.index') }}"
                        class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3">
                        <i class="fa-solid fa-user me-2"></i> Perfil
                    </a>
                    <a href="{{ route('settings.license') }}"
                        class="list-group-item list-group-item-action bg-transparent text-theme active border-theme px-4 py-3">
                        <i class="fa-solid fa-id-card me-2"></i> Licencia y Plan
                    </a>
                    @if(auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->isTalle()))
                        <a href="{{ route('settings.users') }}" class="list-group-item list-group-item-action bg-transparent text-muted-theme border-theme px-4 py-3">
                            <i class="fa-solid fa-users-gear me-2"></i> Sub-cuentas / Usuarios
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- License Content -->
        <div class="col-md-8 col-xl-9">
            <div class="card-glass h-100 position-relative overflow-hidden">
                
                <!-- Decorative Background Element -->
                <div class="position-absolute top-0 end-0 p-4 opacity-25">
                    <i class="fa-solid fa-certificate fa-10x text-primary"></i>
                </div>

                <h5 class="mb-4 position-relative">Estado de la Suscripción</h5>

                <div class="row g-4 position-relative">
                    <div class="col-md-6">
                        <div class="p-3 border-theme rounded-3 bg-opacity-10 bg-primary">
                            <div class="text-muted small mb-1">Tipo de Licencia</div>
                            <div class="fs-4 fw-bold text-primary text-uppercase">{{ str_replace('_', ' ', Auth::user()->license_type) }}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 border-theme rounded-3">
                            <div class="text-muted small mb-1">Estado</div>
                            @if(Auth::user()->status === 'active')
                                <div class="fs-4 fw-bold text-success"><i class="fa-solid fa-check-circle"></i> Activa</div>
                            @else
                                <div class="fs-4 fw-bold text-danger"><i class="fa-solid fa-ban"></i> {{ ucfirst(Auth::user()->status) }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="col-12">
                        <hr class="border-theme">
                    </div>

                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="text-muted small">Vencimiento</label>
                            <div class="fw-bold">{{ Auth::user()->license_expires_at ? \Carbon\Carbon::parse(Auth::user()->license_expires_at)->format('d/m/Y') : 'De por vida' }}</div>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                         <div class="mb-3">
                            <label class="text-muted small">Dispositivos Permitidos</label>
                            <div class="fw-bold">{{ Auth::user()->max_sessions }} Sesiones Simultáneas</div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="mb-3">
                           <label class="text-muted small">Propietario de Cuenta</label>
                           @if(Auth::user()->parent_id)
                               <div class="fw-bold text-info"><i class="fa-solid fa-building-user"></i> {{ Auth::user()->parent->name }}</div>
                           @else
                               <div class="fw-bold text-success">Cuenta Principal</div>
                           @endif
                       </div>
                   </div>

                    <div class="col-12">
                        <hr class="border-theme">
                    </div>

                    <div class="col-12">
                        <h5 class="mb-3">Canjear Licencia</h5>
                        @if(session('success'))
                            <div class="alert alert-success small mb-3">
                                <i class="fa-solid fa-check-circle me-1"></i> {{ session('success') }}
                            </div>
                        @endif
                        @if($errors->any())
                             <div class="alert alert-danger small mb-3">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('settings.license.claim') }}" method="POST" class="row g-3 align-items-center">
                            @csrf
                            <div class="col-12 col-md-8">
                                <label class="visually-hidden">Clave de Licencia</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-card-theme border-theme text-muted-theme"><i class="fa-solid fa-key"></i></span>
                                    <input type="text" name="license_key" class="form-control form-control-theme text-uppercase" placeholder="AAAA-BBBB-CCCC-DDDD" required>
                                </div>
                                <div class="form-text text-muted-theme small">Ingresa el código de 16 caracteres de tu licencia.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <button type="submit" class="btn btn-primary fw-bold w-100">
                                    <i class="fa-solid fa-gift me-2"></i> Canjear
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="col-12 mt-4">
                        <div class="alert alert-info border-0 bg-opacity-10 bg-info mb-0">
                            <div class="d-flex">
                                <i class="fa-solid fa-circle-info mt-1 me-3"></i>
                                <div>
                                    <h6 class="alert-heading fw-bold">Sobre tu plan</h6>
                                    <p class="mb-0 small">
                                        @switch(Auth::user()->license_type)
                                            @case('super_admin')
                                                Tienes control total sobre la plataforma.
                                                @break
                                            @case('solo')
                                                Ideal para freelancers. Puedes acceder desde tu PC, teléfono y tablet.
                                                @break
                                            @case('team_biz')
                                                Licencia Empresarial. Puedes crear y gestionar sub-cuentas para tus empleados.
                                                @break
                                            @case('team_member')
                                                Esta cuenta es gestionada por tu empleador. Contacta al administrador para cambios.
                                                @break
                                            @default
                                                Plan Demo limitado.
                                        @endswitch
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection
