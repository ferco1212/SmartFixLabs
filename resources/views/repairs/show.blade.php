@extends('layouts.app')

@section('title', 'Detalle de Ticket')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Detalle del Ticket #{{ $repair->ticket_id }}</h2>
            <p class="text-muted mb-0">Informacion del dispositivo y evidencia fotografica</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('repairs.index', ['q' => $repair->ticket_id]) }}" class="btn btn-outline-light">
                <i class="fa-solid fa-arrow-left me-2"></i>Volver
            </a>
            @can('update', $repair)
                <button type="button" class="btn btn-warning text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#editLegalDetailsModal">
                    <i class="fa-solid fa-pen-to-square me-2"></i>Editar Ingreso
                </button>
            @endcan
            @if(in_array($repair->status, ['ready', 'delivered'], true))
                <a href="{{ route('repairs.receipt', $repair) }}" class="btn btn-theme" target="_blank">
                    <i class="fa-solid fa-print me-2"></i>Imprimir Recibo
                </a>
            @endif
            @if($repair->status === 'delivered' && !$repair->is_warranty_claim)
                <form action="{{ route('repairs.warranty', $repair) }}" method="POST" class="d-inline" onsubmit="return confirm('Estas seguro de generar un ticket de garantia (RMA) a costo $0 para este equipo?');">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-shield-halved me-2"></i>Ingresar por Garantia de Pieza
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-7">
            <div class="card-glass p-4">
                <h5 class="mb-3">Datos del Dispositivo</h5>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="text-muted small">Cliente</div>
                        <div>{{ $repair->customer_name }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Telefono</div>
                        <div>{{ $repair->customer_phone ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Marca</div>
                        <div>{{ $repair->brand->name ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Modelo</div>
                        <div>{{ $repair->deviceModel->name ?? 'N/A' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">IMEI / Serial</div>
                        <div>{{ $repair->imei ?: 'Sin IMEI' }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Estado</div>
                        <div>
                            {{ strtoupper($repair->status) }}
                            @if($repair->is_warranty_claim)
                                <span class="badge bg-danger ms-2"><i class="fa-solid fa-shield-halved"></i> Garantia (RMA)</span>
                            @endif
                            @php
                                $wasLegallyEdited = $repair->activityLogs->where('event_type', 'legal_data_ammended')->isNotEmpty();
                            @endphp
                            @if($wasLegallyEdited)
                                <span class="badge bg-warning ms-1 text-dark" title="Datos originales del ingreso modificados posteriormente"><i class="fa-solid fa-triangle-exclamation"></i> Editado Post-Ingreso</span>
                            @endif
                            @if($repair->parent_repair_id)
                                <a href="{{ route('repairs.show', $repair->parentRepair) }}" class="badge bg-secondary ms-1 text-decoration-none">Ver Original</a>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Tecnicos Asistentes</div>
                        <div>
                            @if($repair->assistingTechnicians->isNotEmpty())
                                {{ $repair->assistingTechnicians->pluck('name')->join(', ') }}
                            @else
                                <span class="text-muted">Ninguno</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Falla Reportada</div>
                        <div>{{ $repair->fault_description }}</div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Notas del Tecnico</div>
                        <div>{{ $repair->technician_notes ?: 'Sin notas.' }}</div>
                    </div>
                </div>
            </div>

            <div class="card-glass p-4 mt-4 border-warning">
                <h5 class="mb-3 text-warning"><i class="fa-solid fa-scale-balanced me-2"></i>Respaldo Legal</h5>
                <div class="row g-3">
                    <div class="col-12">
                        <div class="text-muted small">Estado fisico del equipo (recepcion)</div>
                        <div class="p-2 border border-secondary rounded bg-dark-subtle mt-1 text-light">
                            {{ $repair->physical_condition_notes ?: 'No se registraron notas sobre el estado fisico inicial.' }}
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small">Terminos y condiciones</div>
                        <div class="mt-1">
                            @if($repair->terms_accepted)
                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Aceptados por el cliente</span>
                            @else
                                <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i>No aceptados</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="text-muted small">Firma del Cliente</div>
                        <div class="mt-2 bg-white rounded border border-secondary p-2 text-center" style="height: 120px;">
                            @if($repair->customer_signature_path)
                                <img src="{{ \App\Support\MediaStorage::url($repair->customer_signature_path) }}" alt="Firma del Cliente" class="img-fluid" style="max-height: 100px;">
                            @else
                                <span class="text-muted d-block mt-4">Sin firma digital.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-glass p-4 mt-4">
                <h5 class="mb-3">Trazabilidad del Ticket</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="text-muted small">Ingresado por</div>
                        <div>{{ $repair->creator->name ?? 'Sin registro' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Tecnico actual</div>
                        <div>{{ $repair->technician->name ?? 'Sin asignar' }}</div>
                    </div>
                    <div class="col-md-4">
                        <div class="text-muted small">Asistentes actuales</div>
                        <div>
                            @if($repair->assistingTechnicians->isNotEmpty())
                                {{ $repair->assistingTechnicians->pluck('name')->join(', ') }}
                            @else
                                Sin asistentes
                            @endif
                        </div>
                    </div>
                </div>

                @php
                    $transferHistory = $repair->transferRequests->sortByDesc('created_at');
                @endphp
                <h6 class="mb-2">Historial de Transferencias</h6>
                @if($transferHistory->isEmpty())
                    <div class="text-muted small mb-4">Sin transferencias registradas.</div>
                @else
                    <div class="table-responsive mb-4">
                        <table class="table-custom table-sm">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Flujo</th>
                                    <th>Solicita</th>
                                    <th>Estado</th>
                                    <th>Decision</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transferHistory as $transfer)
                                    <tr>
                                        <td>{{ $transfer->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                                        <td>{{ $transfer->fromUser->name ?? 'Sin origen' }} -> {{ $transfer->toUser->name ?? 'Sin destino' }}</td>
                                        <td>{{ $transfer->requester->name ?? 'N/A' }}</td>
                                        <td>{{ strtoupper($transfer->status) }}</td>
                                        <td>
                                            {{ $transfer->decidedBy->name ?? '-' }}
                                            @if($transfer->decision_note)
                                                <div class="small text-muted">{{ $transfer->decision_note }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @php
                    $activity = $repair->activityLogs->take(40);
                @endphp
                <h6 class="mb-2">Bitacora de Proceso</h6>
                @if($activity->isEmpty())
                    <div class="text-muted small">Sin eventos de bitacora registrados.</div>
                @else
                    <div class="timeline-stack">
                        @foreach($activity as $event)
                            <div class="border-start border-theme ps-3 mb-3">
                                <div class="small text-muted">{{ $event->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                <div class="fw-semibold">{{ $event->summary }}</div>
                                <div class="small text-muted">
                                    Actor: {{ $event->actor->name ?? 'Sistema' }}
                                    @if($event->event_type)
                                        | Evento: {{ $event->event_type }}
                                    @endif
                                </div>
                                @if(!empty($event->details))
                                    <div class="small mt-1">{{ $event->details }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <!-- Panel de Finanzas / Estado de Cuenta -->
            <div class="card-glass p-4 mb-4 border-success">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0 text-success"><i class="fa-solid fa-money-bill-wave me-2"></i>Estado de Cuenta</h5>
                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#addPaymentModal">
                        <i class="fa-solid fa-plus me-1"></i>Abonar
                    </button>
                </div>
                
                @php
                    $payments = $repair->payments->sortBy('created_at');
                    $totalPaid = $payments->sum('amount');
                    $balance = max(0, $repair->estimated_cost - $totalPaid);
                @endphp

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Presupuesto Estimado:</span>
                    <span class="fw-bold">${{ number_format($repair->estimated_cost, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3 pb-2 border-bottom border-secondary border-opacity-25">
                    <span class="text-muted">Total Abonado:</span>
                    <span class="text-success fw-bold">${{ number_format($totalPaid, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span class="text-light">Saldo Pendiente:</span>
                    <span class="text-warning fw-bold fs-5">${{ number_format($balance, 2) }}</span>
                </div>

                @if($payments->isNotEmpty())
                    <h6 class="text-muted small mt-3 mb-2">Historial de Pagos</h6>
                    <div class="table-responsive">
                        <table class="table-custom table-sm text-light font-monospace" style="font-size: 0.85rem;">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Método</th>
                                    <th>Tipo</th>
                                    <th class="text-end">Monto</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($payments as $payment)
                                    <tr>
                                        <td>{{ $payment->created_at->format('d/m/y H:i') }}</td>
                                        <td>
                                            @if($payment->payment_method === 'cash') <i class="fa-solid fa-coins text-warning" title="Efectivo"></i>
                                            @elseif($payment->payment_method === 'card') <i class="fa-regular fa-credit-card text-info" title="Tarjeta"></i>
                                            @else <i class="fa-solid fa-building-columns text-primary" title="Transferencia"></i> @endif
                                        </td>
                                        <td>{{ ucfirst($payment->payment_type) }}</td>
                                        <td class="text-end text-success">+${{ number_format($payment->amount, 2) }}</td>
                                        <td class="text-end">
                                            @can('update', $repair)
                                                <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Revertir este pago?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0 m-0"><i class="fa-solid fa-trash-can"></i></button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card-glass p-4 mb-4">
                <h5 class="mb-3">Piezas Asignadas (Mermas)</h5>

                @if($repair->parts->count() > 0)
                    <div class="table-responsive mb-3">
                        <table class="table-custom table-sm text-light">
                            <thead>
                                <tr>
                                    <th>Pieza</th>
                                    <th>Cant.</th>
                                    <th>Costo/U</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($repair->parts as $part)
                                    <tr>
                                        <td>{{ $part->name }} <br> <small class="text-muted">{{ $part->sku }}</small></td>
                                        <td>{{ $part->pivot->quantity }}</td>
                                        <td>${{ number_format($part->pivot->unit_price_at_time, 2) }}</td>
                                        <td>${{ number_format($part->pivot->unit_price_at_time * $part->pivot->quantity, 2) }}</td>
                                        <td class="text-end">
                                            <form action="{{ route('repairs.parts.remove', [$repair, $part]) }}" method="POST" onsubmit="return confirm('Remover esta pieza y devolver al stock?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-link text-danger p-0"><i class="fa-solid fa-xmark"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-muted mb-3 small">No se han asignado piezas a este ticket.</div>
                @endif

                <form action="{{ route('repairs.parts.add', $repair) }}" method="POST" class="border-top border-secondary pt-3 mt-3">
                    @csrf
                    <div class="row g-2">
                        <div class="col-8">
                            <select name="inventory_item_id" class="form-select bg-dark border-secondary text-light form-select-sm" required>
                                <option value="">Anadir repuesto al ticket...</option>
                                @foreach($inventoryItems as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} (Stock: {{ $item->stock }} | ${{ number_format($item->price, 2) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-3">
                            <input type="number" name="quantity" class="form-control bg-dark border-secondary text-light form-control-sm" value="1" min="1" required>
                        </div>
                        <div class="col-1">
                            <button type="submit" class="btn btn-sm btn-theme w-100"><i class="fa-solid fa-plus"></i></button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-glass p-4">
                <h5 class="mb-3">Fotos Adjuntas</h5>
                @php 
                    $photos = is_array($repair->photos) ? $repair->photos : []; 
                @endphp
                @if(count($photos) === 0)
                    <div class="text-muted">Sin fotos adjuntas.</div>
                @else
                    <div class="row g-2">
                        @foreach($photos as $photo)
                            @php $photoUrl = \App\Support\MediaStorage::url($photo); @endphp
                            <div class="col-6">
                                <a href="{{ $photoUrl }}" target="_blank">
                                    <img src="{{ $photoUrl }}" alt="Foto ticket {{ $repair->ticket_id }}" class="img-fluid rounded border border-secondary">
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal de Edicion Legal y Fotografica Post-Ingreso -->
<div class="modal fade" id="editLegalDetailsModal" tabindex="-1" aria-labelledby="editLegalDetailsModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form action="{{ route('repairs.update.legal', $repair) }}" method="POST" enctype="multipart/form-data" id="editLegalForm" class="modal-content card-glass">
            @csrf
            @method('PATCH')
            <div class="modal-header border-secondary border-opacity-25 pb-3">
                <h5 class="modal-title text-warning" id="editLegalDetailsModalLabel">
                    <i class="fa-solid fa-scale-balanced me-2"></i>Modificar Datos de Ingreso
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning border-0 bg-warning bg-opacity-25 text-warning mb-4">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <strong>Advertencia Legal:</strong> Cualquier cambio a la condicion original (fotos, firma, fallas) quedara <strong>registrado permanentemente en la bitacora de auditoria</strong> junto con la fecha y hora de la enmienda para respaldo tuyo y del cliente.
                </div>

                <div class="mb-3">
                    <label for="fault_description" class="form-label text-light">Falla Reportada <span class="text-danger">*</span></label>
                    <textarea class="form-control bg-dark border-secondary text-light" id="fault_description" name="fault_description" rows="2" required>{{ old('fault_description', $repair->fault_description) }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="physical_condition_notes" class="form-label text-light">Estado Fisico de Recepcion</label>
                    <textarea class="form-control bg-dark border-secondary text-light" id="physical_condition_notes" name="physical_condition_notes" rows="2">{{ old('physical_condition_notes', $repair->physical_condition_notes) }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="estimated_cost" class="form-label text-light">Presupuesto Estimado <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-light">$</span>
                        <input type="number" step="0.01" min="0" class="form-control bg-dark border-secondary text-light" id="estimated_cost" name="estimated_cost" value="{{ old('estimated_cost', $repair->estimated_cost) }}" required>
                    </div>
                </div>

                <hr class="border-secondary my-4">

                <h6 class="text-light mb-3">Evidencia Fotografica</h6>
                @php 
                    $photos = is_array($repair->photos) ? $repair->photos : []; 
                @endphp
                @if(count($photos) > 0)
                    <div class="mb-3">
                        <label class="form-label small text-muted">Selecciona las fotos que deseas <strong>ELIMINAR</strong>:</label>
                        <div class="row g-2">
                            @foreach($photos as $photo)
                                <div class="col-4 col-md-3 position-relative">
                                    <div class="form-check position-absolute top-0 start-0 m-2 z-1">
                                        <input class="form-check-input bg-danger border-light fs-5" type="checkbox" name="removed_photos[]" value="{{ $photo }}" id="removePhoto{{ $loop->index }}">
                                    </div>
                                    <label for="removePhoto{{ $loop->index }}" class="w-100 h-100 cursor-pointer d-block">
                                        <img src="{{ \App\Support\MediaStorage::url($photo) }}" class="img-fluid rounded border border-secondary opacity-75 hover-opacity-100" style="object-fit: cover; height: 100px; width: 100%;" alt="Evidencia">
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
                
                <div class="mb-3">
                    <label for="new_photos" class="form-label text-light">Agregar Nuevas Fotos (Maximo 10 en total)</label>
                    <input class="form-control bg-dark border-secondary text-light" type="file" id="new_photos" name="new_photos[]" accept="image/*" multiple>
                    <div class="form-text text-muted">Tamaño maximo sugerido de 5MB por foto.</div>
                </div>

                <hr class="border-secondary my-4">

                <h6 class="text-light mb-3">Renovacion de Firma y Terminos</h6>
                <div class="form-check mb-3">
                    <input class="form-check-input bg-dark border-secondary" type="checkbox" value="1" id="terms_accepted_modal" name="terms_accepted" {{ $repair->terms_accepted ? 'checked' : '' }}>
                    <label class="form-check-label text-light small" for="terms_accepted_modal">
                        El cliente acepta los <a href="{{ route('legal.terms') }}" target="_blank" class="text-info text-decoration-none">terminos y condiciones</a> (Modificar solo si es necesario).
                    </label>
                </div>
                
                <div class="mb-2">
                    <label class="form-label text-light d-flex justify-content-between">
                        Firma Digital Actualizada
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="clearUpdateSignatureBtn">Limpiar Firma</button>
                    </label>
                    <div class="bg-white rounded border border-secondary" style="touch-action: none;">
                        <canvas id="updateSignatureCanvas" class="w-100" style="height: 150px; cursor: crosshair;"></canvas>
                    </div>
                    <input type="hidden" name="customer_signature_data" id="update_signature_data">
                    <div class="form-text text-muted">Si no se dibuja una nueva firma, se mantendra la anterior.</div>
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25 pt-3">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-warning text-dark fw-bold">Guardar Cambios y Registrar Auditoria</button>
            </div>
        </form>
</div>

<!-- Modal para Registrar Nuevo Pago -->
<div class="modal fade" id="addPaymentModal" tabindex="-1" aria-labelledby="addPaymentModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog">
        <form action="{{ route('repairs.payments.store', $repair) }}" method="POST" class="modal-content card-glass border-success">
            @csrf
            <div class="modal-header border-secondary border-opacity-25 pb-3">
                <h5 class="modal-title text-success" id="addPaymentModalLabel">
                    <i class="fa-solid fa-money-bill-wave me-2"></i>Registrar Pago
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 d-flex justify-content-between p-3 bg-dark-subtle rounded border border-secondary">
                    <span class="text-muted">Saldo Pendiente:</span>
                    <span class="text-warning fw-bold fs-5">${{ number_format(max(0, $repair->estimated_cost - $repair->payments->sum('amount')), 2) }}</span>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Monto a Cobrar <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-dark border-secondary text-light">$</span>
                        <input type="number" step="0.01" min="0.01" class="form-control bg-dark border-secondary text-light" name="amount" value="{{ max(0, $repair->estimated_cost - $repair->payments->sum('amount')) }}" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label text-light">Método de Pago</label>
                        <select class="form-select bg-dark border-secondary text-light" name="payment_method" required>
                            <option value="cash">Efectivo 💵</option>
                            <option value="card">Tarjeta 💳</option>
                            <option value="transfer">Transferencia / Zelle 🏦</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-light">Tipo de Pago</label>
                        <select class="form-select bg-dark border-secondary text-light" name="payment_type" required>
                            <option value="partial">Abono Parcial</option>
                            <option value="advance">Anticipo / Inicial</option>
                            <option value="final">Liquidación Final</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Referencia / Folio (Opcional)</label>
                    <input type="text" class="form-control bg-dark border-secondary text-light" name="reference_number" placeholder="Ej. Terminación tarjeta, # folio transferencia">
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Notas adicionales (Opcional)</label>
                    <textarea class="form-control bg-dark border-secondary text-light" name="notes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-25 pt-3">
                <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success text-dark fw-bold">Registrar Cobro</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar modal signature pad
    const updateCanvas = document.getElementById('updateSignatureCanvas');
    if(updateCanvas) {
        // resize
        function resizeCanvas(canvas) {
            const ratio =  Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = canvas.offsetWidth * ratio;
            canvas.height = canvas.offsetHeight * ratio;
            canvas.getContext("2d").scale(ratio, ratio);
        }
        
        window.addEventListener("resize", () => {
             resizeCanvas(updateCanvas);
        });
        resizeCanvas(updateCanvas);

        const signaturePad = new SignaturePad(updateCanvas, {
            backgroundColor: 'rgba(255, 255, 255, 1)',
            penColor: 'rgb(0, 0, 0)'
        });

        document.getElementById('clearUpdateSignatureBtn').addEventListener('click', () => {
            signaturePad.clear();
            document.getElementById('update_signature_data').value = '';
        });

        // Al enviar el formulario interceptar para extraer base64
        document.getElementById('editLegalForm').addEventListener('submit', (e) => {
            if (!signaturePad.isEmpty()) {
                document.getElementById('update_signature_data').value = signaturePad.toDataURL('image/png');
            }
        });
    }
});
</script>
@endpush
