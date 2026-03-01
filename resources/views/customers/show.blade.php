@extends('layouts.app')

@section('title', 'Perfil de ' . $customer->name)

@section('content')
<div class="container-fluid p-0">
    <div class="mb-4 d-flex align-items-center gap-3">
        <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary rounded-circle" style="width:40px;height:40px;padding:0;line-height:38px;text-align:center;">
            <i class="fa-solid fa-arrow-left"></i>
        </a>
        <div>
            <h2 class="mb-0">{{ $customer->name }}</h2>
            <p class="text-muted mb-0">Registrado el {{ $customer->created_at->format('d/m/Y') }}</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-12 col-md-4">
            <!-- Datos del Cliente -->
            <div class="card-glass mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fa-solid fa-address-card ms-1 me-2 text-primary"></i>Datos de Contacto</h5>
                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editCustomerModal">
                        <i class="fa-solid fa-pen"></i> Editar
                    </button>
                </div>
                
                <ul class="list-group list-group-flush bg-transparent">
                    <li class="list-group-item bg-transparent text-theme border-theme px-0 d-flex gap-3">
                        <i class="fa-solid fa-phone mt-1 text-muted"></i>
                        <div>
                            <div class="small fw-bold">Teléfono</div>
                            <div>{{ $customer->phone ?: 'No registrado' }}</div>
                            @if($customer->phone)
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $customer->phone) }}" target="_blank" class="badge bg-success text-decoration-none mt-1"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                            @endif
                        </div>
                    </li>
                    <li class="list-group-item bg-transparent text-theme border-theme px-0 d-flex gap-3">
                        <i class="fa-solid fa-envelope mt-1 text-muted"></i>
                        <div>
                            <div class="small fw-bold">Email</div>
                            <div>{{ $customer->email ?: 'No registrado' }}</div>
                        </div>
                    </li>
                    <li class="list-group-item bg-transparent text-theme border-theme px-0 d-flex gap-3">
                        <i class="fa-solid fa-map-pin mt-1 text-muted"></i>
                        <div>
                            <div class="small fw-bold">Dirección</div>
                            <div>{{ $customer->address ?: 'No registrado' }}</div>
                        </div>
                    </li>
                    <li class="list-group-item bg-transparent text-theme border-transparent px-0 d-flex gap-3">
                        <i class="fa-solid fa-sticky-note mt-1 text-muted"></i>
                        <div>
                            <div class="small fw-bold">Notas</div>
                            <div class="text-muted small">{{ $customer->notes ?: 'Sin notas' }}</div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-12 col-md-8">
            <!-- Historial de Tickets -->
            <div class="card-glass">
                <h5 class="mb-4"><i class="fa-solid fa-clock-rotate-left ms-1 me-2 text-info"></i>Historial de Reparaciones</h5>
                
                <div class="table-responsive">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>ID Ticket</th>
                                <th>Dispositivo</th>
                                <th>Falla</th>
                                <th>Estado</th>
                                <th>Fecha</th>
                                <th>Accion</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($customer->repairs as $ticket)
                            <tr>
                                <td class="fw-bold text-accent">#{{ $ticket->ticket_id }}</td>
                                <td>{{ $ticket->deviceModel->name ?? 'N/A' }}</td>
                                <td>{{ Str::limit($ticket->fault_description, 20) }}</td>
                                <td>
                                    @if(in_array($ticket->status, ['pending', 'diagnostic']))
                                        <span class="badge-status badge-pending">Espera</span>
                                    @elseif($ticket->status == 'in_progress')
                                        <span class="badge-status badge-progress">En Reparación</span>
                                    @elseif($ticket->status == 'ready' || $ticket->status == 'delivered')
                                        <span class="badge-status badge-completed">Terminado</span>
                                    @else
                                        <span class="badge-status bg-secondary">{{ ucfirst($ticket->status) }}</span>
                                    @endif
                                </td>
                                <td>{{ $ticket->created_at->format('d/m/Y') }}</td>
                                <td>
                                    <a class="btn btn-sm btn-outline-info" href="{{ route('repairs.show', $ticket) }}"><i class="fa-solid fa-eye"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">Este cliente no tiene reparaciones previas</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editCustomerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Editar Cliente</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('customers.update', $customer) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label text-muted small">Nombre completo <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-theme" value="{{ $customer->name }}" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label text-muted small">Teléfono</label>
                            <input type="text" name="phone" class="form-control form-control-theme" value="{{ $customer->phone }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small">Email</label>
                            <input type="email" name="email" class="form-control form-control-theme" value="{{ $customer->email }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Dirección</label>
                        <input type="text" name="address" class="form-control form-control-theme" value="{{ $customer->address }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Notas</label>
                        <textarea name="notes" class="form-control form-control-theme" rows="2">{{ $customer->notes }}</textarea>
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-glow px-4">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
