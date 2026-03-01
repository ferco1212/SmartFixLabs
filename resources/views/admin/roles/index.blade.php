@extends('layouts.app')

@section('title', 'Mantenimiento de Roles')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Mantenimiento de Roles</h2>
            <p class="text-muted mb-0">Administra roles y permisos del sistema.</p>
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

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card-glass h-100">
                <div class="text-muted small">Total de roles</div>
                <div class="h4 mb-0">{{ $roles->count() }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass h-100">
                <div class="text-muted small">Total de permisos</div>
                <div class="h4 mb-0">{{ $permissions->count() }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass h-100">
                <div class="text-muted small">Roles con plantilla predeterminada</div>
                <div class="h4 mb-0">{{ count($rolesWithDefaultTemplate ?? []) }}</div>
            </div>
        </div>
    </div>

    <div class="card-glass mb-4">
        <h5 class="mb-3">Crear nuevo rol</h5>
        <form action="{{ route('admin.roles.store') }}" method="POST" data-permission-form>
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nombre del rol</label>
                    <input type="text" name="name" class="form-control form-control-theme" required>
                </div>
                <div class="col-md-8 d-flex align-items-end justify-content-md-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-light" data-permission-select-all>Seleccionar todo</button>
                    <button type="button" class="btn btn-sm btn-outline-warning" data-permission-clear>Limpiar</button>
                </div>
                <div class="col-12">
                    <label class="form-label">Permisos</label>
                    <div class="row g-3">
                        @foreach($permissionGroups as $module => $modulePermissions)
                            <div class="col-lg-4 col-md-6">
                                <div class="border rounded border-theme p-3 h-100">
                                    <div class="fw-semibold mb-2">{{ $module }}</div>
                                    @foreach($modulePermissions as $permission)
                                        <div class="form-check mb-1">
                                            <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" id="new_perm_{{ $permission->id }}">
                                            <label class="form-check-label small" for="new_perm_{{ $permission->id }}">{{ $permission->name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary-glow">Crear rol</button>
                </div>
            </div>
        </form>
    </div>

    <div class="card-glass">
        <h5 class="mb-3">Roles existentes</h5>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Permisos</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        @php
                            $isProtectedRole = in_array($role->name, $protectedRoles ?? [], true) || $role->name === 'admin';
                            $hasTemplate = in_array($role->name, $rolesWithDefaultTemplate ?? [], true);
                            $collapseId = 'edit_role_' . $role->id;
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $role->name }}</td>
                            <td>
                                @if($isProtectedRole)
                                    <span class="badge bg-secondary-subtle text-secondary">Rol base</span>
                                @else
                                    <span class="badge bg-info-subtle text-info">Rol personalizado</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary">{{ $role->permissions->count() }} permisos</span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#{{ $collapseId }}">Editar permisos</button>

                                @if($hasTemplate)
                                    <form action="{{ route('admin.roles.restore_defaults', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Se restauraran los permisos predeterminados de este rol. Continuar?');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Restaurar predeterminado</button>
                                    </form>
                                @else
                                    <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Sin plantilla</button>
                                @endif

                                @if(!$isProtectedRole)
                                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Eliminar rol?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                        <tr class="collapse" id="{{ $collapseId }}">
                            <td colspan="4">
                                <form action="{{ route('admin.roles.update', $role) }}" method="POST" class="p-3 border rounded border-theme" data-permission-form>
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="name" value="{{ $role->name }}">

                                    <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                                        <div class="text-muted small">Editando permisos para <span class="fw-semibold">{{ $role->name }}</span></div>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-sm btn-outline-light" data-permission-select-all>Seleccionar todo</button>
                                            <button type="button" class="btn btn-sm btn-outline-warning" data-permission-clear>Limpiar</button>
                                        </div>
                                    </div>

                                    <div class="row g-3">
                                        @foreach($permissionGroups as $module => $modulePermissions)
                                            <div class="col-lg-4 col-md-6">
                                                <div class="border rounded border-theme p-3 h-100">
                                                    <div class="fw-semibold mb-2">{{ $module }}</div>
                                                    @foreach($modulePermissions as $permission)
                                                        <div class="form-check mb-1">
                                                            <input class="form-check-input" type="checkbox" name="permissions[]"
                                                                value="{{ $permission->name }}"
                                                                id="perm_{{ $role->id }}_{{ $permission->id }}"
                                                                {{ $role->permissions->contains('name', $permission->name) ? 'checked' : '' }}>
                                                            <label class="form-check-label small" for="perm_{{ $role->id }}_{{ $permission->id }}">
                                                                {{ $permission->name }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="mt-3">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Guardar permisos</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted">No hay roles registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const setAllPermissions = (form, checked) => {
        const inputs = form.querySelectorAll('input[type="checkbox"][name="permissions[]"]');
        inputs.forEach((input) => {
            input.checked = checked;
        });
    };

    document.querySelectorAll('[data-permission-form]').forEach((form) => {
        const selectAllBtn = form.querySelector('[data-permission-select-all]');
        const clearBtn = form.querySelector('[data-permission-clear]');

        if (selectAllBtn) {
            selectAllBtn.addEventListener('click', () => setAllPermissions(form, true));
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', () => setAllPermissions(form, false));
        }
    });
})();
</script>
@endpush
