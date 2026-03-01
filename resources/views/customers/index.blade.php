@extends('layouts.app')

@section('title', 'Directorio de Clientes')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Directorio de Clientes</h2>
            <p class="text-muted mb-0">Gestión y búsqueda de clientes</p>
        </div>
        <button class="btn btn-primary-glow rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal"
            data-bs-target="#newCustomerModal">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Cliente
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card-glass mb-4">
        <form action="{{ route('customers.index') }}" method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-theme" placeholder="Buscar por nombre, teléfono o email..." value="{{ request('q') }}">
            <button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-search"></i> Buscar</button>
            @if(request('q'))
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            @endif
        </form>
    </div>

    <div class="card-glass">
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Registro</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                    <tr>
                        <td class="fw-bold text-theme">
                            <i class="fa-solid fa-user text-muted me-2"></i>
                            <a href="{{ route('customers.show', $customer) }}" class="text-decoration-none text-theme">{{ $customer->name }}</a>
                        </td>
                        <td>{{ $customer->phone ?: 'No registrado' }}</td>
                        <td>{{ $customer->email ?: 'No registrado' }}</td>
                        <td class="text-muted" title="{{ $customer->created_at }}">{{ $customer->created_at->format('d/m/Y') }}</td>
                        <td>
                            <a href="{{ route('customers.show', $customer) }}" class="btn btn-sm btn-outline-info"><i class="fa-solid fa-eye"></i> Perfil</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No se encontraron clientes</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="mt-3">
            {{ $customers->links() }}
        </div>
    </div>
</div>

<!-- Nuevo Cliente Modal -->
<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2 text-primary"></i>Nuevo Cliente</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('customers.store') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label text-muted small">Nombre completo <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-theme" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label text-muted small">Teléfono</label>
                            <input type="text" name="phone" class="form-control form-control-theme">
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small">Email</label>
                            <input type="email" name="email" class="form-control form-control-theme">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Dirección</label>
                        <input type="text" name="address" class="form-control form-control-theme">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Notas</label>
                        <textarea name="notes" class="form-control form-control-theme" rows="2"></textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-glow px-4">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
