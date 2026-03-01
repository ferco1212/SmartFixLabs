@extends('layouts.app')

@section('title', 'Recepción')

@section('content')
<!-- Dynamic Content -->
<div class="container-fluid p-0">
    <!-- Welcome Section -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Recepción Inteligente</h2>
            <p class="text-muted mb-0">Gestión de tickets en tiempo real</p>
        </div>
        <button class="btn btn-primary-glow rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal"
            data-bs-target="#newTicketModal">
            <i class="fa-solid fa-plus me-2"></i> Nuevo Ticket
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-check-circle me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i> <strong>Error al crear ticket:</strong> Por favor corrige los campos marcados.
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                var myModal = new bootstrap.Modal(document.getElementById('newTicketModal'));
                myModal.show();
            });
        </script>
    @endif

    <!-- Stats Rows -->
    <div class="row g-4 mb-5">
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card-glass stat-card">
                <div>
                    <div class="text-muted mb-1" style="font-size: 0.85rem;">En Espera</div>
                    <div class="fs-3 fw-bold">{{ $tickets_waiting }}</div>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning">
                    <i class="fa-regular fa-clock"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card-glass stat-card">
                <div>
                    <div class="text-muted mb-1" style="font-size: 0.85rem;">En Reparación</div>
                    <div class="fs-3 fw-bold">{{ $tickets_repairing }}</div>
                </div>
                <div class="stat-icon">
                    <i class="fa-solid fa-screwdriver"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card-glass stat-card">
                <div>
                    <div class="text-muted mb-1" style="font-size: 0.85rem;">Listos para Entrega</div>
                    <div class="fs-3 fw-bold">{{ $tickets_ready }}</div>
                </div>
                <div class="stat-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-check-double"></i>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card-glass stat-card">
                <div>
                    <div class="text-muted mb-1" style="font-size: 0.85rem;">Ingresos Hoy</div>
                    <div class="fs-3 fw-bold">${{ number_format($income_today, 2) }}</div>
                </div>
                <div class="stat-icon bg-info-subtle text-info">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Tickets Table -->
    <div class="card-glass">
        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Tickets Recientes</h5>
                <button class="btn btn-outline-light btn-sm" onclick="resetFilters()"><i
                        class="fa-solid fa-filter-circle-xmark me-1"></i>Limpiar Filtros</button>
            </div>

            <!-- Filters -->
            <div class="row g-2">
                <div class="col-12 col-md-3">
                    <label for="filter-model" class="form-label text-muted small mb-1">Modelo</label>
                    <input type="text" id="filter-model" class="form-control form-control-theme form-control-sm"
                        placeholder="Buscar...">
                </div>
                <div class="col-12 col-md-3">
                    <label for="filter-fault" class="form-label text-muted small mb-1">Falla Reportada</label>
                    <input type="text" id="filter-fault" class="form-control form-control-theme form-control-sm"
                        placeholder="Buscar...">
                </div>
                <div class="col-12 col-md-3">
                    <label for="filter-status" class="form-label text-muted small mb-1">Estado</label>
                    <select id="filter-status" class="form-select form-select-theme form-select-sm">
                        <option value="">Todos</option>
                        <option value="En Reparación">En Reparación</option>
                        <option value="Diagnóstico">Diagnóstico</option>
                        <option value="Listo">Listo</option>
                        <option value="Entregado">Entregado</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="filter-date" class="form-label text-muted small mb-1">Fecha de Ingreso</label>
                    <input type="date" id="filter-date" class="form-control form-control-theme form-control-sm">
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>ID Ticket</th>
                        <th>Cliente</th>
                        <th>Dispositivo</th>
                        <th>Falla Reportada</th>
                        <th>Estado</th>
                        <th>Ingreso</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent_tickets as $ticket)
                    <tr>
                        <td class="fw-bold text-accent">#{{ $ticket->ticket_id }}</td>
                        <td>{{ $ticket->customer_name }}</td>
                        <td>{{ $ticket->deviceModel->name ?? 'N/A' }}</td>
                        <td>{{ Str::limit($ticket->fault_description, 20) }}</td>
                        <td>
                            @if($ticket->status == 'pending' || $ticket->status == 'diagnostic')
                                <span class="badge-status badge-pending">En Espera / Diagnóstico</span>
                            @elseif($ticket->status == 'in_progress')
                                <span class="badge-status badge-progress">En Reparación</span>
                            @elseif($ticket->status == 'ready')
                                <span class="badge-status badge-completed">Listo</span>
                            @elseif($ticket->status == 'delivered')
                                <span class="badge-status badge-completed">Entregado</span>
                            @else
                                <span class="badge-status badge-pending">{{ ucfirst($ticket->status) }}</span>
                            @endif
                        </td>
                        <td class="text-muted" title="{{ $ticket->created_at }}">{{ $ticket->created_at->diffForHumans() }}</td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-link text-muted p-0" data-bs-toggle="dropdown">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end glass-modal border-theme shadow">
                                    <li><a class="dropdown-item text-theme" href="{{ route('repairs.show', $ticket) }}"><i
                                                class="fa-solid fa-eye me-2 text-info"></i>Ver Detalles</a></li>
                                    <li><a class="dropdown-item text-theme" href="{{ route('repairs.index', ['q' => $ticket->ticket_id]) }}"><i
                                                class="fa-solid fa-pen me-2 text-warning"></i>Editar</a></li>
                                    <li><a class="dropdown-item text-theme" href="{{ route('repairs.index', ['q' => $ticket->ticket_id]) }}"><i
                                                class="fa-solid fa-rotate me-2 text-success"></i>Cambiar
                                            Estado</a></li>
                                    <li><a class="dropdown-item text-theme" target="_blank" href="https://wa.me/{{ preg_replace('/\\D+/', '', $ticket->customer_phone ?? '') }}?text={{ urlencode('Hola ' . $ticket->customer_name . ', actualizacion de tu ticket ' . $ticket->ticket_id) }}"><i
                                                class="fa-brands fa-whatsapp me-2 text-success"></i>Enviar
                                            WhatsApp</a></li>
                                    @if(in_array($ticket->status, ['ready', 'delivered'], true))
                                        <li><a class="dropdown-item text-theme" href="{{ route('repairs.receipt', $ticket) }}" target="_blank"><i
                                                    class="fa-solid fa-print me-2 text-theme"></i>Imprimir
                                                Recibo</a></li>
                                    @else
                                        <li><span class="dropdown-item text-muted" title="Disponible cuando este listo para entrega"><i
                                                    class="fa-solid fa-print me-2"></i>Imprimir
                                                Recibo</span></li>
                                    @endif
                                    <li>
                                        <hr class="dropdown-divider border-theme">
                                    </li>
                                    <li>
                                        <form action="{{ route('repairs.destroy', $ticket) }}" method="POST" onsubmit="return handleReceptionDelete(event, this);" data-status="{{ $ticket->status }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="delete_reason" value="">
                                            <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-trash me-2"></i>Eliminar</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No hay tickets recientes</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('partials.new-ticket-modal')
@endsection

@push('scripts')
<!-- Filter Logic -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const table = document.querySelector('table tbody');
        const rows = table.querySelectorAll('tr');

        const filterModel = document.getElementById('filter-model');
        const filterFault = document.getElementById('filter-fault');
        const filterStatus = document.getElementById('filter-status');
        const filterDate = document.getElementById('filter-date');

        function filterTable() {
            const modelValue = filterModel.value.toLowerCase();
            const faultValue = filterFault.value.toLowerCase();
            const statusValue = filterStatus.value.toLowerCase();
            const dateValue = filterDate.value; // YYYY-MM-DD

            rows.forEach(row => {
                const modelText = row.children[2].textContent.toLowerCase();
                const faultText = row.children[3].textContent.toLowerCase();
                const statusText = row.children[4].textContent.toLowerCase();
                // Assuming date is in column 5 (index 5) or we map "Hace 2h" to today for demo purposes
                // For static demo without real dates, we might skip date exact matching or just mock it.
                // Let's implement basic string matching for now.

                let show = true;

                if (modelValue && !modelText.includes(modelValue)) show = false;
                if (faultValue && !faultText.includes(faultValue)) show = false;
                if (statusValue && !statusText.includes(statusValue)) show = false;

                // Simple date logic for demo: if date filter is set, show random results or nothing since we have "Hace Xh"
                // To be useful in this static demo, let's treat date filter as strict visual reset if it's not empty, 
                // or maybe just ignore it since data is relative string. 
                // Actually, let's mock it: if date is selected, filter by "Ayer" or date string if present.
                // row.children[5] is "Ingreso" -> "Hace 2h", "Ayer", "03 Feb"
                const dateText = row.children[5].textContent.trim();
                if (dateValue) {
                    // Very basic mapping for demo purposes
                    // If user picks today, match "hace", if yesterday match "ayer"
                    const selectedDate = new Date(dateValue);
                    const today = new Date();
                    const isToday = selectedDate.toDateString() === today.toDateString();

                    if (isToday && !dateText.toLowerCase().includes('hace')) show = false;
                    if (!isToday && dateText.toLowerCase().includes('hace')) show = false;
                }

                row.style.display = show ? '' : 'none';
            });
        }

        // Events
        [filterModel, filterFault, filterStatus, filterDate].forEach(input => {
            input.addEventListener('input', filterTable);
        });

        // Global helper
        window.resetFilters = () => {
            filterModel.value = '';
            filterFault.value = '';
            filterStatus.value = '';
            filterDate.value = '';
            filterTable();
        }
    });

    function handleReceptionDelete(event, form) {
        event.preventDefault();

        const status = (form.dataset.status || '').toLowerCase();
        const initialStatuses = ['pending', 'diagnostic'];

        if (initialStatuses.includes(status)) {
            if (confirm('Eliminar reparacion en estado inicial?')) {
                form.submit();
            }
            return false;
        }

        const reason = prompt('Este ticket no esta en estado inicial. Indica el motivo de eliminacion:');
        if (!reason || reason.trim().length < 10) {
            alert('Debes indicar un motivo de al menos 10 caracteres.');
            return false;
        }

        form.querySelector('input[name="delete_reason"]').value = reason.trim();
        form.submit();
        return false;
    }
</script>
@endpush


