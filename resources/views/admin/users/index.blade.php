@extends('layouts.app')

@section('title', 'Mantenimiento de Usuarios')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Mantenimiento de Usuarios</h2>
            <p class="text-muted mb-0">Gestiona usuarios y roles asignados.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card-glass mb-4">
        <h5 class="mb-3 text-theme"><i class="fa-solid fa-user-plus text-primary me-2"></i> Crear Nuevo Usuario</h5>
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small text-muted">Nombre</label>
                    <input type="text" name="name" class="form-control form-control-theme" required placeholder="Ej. Juan Perez">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Email</label>
                    <input type="email" name="email" class="form-control form-control-theme" required placeholder="correo@taller.com">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted">Contraseña</label>
                    <input type="password" name="password" class="form-control form-control-theme" required placeholder="******">
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted">Roles</label>
                    <select name="roles[]" class="form-select form-select-theme" multiple required style="height: 38px; padding-top: 0.375rem; padding-bottom: 0.375rem;">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary-glow w-100"><i class="fa-solid fa-plus me-1"></i> Crear</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card-glass">
        <h5 class="mb-3 text-theme"><i class="fa-solid fa-users text-primary me-2"></i> Usuarios Registrados</h5>

        <div class="table-responsive">
            <table class="table table-hover align-middle bg-transparent mb-0 table-custom">
                <thead>
                    <tr class="text-muted small border-theme text-uppercase text-nowrap">
                        <th class="bg-transparent border-theme ps-3">Nombre</th>
                        <th class="bg-transparent border-theme text-center">Email</th>
                        <th class="bg-transparent border-theme">Roles</th>
                        <th class="bg-transparent border-theme text-end pe-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td class="bg-transparent border-theme ps-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar small flex-shrink-0" style="width: 30px; height: 30px; font-size: 0.8rem;">
                                        {{ substr($user->name, 0, 2) }}
                                    </div>
                                    <div class="fw-bold text-theme">{{ $user->name }}</div>
                                </div>
                            </td>
                            <td class="bg-transparent border-theme text-muted-theme text-center">{{ $user->email }}</td>
                            <td class="bg-transparent border-theme">
                                @foreach($user->roles as $role)
                                    <span class="badge bg-opacity-10 bg-info text-info border border-info rounded-pill fw-normal me-1">{{ $role->name }}</span>
                                @endforeach
                            </td>
                            <td class="bg-transparent border-theme text-end pe-3">
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-link text-primary p-0" data-bs-toggle="collapse" data-bs-target="#edit_user_{{ $user->id }}" title="Editar Usuario">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar usuario permanentemente?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger p-0" title="Eliminar">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="bg-transparent border-theme py-0">
                                <div class="collapse" id="edit_user_{{ $user->id }}">
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="p-3">
                                        @csrf
                                        @method('PATCH')
                                        <div class="row g-2 align-items-end">
                                            <div class="col-md-3">
                                                <label class="form-label small text-muted">Nombre</label>
                                                <input type="text" name="name" class="form-control form-control-theme" value="{{ $user->name }}" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label small text-muted">Email</label>
                                                <input type="email" name="email" class="form-control form-control-theme" value="{{ $user->email }}" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small text-muted">Nuevo password</label>
                                                <input type="password" name="password" class="form-control form-control-theme" placeholder="Opcional">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small text-muted">Roles</label>
                                                <select name="roles[]" class="form-select form-select-theme" multiple required style="height: 38px; padding-top: 0.375rem; padding-bottom: 0.375rem;">
                                                    @foreach($roles as $role)
                                                        <option value="{{ $role->name }}" {{ $user->roles->contains('name', $role->name) ? 'selected' : '' }}>{{ $role->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <button type="submit" class="btn btn-primary-glow w-100">Guardar</button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="bg-transparent border-theme py-4 text-center text-muted">
                                <i class="fa-solid fa-users-slash fa-2x mb-2"></i>
                                <p>No hay usuarios registrados.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
