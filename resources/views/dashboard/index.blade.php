@extends('layouts.app')

@section('title', 'Dashboard General')

@section('content')
<div class="container-fluid p-0">
    <div class="mb-4">
        <h2 class="mb-1">Vision General</h2>
        <p class="text-muted mb-0">Resumen de actividad y metricas clave.</p>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('ecommerce.index') }}" class="text-decoration-none">
                <div class="card-glass stat-card h-100">
                    <div>
                        <div class="text-muted mb-1" style="font-size: 0.85rem;">Ingresos del mes</div>
                        <div class="fs-3 fw-bold text-success">${{ number_format($incomeMonth, 2) }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Vista comercial</div>
                    </div>
                    <div class="stat-icon bg-success-subtle text-success">
                        <i class="fa-solid fa-chart-area"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('repairs.index', ['status_group' => 'diagnostic']) }}" class="text-decoration-none">
                <div class="card-glass stat-card h-100">
                    <div>
                        <div class="text-muted mb-1" style="font-size: 0.85rem;">Reparaciones activas</div>
                        <div class="fs-3 fw-bold">{{ $activeRepairs }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">{{ $urgentRepairs }} urgentes</div>
                    </div>
                    <div class="stat-icon bg-primary-subtle text-primary">
                        <i class="fa-solid fa-wrench"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('reception.index') }}" class="text-decoration-none">
                <div class="card-glass stat-card h-100">
                    <div>
                        <div class="text-muted mb-1" style="font-size: 0.85rem;">Clientes nuevos</div>
                        <div class="fs-3 fw-bold">{{ $newCustomers }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Esta semana</div>
                    </div>
                    <div class="stat-icon bg-info-subtle text-info">
                        <i class="fa-solid fa-users"></i>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <a href="{{ route('inventory.index') }}" class="text-decoration-none">
                <div class="card-glass stat-card h-100">
                    <div>
                        <div class="text-muted mb-1" style="font-size: 0.85rem;">Alertas de stock</div>
                        <div class="fs-3 fw-bold text-warning">{{ $stockAlerts }}</div>
                        <div class="text-muted" style="font-size: 0.75rem;">Items <= 5</div>
                    </div>
                    <div class="stat-icon bg-warning-subtle text-warning">
                        <i class="fa-solid fa-box-open"></i>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="card-glass mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Flujo de tickets</h5>
            <a href="{{ route('repairs.index') }}" class="small text-decoration-none">Ver todo</a>
        </div>
        <div class="row g-3">
            <div class="col-12 col-md-6 col-xl-3">
                <a href="{{ route('repairs.index', ['status_group' => 'diagnostic']) }}" class="text-decoration-none">
                    <div class="card-glass stat-card h-100">
                        <div>
                            <div class="text-muted mb-1" style="font-size: 0.85rem;">En espera / diagnostico</div>
                            <div class="fs-3 fw-bold">{{ $ticketFlow['diagnostic'] ?? 0 }}</div>
                        </div>
                        <div class="stat-icon bg-warning-subtle text-warning">
                            <i class="fa-regular fa-clock"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <a href="{{ route('repairs.index', ['status_group' => 'in_progress']) }}" class="text-decoration-none">
                    <div class="card-glass stat-card h-100">
                        <div>
                            <div class="text-muted mb-1" style="font-size: 0.85rem;">En reparacion</div>
                            <div class="fs-3 fw-bold">{{ $ticketFlow['in_progress'] ?? 0 }}</div>
                        </div>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="fa-solid fa-screwdriver-wrench"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <a href="{{ route('repairs.index', ['status_group' => 'testing']) }}" class="text-decoration-none">
                    <div class="card-glass stat-card h-100">
                        <div>
                            <div class="text-muted mb-1" style="font-size: 0.85rem;">Pruebas / QA</div>
                            <div class="fs-3 fw-bold">{{ $ticketFlow['testing'] ?? 0 }}</div>
                        </div>
                        <div class="stat-icon bg-info-subtle text-info">
                            <i class="fa-solid fa-vial-circle-check"></i>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
                <a href="{{ route('repairs.index', ['status_group' => 'ready']) }}" class="text-decoration-none">
                    <div class="card-glass stat-card h-100">
                        <div>
                            <div class="text-muted mb-1" style="font-size: 0.85rem;">Listo / entregado</div>
                            <div class="fs-3 fw-bold">{{ $ticketFlow['ready'] ?? 0 }}</div>
                        </div>
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="fa-solid fa-circle-check"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card-glass h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0">Actividad reciente</h5>
                    <span class="text-muted small">Tarjetas clicables por ticket</span>
                </div>

                @if($recentRepairs->isEmpty())
                    <div class="text-center text-muted py-3">No hay actividad reciente.</div>
                @else
                    <div class="row g-3">
                        @foreach($recentRepairs->take(6) as $repair)
                            <div class="col-12 col-md-6">
                                <a href="{{ route('repairs.show', $repair) }}" class="text-decoration-none text-reset d-block">
                                    <article class="card-glass h-100 border border-theme p-3">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div class="fw-bold">#{{ $repair->ticket_id }}</div>
                                            @if($repair->status === 'pending')
                                                <span class="badge bg-warning-subtle text-warning">Nuevo</span>
                                            @elseif(in_array($repair->status, ['ready', 'delivered'], true))
                                                <span class="badge bg-success-subtle text-success">Finalizado</span>
                                            @elseif($repair->status === 'cancelled')
                                                <span class="badge bg-danger-subtle text-danger">Cancelado</span>
                                            @else
                                                <span class="badge bg-primary-subtle text-primary">Actualizado</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted mb-1">Cliente: {{ $repair->customer_name }}</div>
                                        <div class="small mb-2">{{ $repair->deviceModel->name ?? 'Dispositivo' }}</div>
                                        <div class="text-muted text-xs">{{ $repair->updated_at->diffForHumans() }}</div>
                                    </article>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    @if($recentRepairs->count() > 6)
                    <div class="collapse mt-3" id="moreActivityContainer">
                        <div class="row g-3">
                            @foreach($recentRepairs->skip(6) as $repair)
                                <div class="col-12 col-md-6">
                                    <a href="{{ route('repairs.show', $repair) }}" class="text-decoration-none text-reset d-block">
                                        <article class="card-glass h-100 border border-theme p-3 opacity-75">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <div class="fw-bold">#{{ $repair->ticket_id }}</div>
                                                @if($repair->status === 'pending')
                                                    <span class="badge bg-warning-subtle text-warning">Nuevo</span>
                                                @elseif(in_array($repair->status, ['ready', 'delivered'], true))
                                                    <span class="badge bg-success-subtle text-success">Finalizado</span>
                                                @elseif($repair->status === 'cancelled')
                                                    <span class="badge bg-danger-subtle text-danger">Cancelado</span>
                                                @else
                                                    <span class="badge bg-primary-subtle text-primary">Actualizado</span>
                                                @endif
                                            </div>
                                            <div class="small text-muted mb-1">Cliente: {{ $repair->customer_name }}</div>
                                            <div class="small mb-2">{{ $repair->deviceModel->name ?? 'Dispositivo' }}</div>
                                            <div class="text-muted text-xs">{{ $repair->updated_at->diffForHumans() }}</div>
                                        </article>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="text-center mt-3">
                        <button class="btn btn-outline-theme btn-sm w-100" type="button" data-bs-toggle="collapse" data-bs-target="#moreActivityContainer" aria-expanded="false" aria-controls="moreActivityContainer">
                            <i class="fa-solid fa-chevron-down me-2"></i>Mostrar más actividad reciente
                        </button>
                    </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card-glass h-100">
                <h5 class="mb-4">Accesos rapidos</h5>
                <div class="d-grid gap-3">
                    <button class="btn btn-outline-light text-start p-3 d-flex align-items-center gap-3"
                        data-bs-toggle="modal" data-bs-target="#newTicketModal">
                        <i class="fa-solid fa-plus-circle fa-lg text-primary"></i>
                        <span>Nuevo ingreso</span>
                    </button>
                    <a href="{{ route('repairs.index') }}"
                        class="btn btn-outline-light text-start p-3 d-flex align-items-center gap-3 text-decoration-none">
                        <i class="fa-solid fa-list-check fa-lg text-info"></i>
                        <span>Ir a reparaciones</span>
                    </a>
                    <a href="{{ route('quotes.index') }}"
                        class="btn btn-outline-light text-start p-3 d-flex align-items-center gap-3 text-decoration-none">
                        <i class="fa-solid fa-cart-plus fa-lg text-success"></i>
                        <span>Venta rapida</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if($canManageAssignments)
        <div class="row g-4 mt-1">
            <div class="col-12 col-xl-6">
                <div class="card-glass h-100">
                    <h5 class="mb-3">Secciones activas del equipo</h5>
                    @forelse($teamPresence as $member)
                        <div class="d-flex justify-content-between align-items-center border-bottom border-theme py-2">
                            <div>
                                <div class="fw-semibold">{{ $member->name }}</div>
                                <div class="small text-muted">Seccion: {{ $member->current_section ?: 'sin actividad' }}</div>
                            </div>
                            <div class="text-end">
                                @if($member->is_online)
                                    <span class="badge bg-success-subtle text-success">En linea</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
                                @endif
                                <div class="text-muted text-xs mt-1">
                                    {{ $member->last_seen_at ? $member->last_seen_at->diffForHumans() : 'Sin registro' }}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">No hay tecnicos para mostrar.</div>
                    @endforelse
                </div>
            </div>
            <div class="col-12 col-xl-6">
                <div class="card-glass h-100">
                    <h5 class="mb-3">Carga activa por tecnico</h5>
                    @forelse($workloadByTechnician as $member)
                        <div class="d-flex justify-content-between align-items-center border-bottom border-theme py-2">
                            <span>{{ $member->name }}</span>
                            <span class="badge bg-primary-subtle text-primary">{{ $member->active_repairs }} activos</span>
                        </div>
                    @empty
                        <div class="text-muted small">No hay datos de carga.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>

@include('partials.new-ticket-modal')
@endsection

@if(session('recovery_key'))
<div class="modal fade" id="recoveryKeyModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4 border-warning">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i>Importante: guarda tu clave</h5>
            </div>
            <div class="modal-body text-center">
                <p class="mb-3">Esta es tu <strong>clave de recuperacion unica</strong>. Si olvidas tu contrasena, sera necesaria para recuperar la cuenta.</p>
                <div class="bg-dark p-3 rounded-3 mb-3 border border-warning">
                    <code class="fs-4 text-warning user-select-all" id="recoveryKeyText">{{ session('recovery_key') }}</code>
                </div>
                <button class="btn btn-sm btn-outline-light mb-3" onclick="copyRecoveryKey()">
                    <i class="fa-regular fa-copy me-2"></i>Copiar al portapapeles
                </button>
                <div class="alert alert-danger py-2 small">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> Guardala en un lugar seguro. No podras verla de nuevo.
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-warning text-dark fw-bold px-4" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalElement = document.getElementById('recoveryKeyModal');
        if (!modalElement) {
            return;
        }

        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    });

    function copyRecoveryKey() {
        const keyText = document.getElementById('recoveryKeyText').innerText;
        navigator.clipboard.writeText(keyText).then(function () {
            alert('Clave copiada al portapapeles');
        });
    }
</script>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Search is handled by the layout form.
    });
</script>
@endpush

