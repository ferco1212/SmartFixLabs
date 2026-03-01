@extends('layouts.app')

@section('title', 'Reportes y Rendimiento')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">
                @if($data['isTechnician'])
                    Mi Rendimiento <span class="badge bg-primary-subtle text-primary fs-6">Personal</span>
                @else
                    Reportes de la Tienda <span class="badge bg-info-subtle text-info fs-6">Global Team</span>
                @endif
            </h2>
            <p class="text-muted mb-0">Estadisticas operativas en tiempo real.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary-glow" data-bs-toggle="modal" data-bs-target="#exportReportsModal">
                <i class="fa-solid fa-file-pdf me-2"></i> Exportar PDF
            </button>
            
            @if(auth()->user()->isSuperAdmin() || auth()->user()->hasRole('super_admin'))
                <a href="{{ route('admin.reports.global') }}" class="btn btn-outline-warning">
                    <i class="fa-solid fa-earth-americas me-2"></i> Ver Global SaaS (Crudo)
                </a>
            @endif
        </div>
    </div>

    <!-- Modal para Exportar Reportes -->
    <div class="modal fade" id="exportReportsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content glass-modal border-primary border-opacity-25 rounded-4">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title fw-bold text-theme">
                        <i class="fa-solid fa-file-export me-2 text-primary"></i>Configurar Exportación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('reports.export.pdf') }}" method="GET" target="_blank">
                    <div class="modal-body p-4">
                        <div class="mb-4">
                            <label class="form-label text-muted small">Rango de Tiempo</label>
                            <select name="range" class="form-select form-select-theme">
                                <option value="today">Hoy</option>
                                <option value="15_days">Últimos 15 días</option>
                                <option value="30_days" selected>Últimos 30 días</option>
                                <option value="quarter">Último Trimestre</option>
                                <option value="year">Último Año</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-muted small">Alcance de Datos</label>
                            <div class="d-grid gap-2">
                                <div class="form-check form-check-theme">
                                    <input class="form-check-input" type="radio" name="scope" id="scope_personal" value="personal" {{ $data['isTechnician'] ? 'checked' : '' }}>
                                    <label class="form-check-label" for="scope_personal">
                                        Personal (Mis reparaciones únicamente)
                                    </label>
                                </div>
                                @if(!$data['isTechnician'])
                                <div class="form-check form-check-theme">
                                    <input class="form-check-input" type="radio" name="scope" id="scope_workshop" value="workshop" checked>
                                    <label class="form-check-label" for="scope_workshop">
                                        Taller Completo (Todo el negocio)
                                    </label>
                                </div>
                                @endif
                                
                                @if(auth()->user()->isSuperAdmin() || auth()->user()->hasRole('super_admin'))
                                <div class="form-check form-check-theme">
                                    <input class="form-check-input" type="radio" name="scope" id="scope_global" value="global">
                                    <label class="form-check-label text-warning fw-bold" for="scope_global">
                                        <i class="fa-solid fa-earth-americas me-1"></i> Global (Toda la plataforma)
                                    </label>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-glow px-4">Generar PDF</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- REPARACIONES -->
    <h5 class="mb-3 text-theme border-bottom border-theme pb-2"><i class="fa-solid fa-wrench me-2"></i> Rendimiento Operativo</h5>
    <div class="row g-4 mb-5">
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center">
                <i class="fa-solid fa-ticket fa-2x text-muted mb-3"></i>
                <h3 class="mb-0 fw-bold">{{ $data['repairs']->total ?? 0 }}</h3>
                <span class="text-muted small">Total Histórico</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center border-info border-opacity-25">
                <i class="fa-solid fa-inbox fa-2x text-info mb-3"></i>
                <h3 class="mb-0 fw-bold text-info">{{ $data['repairs']->count_pending ?? 0 }}</h3>
                <span class="text-info small">Nuevos (Pendientes)</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center border-warning border-opacity-25">
                <i class="fa-solid fa-magnifying-glass fa-2x text-warning mb-3"></i>
                <h3 class="mb-0 fw-bold text-warning">{{ $data['repairs']->count_diagnosing ?? 0 }}</h3>
                <span class="text-warning small">En Diagnóstico</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center border-primary border-opacity-25">
                <i class="fa-solid fa-screwdriver-wrench fa-2x text-primary mb-3"></i>
                <h3 class="mb-0 fw-bold text-primary">{{ $data['repairs']->count_repairing ?? 0 }}</h3>
                <span class="text-primary small">En Reparación</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center border-success border-opacity-25">
                <i class="fa-solid fa-circle-check fa-2x text-success mb-3"></i>
                <h3 class="mb-0 fw-bold text-success">{{ ($data['repairs']->ready_count ?? 0) + ($data['repairs']->delivered ?? 0) }}</h3>
                <span class="text-success small">Exitosos</span>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card-glass h-100 p-4 text-center border-danger border-opacity-25">
                <i class="fa-solid fa-triangle-exclamation fa-2x text-danger mb-3"></i>
                <h3 class="mb-0 fw-bold text-danger">{{ $data['repairs']->warranties ?? 0 }}</h3>
                <span class="text-danger small">Garantías (RMA)</span>
            </div>
        </div>
    </div>

    @if(!$data['isTechnician'])
    <!-- FINANZAS Y CORTE DE CAJA -->
    <h5 class="mb-3 text-theme border-bottom border-theme pb-2"><i class="fa-solid fa-sack-dollar me-2"></i> Finanzas y Corte de Caja Diario</h5>
    
    <!-- Corte de Caja del Dia -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card-glass h-100 p-4 text-center border-success border-opacity-25">
                <i class="fa-solid fa-cash-register fa-2x text-success mb-3"></i>
                <h3 class="mb-0 fw-bold text-success">${{ number_format($data['finances']['total_day'] ?? 0, 2) }}</h3>
                <span class="text-success small">Ingresos Totales (Hoy)</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-glass h-100 p-4 text-center border-warning border-opacity-25">
                <i class="fa-solid fa-coins fa-2x text-warning mb-3"></i>
                <h4 class="mb-0 fw-bold text-warning">${{ number_format($data['finances']['cash'] ?? 0, 2) }}</h4>
                <span class="text-warning small">Efectivo</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-glass h-100 p-4 text-center border-info border-opacity-25">
                <i class="fa-regular fa-credit-card fa-2x text-info mb-3"></i>
                <h4 class="mb-0 fw-bold text-info">${{ number_format($data['finances']['card'] ?? 0, 2) }}</h4>
                <span class="text-info small">Tarjeta</span>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card-glass h-100 p-4 text-center border-primary border-opacity-25">
                <i class="fa-solid fa-building-columns fa-2x text-primary mb-3"></i>
                <h4 class="mb-0 fw-bold text-primary">${{ number_format($data['finances']['transfer'] ?? 0, 2) }}</h4>
                <span class="text-primary small">Transferencia / Zelle</span>
            </div>
        </div>
    </div>

    <!-- Cotizaciones Históricas -->
    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card-glass h-100 p-4 text-center bg-success-subtle bg-opacity-10 border border-success">
                <h5 class="text-success mb-2">Ingresos Estimados (Cotizaciones Aprobadas Históricamente)</h5>
                <h2 class="mb-0 fw-bold text-success">${{ number_format($data['quotes']->approved_amount ?? 0, 2) }}</h2>
                <span class="text-muted small">Basado en {{ $data['quotes']->total_approved ?? 0 }} cotizaciones aprobadas.</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass h-100 p-4 text-center">
                <h5 class="text-warning mb-2">Cotizaciones Pendientes</h5>
                <h2 class="mb-0 fw-bold text-theme">{{ $data['quotes']->pending ?? 0 }}</h2>
                <span class="text-muted small">Esperando firma del cliente.</span>
            </div>
        </div>
    </div>

    <!-- INVENTARIO -->
    <h5 class="mb-3 text-theme border-bottom border-theme pb-2"><i class="fa-solid fa-boxes-stacked me-2"></i> Inventario & E-commerce</h5>
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card-glass h-100 p-4 d-flex align-items-center box-shadow gap-3">
                <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                    <i class="fa-solid fa-box text-primary fa-xl"></i>
                </div>
                <div>
                    <h4 class="mb-0 fw-bold">{{ $data['inventory'] ? ($data['inventory']->unique_items ?? 0) : 0 }}</h4>
                    <span class="text-muted small">Items Únicos Registrados</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass h-100 p-4 d-flex align-items-center box-shadow gap-3">
                <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                    <i class="fa-solid fa-vault text-success fa-xl"></i>
                </div>
                <div>
                    <h4 class="mb-0 fw-bold text-success">${{ number_format($data['inventory'] ? ($data['inventory']->total_valorization ?? 0) : 0, 2) }}</h4>
                    <span class="text-muted small">Valor del Inventario Físico (Stock x Precio)</span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-glass h-100 p-4 d-flex align-items-center box-shadow gap-3">
                <div class="bg-info bg-opacity-10 p-3 rounded-circle">
                    <i class="fa-solid fa-shop text-info fa-xl"></i>
                </div>
                <div>
                    <h4 class="mb-0 fw-bold text-info">{{ $data['ecommerce'] ?? 0 }}</h4>
                    <span class="text-muted small">Productos Públicos Online</span>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
