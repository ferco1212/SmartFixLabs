@extends('layouts.app')

@section('title', 'SaaS Global Analytics')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">
                Raw Data SaaS <span class="badge bg-warning-subtle text-warning fs-6">SuperAdmin Scope</span>
            </h2>
            <p class="text-muted mb-0">Estadisticas globales de la plataforma SmartFixLabs aludiendo a todos los clientes.</p>
        </div>
        <div>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="fa-solid fa-arrow-left me-2"></i> Volver a mi tienda
            </a>
        </div>
    </div>

    <div class="alert alert-warning border-warning bg-warning bg-opacity-10 d-flex align-items-center mb-4">
        <i class="fa-solid fa-triangle-exclamation fa-2x me-3"></i>
        <div>
            <strong>Privacidad de Datos Crudos activada.</strong> Estas metricas omiten el aislamiento multi-tenant y cuentan las sumas y flujos de trabajo de TODOS los talleres afiliados mediante licencias. Uso exclusivo de metrica para proyeccion corporativa SaaS.
        </div>
    </div>

    <div class="row g-4">
        <!-- Usuarios -->
        <h5 class="mb-2 text-theme border-bottom border-theme pb-2 mt-5">Adopción y Usuarios</h5>
        <div class="col-md-3">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                <div class="d-flex justify-content-between">
                    <h1 class="display-4 fw-bold mb-0 text-info">{{ $stats['total_tenants'] }}</h1>
                    <i class="fa-solid fa-buildings text-secondary fa-3x opacity-50"></i>
                </div>
                <h5 class="mt-3">Talleres (Tenants)</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                <div class="d-flex justify-content-between">
                    <h1 class="display-4 fw-bold mb-0">{{ $stats['total_users'] }}</h1>
                    <i class="fa-solid fa-users text-secondary fa-3x opacity-50"></i>
                </div>
                <h5 class="mt-3">Total Cuentas Creadas</h5>
            </div>
        </div>
        
        <!-- Volúmenes -->
        <h5 class="mb-2 text-theme border-bottom border-theme pb-2 mt-5">Operatividad Cruda</h5>
        <div class="col-md-3">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                 <div class="d-flex justify-content-between">
                    <h1 class="display-4 fw-bold mb-0 text-primary">{{ $stats['total_tickets_created'] }}</h1>
                    <i class="fa-solid fa-ticket text-secondary fa-3x opacity-50"></i>
                </div>
                <h5 class="mt-3">Tickets Creados Histo.</h5>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                 <div class="d-flex justify-content-between">
                    <h1 class="display-4 fw-bold mb-0 text-danger">{{ $stats['platform_warranties'] }}</h1>
                    <i class="fa-solid fa-triangle-exclamation text-secondary fa-3x opacity-50"></i>
                </div>
                <h5 class="mt-3">Reingresos (Garantías)</h5>
            </div>
        </div>

        <!-- Negocios y Finanzas -->
        <h5 class="mb-2 text-theme border-bottom border-theme pb-2 mt-5">Impacto Económico B2B</h5>
        <div class="col-md-6">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                <h4 class="text-success mb-3">Dinero Cotizado & Aprobado (Plataforma)</h4>
                <div class="d-flex align-items-center">
                    <h1 class="display-3 fw-bold mb-0 text-success me-3">${{ number_format($stats['total_quotes_money'], 2) }}</h1>
                    <span class="badge bg-success">USD o divisa local combinada</span>
                </div>
                <p class="text-secondary mt-2 small">Suma de todas las cotizaciones aprobadas emitidas por todas las tiendas operativas.</p>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card bg-dark text-white h-100 p-4 border border-secondary shadow-lg">
                <h4 class="text-warning mb-3">Escala de Repuestos (Todos los Tenants)</h4>
                <div class="d-flex align-items-center">
                    <h1 class="display-3 fw-bold mb-0 text-warning me-3">{{ $stats['total_inventory_items'] }}</h1>
                    <span class="badge bg-warning text-dark">Líneas de Producto</span>
                </div>
                <p class="text-secondary mt-2 small">Conteo general de piezas, accesorios u otros items resguardados históricamente en los inventarios del sistema.</p>
            </div>
        </div>

    </div>
</div>
@endsection
