@extends('layouts.app')

@section('title', 'Reparaciones')

@section('content')
@php
    $repairsClientData = $repairs->map(function ($repair) {
        return [
            'ticket_id' => (string) $repair->ticket_id,
            'status' => (string) ($repair->status ?? 'pending'),
            'customer_name' => (string) ($repair->customer_name ?? ''),
            'device_name' => (string) ($repair->deviceModel->name ?? 'Dispositivo'),
            'fault_description' => (string) ($repair->fault_description ?? ''),
            'technician_notes' => (string) ($repair->technician_notes ?? ''),
            'technician_id' => $repair->technician_id !== null ? (int) $repair->technician_id : null,
            'assisting_technicians' => $repair->assistingTechnicians
                ->map(fn ($tech) => ['id' => (int) $tech->id])
                ->values()
                ->all(),
        ];
    })->values();

    $repairsClientConfig = [
        'repairs' => $repairsClientData,
        'canManageAssignments' => (bool) $canManageAssignments,
        'updateUrl' => route('repairs.update'),
        'csrfToken' => csrf_token(),
    ];
@endphp
<div class="container-fluid p-0">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h2 class="mb-1">{{ $currentRepairsView === 'team' ? 'Reparaciones del taller' : 'Mis reparaciones' }}</h2>
            <p class="text-muted mb-0">
                {{ $currentRepairsView === 'team'
                    ? 'Vista global privada del taller para todo el equipo.'
                    : 'Vista personal de tickets asignados o asistidos.' }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2 align-items-center">
            <div class="btn-group" role="group" aria-label="Cambiar vista de reparaciones">
                <a href="{{ route('repairs.mine') }}" class="btn btn-sm {{ $currentRepairsView === 'mine' ? 'btn-theme' : 'btn-outline-light' }}">Mis reparaciones</a>
                <a href="{{ route('repairs.team') }}" class="btn btn-sm {{ $currentRepairsView === 'team' ? 'btn-theme' : 'btn-outline-light' }}">Reparaciones del taller</a>
            </div>

            <form method="GET" action="{{ route($repairsBaseRoute) }}" class="d-flex gap-2 align-items-center">
                @if(request('priority'))
                    <input type="hidden" name="priority" value="{{ request('priority') }}">
                @endif
                @if(request('status_group'))
                    <input type="hidden" name="status_group" value="{{ request('status_group') }}">
                @endif
                <div class="input-group" style="width: 260px;">
                    <span class="input-group-text bg-card-theme border-theme text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" name="q" class="form-control form-control-theme" placeholder="Buscar ticket, cliente o falla..." value="{{ request('q') }}">
                </div>
            </form>

            <div class="dropdown">
                <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fa-solid fa-filter me-2"></i>Filtros
                </button>
                <ul class="dropdown-menu dropdown-menu-end glass-modal border-theme shadow">
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute, ['priority' => 'high']) }}">Alta prioridad</a></li>
                    <li><hr class="dropdown-divider border-theme"></li>
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute, ['status_group' => 'diagnostic']) }}">En espera / diagnostico</a></li>
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute, ['status_group' => 'in_progress']) }}">En reparacion</a></li>
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute, ['status_group' => 'testing']) }}">Pruebas</a></li>
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute, ['status_group' => 'ready']) }}">Listo / entregado</a></li>
                    <li><hr class="dropdown-divider border-theme"></li>
                    <li><a class="dropdown-item text-theme" href="{{ route($repairsBaseRoute) }}">Limpiar filtros</a></li>
                </ul>
            </div>

            <div class="btn-group" role="group">
                <button id="btn-flow-view" class="btn btn-outline-light btn-sm active"><i class="fa-solid fa-table-columns me-2"></i>4 Estados</button>
                <button id="btn-list-view" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-list me-2"></i>Lista General</button>
            </div>

            <a href="{{ route('reception.index') }}" class="btn btn-theme"><i class="fa-solid fa-plus me-2"></i>Nuevo ingreso</a>
        </div>
    </div>

    @if($statusGroup !== '')
        <div class="alert alert-info d-flex justify-content-between align-items-center">
            <span>Filtro activo por estado: <strong>{{ $statusGroup }}</strong></span>
            <a href="{{ route($repairsBaseRoute) }}" class="btn btn-sm btn-outline-info">Quitar filtro</a>
        </div>
    @endif

    @if($canApproveTransferRequests)
        <div class="card-glass mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Solicitudes de transferencia pendientes</h5>
                <span class="badge bg-info-subtle text-info">{{ $incomingTransferRequests->count() }}</span>
            </div>
            @forelse($incomingTransferRequests as $transferRequest)
                @php
                    $fromIsActive = $transferRequest->fromUser ? $transferRequest->fromUser->isActiveAccount() : false;
                    $toIsActive = $transferRequest->toUser ? $transferRequest->toUser->isActiveAccount() : false;
                    $ownerApproved = $transferRequest->owner_approved_at !== null;
                    $fromPending = $fromIsActive && !$ownerApproved && $transferRequest->from_approved_at === null;
                    $toPending = $toIsActive && !$ownerApproved && $transferRequest->to_approved_at === null;
                    $pendingApprovals = [];
                    if ($fromPending) { $pendingApprovals[] = 'tecnico actual'; }
                    if ($toPending) { $pendingApprovals[] = 'tecnico destino'; }
                    $canCurrentUserApprove = auth()->user()->canManageTeamRepairs()
                        || (int) ($transferRequest->from_user_id ?? 0) === (int) auth()->id()
                        || (int) ($transferRequest->to_user_id ?? 0) === (int) auth()->id();
                @endphp
                <div class="border border-theme rounded p-3 mb-3">
                    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3">
                        <div>
                            <div class="fw-semibold">
                                #{{ $transferRequest->repair->ticket_id ?? 'N/A' }}
                                @if($transferRequest->repair?->deviceModel?->name)
                                    <span class="text-muted">- {{ $transferRequest->repair->deviceModel->name }}</span>
                                @endif
                            </div>
                            <div class="text-muted small">
                                De: {{ $transferRequest->fromUser->name ?? 'Sin asignar' }}
                                &rarr; Para: {{ $transferRequest->toUser->name ?? 'N/A' }}
                            </div>
                            <div class="small mt-1">
                                Solicitado por {{ $transferRequest->requester->name ?? 'N/A' }}
                                ({{ $transferRequest->created_at?->diffForHumans() }})
                            </div>
                            @if(!empty($transferRequest->reason))
                                <div class="small mt-1">Motivo: {{ $transferRequest->reason }}</div>
                            @endif
                            @if(!empty($pendingApprovals))
                                <div class="small text-warning mt-2">
                                    <i class="fa-solid fa-clock me-1"></i> Pendiente de confirmación: {{ implode(', ', $pendingApprovals) }}
                                </div>
                            @else
                                <div class="small text-success mt-2"><i class="fa-solid fa-check-circle me-1"></i> Validaciones completas. Listo para traspaso.</div>
                            @endif

                        </div>
                        @if($transferRequest->status === 'pending' && $canCurrentUserApprove)
                            <div class="d-flex flex-wrap gap-2 align-items-start">
                                <form method="POST" action="{{ route('repairs.transfers.decide', $transferRequest) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="approved">
                                    <button type="submit" class="btn btn-sm btn-outline-success">Aprobar</button>
                                </form>
                                <form method="POST" action="{{ route('repairs.transfers.decide', $transferRequest) }}">
                                    @csrf
                                    <input type="hidden" name="decision" value="rejected">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Rechazar</button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-muted small">No hay solicitudes pendientes para tu aprobacion.</div>
            @endforelse
        </div>
    @endif

    @if(!$canManageAssignments || $outgoingTransferRequests->isNotEmpty())
        <div class="row g-3 mb-4">
            @if(!$canManageAssignments)
                <div class="col-12 col-xl-7">
                    <div class="card-glass h-100">
                        <h5 class="mb-3">Solicitar transferencia de ticket</h5>
                        @if($requestableRepairs->isEmpty())
                            <div class="alert alert-info mb-0">No tienes tickets asignados o asistidos para solicitar transferencia.</div>
                        @elseif($transferCandidates->isEmpty())
                            <div class="alert alert-warning mb-0">No hay tecnicos activos disponibles para recibir transferencias.</div>
                        @else
                            <form method="POST" action="{{ route('repairs.transfers.request') }}" class="row g-3">
                                @csrf
                                <div class="col-md-4">
                                    <label class="form-label">Ticket</label>
                                    <select name="ticket_id" class="form-select form-select-theme" required>
                                        <option value="">Selecciona...</option>
                                        @foreach($requestableRepairs as $repair)
                                            <option value="{{ $repair->ticket_id }}">#{{ $repair->ticket_id }} - {{ $repair->customer_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Transferir a</label>
                                    <select name="to_user_id" class="form-select form-select-theme" required>
                                        <option value="">Selecciona tecnico...</option>
                                        @foreach($transferCandidates as $candidate)
                                            <option value="{{ $candidate->id }}">{{ $candidate->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Motivo</label>
                                    <input type="text" name="reason" class="form-control form-control-theme" maxlength="1000" placeholder="Opcional">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-outline-info">Enviar solicitud</button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @endif
            <div class="col-12 {{ $canManageAssignments ? '' : 'col-xl-5' }}">
                <div class="card-glass h-100">
                    <h5 class="mb-3">Mis solicitudes recientes</h5>
                    @forelse($outgoingTransferRequests as $transferRequest)
                        <div class="d-flex justify-content-between align-items-start border-bottom border-theme pb-2 mb-2">
                            <div>
                                <div class="small fw-semibold">
                                    #{{ $transferRequest->repair->ticket_id ?? 'N/A' }}
                                    &rarr; {{ $transferRequest->toUser->name ?? 'N/A' }}
                                </div>
                                <div class="text-muted small">{{ $transferRequest->created_at->diffForHumans() }}</div>
                                @if(!empty($transferRequest->decision_note))
                                    <div class="small text-muted">{{ $transferRequest->decision_note }}</div>
                                @endif
                            </div>
                            <div class="text-end">
                                <span class="badge bg-secondary-subtle text-secondary">{{ $transferRequest->status }}</span>
                                @if($transferRequest->status === 'pending')
                                    <form method="POST" action="{{ route('repairs.transfers.cancel', $transferRequest) }}" class="mt-1">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Cancelar</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="text-muted small">No tienes solicitudes enviadas.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
    <div id="flow-view-container">
        <div class="row g-3">
            <div class="col-12 col-xl-3">
                <div class="card-glass h-100 state-column {{ $statusGroup === 'diagnostic' ? 'state-column-active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 text-warning">En espera / diagnostico</h6>
                        <span class="badge rounded-pill bg-warning text-dark">{{ $kanban['diagnostic']->count() }}</span>
                    </div>

                    <div class="ticket-state-list" data-status-group="diagnostic" data-status-index="0">
                        @forelse($kanban['diagnostic'] as $ticket)
                            @php($canEditTicket = (bool) ($ticket->can_update ?? false))
                            <button type="button" class="ticket-state-item btn-open-repair" data-ticket-id="{{ $ticket->ticket_id }}" data-can-update="{{ $canEditTicket ? '1' : '0' }}" data-show-url="{{ route('repairs.show', $ticket) }}" aria-label="Abrir ticket #{{ $ticket->ticket_id }}">
                                <div class="d-flex justify-content-between align-items-center ticket-state-item__header">
                                    <strong class="ticket-state-item__id">#{{ $ticket->ticket_id }}</strong>
                                    <small class="text-muted ticket-state-item__age">{{ $ticket->created_at->diffForHumans(null, true, true) }}</small>
                                </div>
                                <div class="small text-muted ticket-state-item__customer">{{ $ticket->customer_name }}</div>
                                <div class="small ticket-state-item__device">{{ $ticket->deviceModel->name ?? 'Dispositivo' }}</div>
                                <div class="small text-muted mt-2 pt-1 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-user text-primary me-1"></i>{{ $ticket->technician->name ?? 'Sin asignar' }}
                                </div>
                            </button>
                        @empty
                            <div class="text-muted small">No hay tickets en este estado.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-3">
                <div class="card-glass h-100 state-column {{ $statusGroup === 'in_progress' ? 'state-column-active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 text-primary">En reparacion</h6>
                        <span class="badge rounded-pill bg-primary">{{ $kanban['in_progress']->count() }}</span>
                    </div>

                    <div class="ticket-state-list" data-status-group="in_progress" data-status-index="1">
                        @forelse($kanban['in_progress'] as $ticket)
                            @php($canEditTicket = (bool) ($ticket->can_update ?? false))
                            <button type="button" class="ticket-state-item btn-open-repair" data-ticket-id="{{ $ticket->ticket_id }}" data-can-update="{{ $canEditTicket ? '1' : '0' }}" data-show-url="{{ route('repairs.show', $ticket) }}" aria-label="Abrir ticket #{{ $ticket->ticket_id }}">
                                <div class="d-flex justify-content-between align-items-center ticket-state-item__header">
                                    <strong class="ticket-state-item__id">#{{ $ticket->ticket_id }}</strong>
                                    <small class="text-muted ticket-state-item__age">{{ $ticket->created_at->diffForHumans(null, true, true) }}</small>
                                </div>
                                <div class="small text-muted ticket-state-item__customer">{{ $ticket->customer_name }}</div>
                                <div class="small ticket-state-item__device">{{ $ticket->deviceModel->name ?? 'Dispositivo' }}</div>
                                <div class="small text-muted mt-2 pt-1 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-user text-primary me-1"></i>{{ $ticket->technician->name ?? 'Sin asignar' }}
                                </div>
                            </button>
                        @empty
                            <div class="text-muted small">No hay tickets en este estado.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-3">
                <div class="card-glass h-100 state-column {{ $statusGroup === 'testing' ? 'state-column-active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 text-info">Pruebas / QA</h6>
                        <span class="badge rounded-pill bg-info text-dark">{{ $kanban['testing']->count() }}</span>
                    </div>

                    <div class="ticket-state-list" data-status-group="testing" data-status-index="2">
                        @forelse($kanban['testing'] as $ticket)
                            @php($canEditTicket = (bool) ($ticket->can_update ?? false))
                            <button type="button" class="ticket-state-item btn-open-repair" data-ticket-id="{{ $ticket->ticket_id }}" data-can-update="{{ $canEditTicket ? '1' : '0' }}" data-show-url="{{ route('repairs.show', $ticket) }}" aria-label="Abrir ticket #{{ $ticket->ticket_id }}">
                                <div class="d-flex justify-content-between align-items-center ticket-state-item__header">
                                    <strong class="ticket-state-item__id">#{{ $ticket->ticket_id }}</strong>
                                    <small class="text-muted ticket-state-item__age">{{ $ticket->created_at->diffForHumans(null, true, true) }}</small>
                                </div>
                                <div class="small text-muted ticket-state-item__customer">{{ $ticket->customer_name }}</div>
                                <div class="small ticket-state-item__device">{{ $ticket->deviceModel->name ?? 'Dispositivo' }}</div>
                                <div class="small text-muted mt-2 pt-1 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-user text-primary me-1"></i>{{ $ticket->technician->name ?? 'Sin asignar' }}
                                </div>
                            </button>
                        @empty
                            <div class="text-muted small">No hay tickets en este estado.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-3">
                <div class="card-glass h-100 state-column {{ $statusGroup === 'ready' ? 'state-column-active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="mb-0 text-success">Listo / entregado</h6>
                        <span class="badge rounded-pill bg-success">{{ $kanban['ready']->count() }}</span>
                    </div>

                    <div class="ticket-state-list" data-status-group="ready" data-status-index="3">
                        @forelse($kanban['ready'] as $ticket)
                            @php($canEditTicket = (bool) ($ticket->can_update ?? false))
                            <button type="button" class="ticket-state-item btn-open-repair" data-ticket-id="{{ $ticket->ticket_id }}" data-can-update="{{ $canEditTicket ? '1' : '0' }}" data-show-url="{{ route('repairs.show', $ticket) }}" aria-label="Abrir ticket #{{ $ticket->ticket_id }}">
                                <div class="d-flex justify-content-between align-items-center ticket-state-item__header">
                                    <strong class="ticket-state-item__id">#{{ $ticket->ticket_id }}</strong>
                                    <small class="text-muted ticket-state-item__age">{{ $ticket->created_at->diffForHumans(null, true, true) }}</small>
                                </div>
                                <div class="small text-muted ticket-state-item__customer">{{ $ticket->customer_name }}</div>
                                <div class="small ticket-state-item__device">{{ $ticket->deviceModel->name ?? 'Dispositivo' }}</div>
                                <div class="small text-muted mt-2 pt-1 border-top border-secondary border-opacity-25">
                                    <i class="fa-solid fa-user text-primary me-1"></i>{{ $ticket->technician->name ?? 'Sin asignar' }}
                                </div>
                            </button>
                        @empty
                            <div class="text-muted small">No hay tickets en este estado.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="list-view-container" class="d-none mt-3">
        <div class="card-glass">
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>Ticket</th>
                            <th>Cliente</th>
                            <th>Dispositivo</th>
                            <th>Falla</th>
                            <th>Estado</th>
                            <th>Tecnico</th>
                            <th>Asistentes</th>
                            <th>Ingreso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($repairs as $repair)
                            <tr>
                                <td class="fw-bold text-accent">#{{ $repair->ticket_id }}</td>
                                <td>{{ $repair->customer_name }}</td>
                                <td>{{ $repair->deviceModel->name ?? 'N/A' }}</td>
                                <td>{{ Str::limit($repair->fault_description, 40) }}</td>
                                <td>
                                    @if(in_array($repair->status, ['pending', 'diagnostic', 'diagnosing'], true))
                                        <span class="badge-status badge-pending">En espera / diagnostico</span>
                                    @elseif(in_array($repair->status, ['in_progress', 'repairing'], true))
                                        <span class="badge-status badge-progress">En reparacion</span>
                                    @elseif($repair->status === 'testing')
                                        <span class="badge-status badge-progress">Pruebas</span>
                                    @elseif(in_array($repair->status, ['ready', 'delivered'], true))
                                        <span class="badge-status badge-completed">Listo / entregado</span>
                                    @else
                                        <span class="badge-status badge-pending">{{ $repair->status }}</span>
                                    @endif
                                </td>
                                <td>{{ $repair->technician->name ?? 'Sin asignar' }}</td>
                                <td class="small text-muted">
                                    @if($repair->assistingTechnicians->isEmpty())
                                        Sin asistentes
                                    @else
                                        {{ $repair->assistingTechnicians->pluck('name')->join(', ') }}
                                    @endif
                                </td>
                                <td class="text-muted">{{ $repair->created_at->format('d M H:i') }}</td>
                                <td>
                                    @php($canEditRepair = (bool) ($repair->can_update ?? false))
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-info" href="{{ route('repairs.show', $repair) }}">Ver</a>
                                        @if($canEditRepair)
                                            <button type="button" class="btn btn-sm btn-outline-light btn-open-repair" data-ticket-id="{{ $repair->ticket_id }}" data-can-update="1" data-show-url="{{ route('repairs.show', $repair) }}">Editar</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">No hay reparaciones con esos filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@include('partials.new-ticket-modal')

<div class="modal fade" id="updateRepairModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal border-primary">
            <div class="modal-header border-bottom border-secondary border-opacity-25">
                <h5 class="modal-title fw-bold text-light"><i class="fa-solid fa-screwdriver-wrench me-2 text-primary"></i>Actualizar reparacion</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="updateRepairForm">
                    <input type="hidden" id="update_ticket_id" name="ticket_id">

                    <div class="mb-3">
                        <h6 class="fw-bold" id="modal_device_name">Dispositivo</h6>
                        <div class="text-muted small">
                            Ticket <span id="modal_ticket_id">#-</span> &middot; Cliente: <span id="modal_customer_name">-</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="update_status" class="form-label text-light">Nuevo estado</label>
                        <select class="form-select bg-dark border-secondary text-light" id="update_status" name="status">
                            <option value="pending">En espera</option>
                            <option value="diagnostic">Diagnostico</option>
                            <option value="in_progress">En reparacion</option>
                            <option value="testing">Pruebas / QA</option>
                            <option value="ready">Listo para entrega</option>
                            <option value="delivered">Entregado</option>
                            <option value="cancelled">Cancelado</option>
                        </select>
                    </div>

                    @if($canManageAssignments)
                        <div class="mb-3">
                            <label for="update_technician_id" class="form-label text-light">Tecnico responsable</label>
                            <select class="form-select bg-dark border-secondary text-light" id="update_technician_id" name="technician_id">
                                <option value="">Sin cambio</option>
                                @foreach($technicians as $tech)
                                    <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="assisting_technicians" class="form-label text-light">Tecnicos asistentes</label>
                            <select class="form-select bg-dark border-secondary text-light" id="assisting_technicians" name="assisting_technicians[]" multiple style="height: 110px;">
                                @foreach($technicians as $tech)
                                    <option value="{{ $tech->id }}">{{ $tech->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text text-muted small">Ctrl/Cmd para seleccionar varios.</div>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="technician_notes" class="form-label text-light">Notas del tecnico</label>
                        <textarea class="form-control bg-dark border-secondary text-light" id="technician_notes" name="technician_notes" rows="4"></textarea>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="notify_customer" name="notify_customer">
                        <label class="form-check-label text-light" for="notify_customer">
                            Notificar al cliente
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top border-secondary border-opacity-25">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cerrar</button>
                <button type="button" class="btn btn-primary" id="btn-submit-update">Actualizar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script id="repairs-index-config" type="application/json">{!! json_encode($repairsClientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js" defer></script>
    @vite(['resources/js/repairs-index.js'])
@endpush
