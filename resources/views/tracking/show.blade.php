<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estado {{ $repair->ticket_id }} - SmartFixLabs</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #343a40; }
        .tracking-card { border-radius: 12px; border: none; box-shadow: 0 4px 20px rgba(0,0,0,0.05); }
        .timeline { position: relative; padding-left: 30px; list-style: none; }
        .timeline::before { content: ''; position: absolute; left: 11px; top: 0; bottom: 0; width: 2px; background: #e9ecef; }
        .timeline-item { position: relative; padding-bottom: 1.5rem; }
        .timeline-item::before { content: ''; position: absolute; left: -25px; top: 4px; width: 14px; height: 14px; border-radius: 50%; background: #0d6efd; border: 2px solid #fff; box-shadow: 0 0 0 2px #0d6efd; z-index: 1; }
        .timeline-item.old-status::before { background: #adb5bd; box-shadow: 0 0 0 2px #adb5bd; }
        .timeline-date { font-size: 0.8rem; color: #6c757d; font-weight: 500; margin-bottom: 2px; }
        .timeline-content { background: #fff; border: 1px solid #e9ecef; padding: 12px 16px; border-radius: 8px; font-size: 0.95rem; }
        .detail-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: #6c757d; margin-bottom: 2px; }
        .detail-value { font-weight: 600; font-size: 1rem; color: #212529; }
        .whatsapp-btn { background-color: #25D366; color: white; transition: all 0.3s ease; }
        .whatsapp-btn:hover { background-color: #128C7E; color: white; transform: translateY(-2px); }
    </style>
</head>
<body>
    @php
        $tallerName = optional($repair->business)->store_display_name ?? optional($repair->business)->name ?? 'Taller';
        $whatsapp = optional($repair->business)->whatsapp_phone ?? optional($repair->business)->contact_phone ?? '';
        // Limpiamos el número de whatsapp para la URL
        $whatsappClean = preg_replace('/[^0-9]/', '', $whatsapp);
    @endphp

    <main class="container py-4 py-md-5" style="max-width: 680px;">
        <!-- Cabecera -->
        <div class="text-center mb-4">
            <h2 class="fw-bold mb-1">{{ $tallerName }}</h2>
            <p class="text-muted small mb-0">Seguimiento de Reparación</p>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0 fw-bold">Ticket <span class="text-primary">#{{ $repair->ticket_id }}</span></h5>
            <a href="{{ route('tracking.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Nueva consulta
            </a>
        </div>

        <div class="card tracking-card mb-4">
            <div class="card-body p-4">
                <div class="row g-4 mb-4 pb-4 border-bottom">
                    <!-- Equipo -->
                    <div class="col-6 col-md-4">
                        <div class="detail-label">Equipo</div>
                        <div class="detail-value text-primary">
                            <i class="fa-solid fa-mobile-screen me-1"></i> 
                            {{ $repair->brand->name ?? 'N/D' }} {{ $repair->deviceModel->name ?? '' }}
                        </div>
                    </div>
                    <!-- Ingreso -->
                    <div class="col-6 col-md-4">
                        <div class="detail-label">Ingreso</div>
                        <div class="detail-value">
                            <i class="fa-regular fa-calendar me-1"></i>
                            {{ optional($repair->created_at)->format('d/m/Y H:i') }}
                        </div>
                    </div>
                    <!-- Estado actual -->
                    <div class="col-12 col-md-4">
                        <div class="detail-label">Estado Actual</div>
                        <div class="detail-value text-capitalize text-success">
                            <i class="fa-solid fa-circle-check me-1"></i>
                            {{ str_replace('_', ' ', $repair->status) }}
                        </div>
                    </div>
                    <!-- Falla reportada -->
                    <div class="col-12">
                        <div class="detail-label">Problema Reportado</div>
                        <div class="detail-value" style="font-weight: 500;">
                            {{ $repair->fault_description }}
                        </div>
                    </div>
                </div>

                <!-- Montos -->
                <div class="row g-3 px-2 py-3 bg-light rounded-3 mb-4 text-center">
                    <div class="col-6 border-end">
                        <div class="small text-muted mb-1">Costo Estimado</div>
                        <div class="fw-bold text-dark fs-5">
                            {{ $repair->estimated_cost ? '$' . number_format($repair->estimated_cost, 2) : 'Pendiente' }}
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="small text-muted mb-1">Abonado / Adelanto</div>
                        <div class="fw-bold text-success fs-5">
                            ${{ number_format($repair->advance_payment ?? 0, 2) }}
                        </div>
                    </div>
                </div>

                <!-- Botón Contacto -->
                @if($whatsappClean)
                    <div class="d-grid mb-4">
                        <a href="https://wa.me/{{ $whatsappClean }}?text=Hola,%20quisiera%20consultar%20sobre%20mi%20reparacion%20con%20ticket%20{{ $repair->ticket_id }}" 
                           target="_blank" 
                           class="btn whatsapp-btn fw-bold py-2 rounded-pill shadow-sm">
                            <i class="fa-brands fa-whatsapp fs-5 me-2 align-middle"></i> Contactar al taller
                        </a>
                    </div>
                @endif

                <h6 class="fw-bold mb-3 mt-4"><i class="fa-solid fa-clock-rotate-left me-2"></i>Historial de Estados</h6>
                
                @if($repair->activityLogs && $repair->activityLogs->count() > 0)
                    <ul class="timeline mt-3 mb-0">
                        @foreach($repair->activityLogs as $index => $log)
                            <li class="timeline-item {{ $index === 0 ? '' : 'old-status' }}">
                                <div class="timeline-date">{{ optional($log->created_at)->format('d M - H:i a') }}</div>
                                <div class="timeline-content shadow-sm">
                                    <span class="fw-semibold text-dark">{{ $log->summary }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <ul class="timeline mt-3 mb-0">
                        <li class="timeline-item">
                            <div class="timeline-date">{{ optional($repair->updated_at)->format('d M - H:i a') }}</div>
                            <div class="timeline-content shadow-sm">
                                <span class="fw-semibold text-dark">Actualización de estado: {{ str_replace('_', ' ', $repair->status) }}</span>
                            </div>
                        </li>
                        <li class="timeline-item old-status">
                            <div class="timeline-date">{{ optional($repair->created_at)->format('d M - H:i a') }}</div>
                            <div class="timeline-content shadow-sm">
                                <span class="fw-semibold text-dark">Recepción de equipo</span>
                            </div>
                        </li>
                    </ul>
                @endif
            </div>
        </div>

        <div class="text-center text-muted small">
            <p>Gracias por confiar en <strong>{{ $tallerName }}</strong>.</p>
        </div>
    </main>
</body>
</html>
