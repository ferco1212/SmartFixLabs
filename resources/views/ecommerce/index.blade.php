@extends('layouts.app')

@section('title', 'Catalogo online')

@push('styles')
<style>
    .online-shell .online-list-wrap { display: none; }
    .online-shell .online-grid-wrap { display: block; }
    .online-shell.view-list .online-list-wrap { display: block; }
    .online-shell.view-list .online-grid-wrap { display: none; }
    .online-shell.view-grid-3 .online-list-wrap,
    .online-shell.view-grid-4 .online-list-wrap,
    .online-shell.view-grid-5 .online-list-wrap { display: none; }
    .online-shell.view-grid-3 .online-grid-wrap,
    .online-shell.view-grid-4 .online-grid-wrap,
    .online-shell.view-grid-5 .online-grid-wrap { display: block; }

    .online-grid {
        display: grid;
        gap: 1rem;
    }

    .online-shell.view-grid-3 .online-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .online-shell.view-grid-4 .online-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .online-shell.view-grid-5 .online-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }

    .view-mode-toolbar .btn.active {
        background: rgba(59, 130, 246, 0.25);
        border-color: rgba(59, 130, 246, 0.7);
        color: #fff;
    }

    @media (max-width: 1199.98px) {
        .online-shell.view-grid-5 .online-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    @media (max-width: 991.98px) {
        .online-shell.view-grid-3 .online-grid,
        .online-shell.view-grid-4 .online-grid,
        .online-shell.view-grid-5 .online-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 575.98px) {
        .online-shell.view-grid-3 .online-grid,
        .online-shell.view-grid-4 .online-grid,
        .online-shell.view-grid-5 .online-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1">Catalogo Online</h2>
            <p class="text-muted mb-0">Gestiona accesorios y productos para venta publica.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group view-mode-toolbar" role="group" data-view-scope="ecommerce" aria-label="Modo de vista catalogo">
                <button type="button" class="btn btn-outline-light btn-sm view-mode-btn" data-mode="list" title="Lista">
                    <i class="fa-solid fa-table-list"></i>
                </button>
                <button type="button" class="btn btn-outline-light btn-sm view-mode-btn" data-mode="grid-3" title="Cuadros 3">
                    3
                </button>
                <button type="button" class="btn btn-outline-light btn-sm view-mode-btn" data-mode="grid-4" title="Cuadros 4">
                    4
                </button>
                <button type="button" class="btn btn-outline-light btn-sm view-mode-btn" data-mode="grid-5" title="Cuadros 5">
                    5
                </button>
            </div>
            <button class="btn btn-primary-glow" data-bs-toggle="modal" data-bs-target="#newOnlineProductModal">
                <i class="fa-solid fa-plus me-2"></i> Nuevo Producto Online
            </button>
            <form action="{{ route('ecommerce.sync') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-light">
                    <i class="fa-solid fa-rotate me-2"></i> Importar Accesorios desde Inventario
                </button>
            </form>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newSaleModal">
                <i class="fa-solid fa-cash-register me-2"></i> Nueva Venta
            </button>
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

    <div class="row g-4 mb-5">
        <div class="col-6 col-md-3">
            <div class="card-glass text-center p-3">
                <div class="fs-4 fw-bold">{{ $ordersToday }}</div>
                <div class="text-muted small">Ventas Hoy</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-glass text-center p-3">
                <div class="fs-4 fw-bold text-success">${{ number_format($salesToday, 2) }}</div>
                <div class="text-muted small">Total Hoy</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-glass text-center p-3">
                <div class="fs-4 fw-bold">{{ $products->count() }}</div>
                <div class="text-muted small">Productos Online</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-glass text-center p-3">
                <div class="fs-4 fw-bold text-info">{{ $products->where('is_published', true)->count() }}</div>
                <div class="text-muted small">Publicados</div>
            </div>
        </div>
    </div>

    <h5 class="mb-4">Catalogo Publicable</h5>

    <div id="ecommerceViewRoot" class="online-shell view-grid-4">
        <div class="online-list-wrap card-glass">
            <div class="table-responsive">
                <table class="table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Producto</th>
                            <th>Categoria</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $product)
                            <tr>
                                <td>
                                    @if($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded" style="width:48px;height:48px;object-fit:cover;" loading="lazy" decoding="async">
                                    @else
                                        <span class="text-muted small">Sin foto</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold">{{ $product->name }}</div>
                                    <div class="text-muted small">{{ $product->sku ?: 'Sin SKU' }}</div>
                                    @if($product->inventoryItem)
                                        <div class="text-muted small">Inventario: {{ $product->inventoryItem->name }}</div>
                                    @endif
                                </td>
                                <td>{{ $product->category }}</td>
                                <td>${{ number_format((float) $product->price, 2) }}</td>
                                <td>{{ $product->stock }}</td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <span class="badge {{ $product->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                            {{ $product->is_active ? 'Activo' : 'Inactivo' }}
                                        </span>
                                        <span class="badge {{ $product->is_published ? 'bg-info-subtle text-info' : 'bg-dark border border-secondary text-muted' }}">
                                            {{ $product->is_published ? 'Publicado' : 'No publicado' }}
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editOnlineModal_{{ $product->id }}">
                                            Editar
                                        </button>
                                        <button class="btn btn-sm btn-primary-glow add-to-cart-btn"
                                            data-product-id="{{ $product->id }}"
                                            data-name="{{ $product->name }}"
                                            data-price="{{ $product->price }}"
                                            {{ (!$product->is_active || !$product->is_published || $product->stock <= 0) ? 'disabled' : '' }}>
                                            {{ (!$product->is_active || !$product->is_published) ? 'No disponible para venta' : ($product->stock <= 0 ? 'Sin stock' : 'Agregar a venta') }}
                                        </button>
                                        <form action="{{ route('ecommerce.destroy', $product) }}" method="POST" onsubmit="return confirm('Eliminar producto online?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger w-100">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay productos en catalogo online.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="online-grid-wrap">
            <div class="online-grid">
                @forelse($products as $product)
                    <div class="card-glass h-100 p-3 d-flex flex-column">
                        <div class="mb-3">
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="rounded w-100" style="height:140px;object-fit:cover;" loading="lazy" decoding="async">
                            @else
                                <div class="rounded d-flex align-items-center justify-content-center border border-theme text-muted" style="height:140px;">
                                    Sin imagen
                                </div>
                            @endif
                        </div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="fw-bold mb-0">{{ $product->name }}</h6>
                            <span class="badge bg-primary-subtle text-primary">${{ number_format((float) $product->price, 2) }}</span>
                        </div>
                        <p class="text-muted small mb-1">{{ $product->category }}@if($product->sku) - SKU: {{ $product->sku }}@endif</p>
                        <p class="small mb-2">Stock Online: <strong>{{ $product->stock }}</strong></p>
                        @if($product->inventoryItem)
                            <p class="small text-muted mb-3">Ligado a inventario: {{ $product->inventoryItem->name }}</p>
                        @endif
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge {{ $product->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $product->is_active ? 'Activo' : 'Inactivo' }}
                            </span>
                            <span class="badge {{ $product->is_published ? 'bg-info-subtle text-info' : 'bg-dark border border-secondary text-muted' }}">
                                {{ $product->is_published ? 'Publicado' : 'No publicado' }}
                            </span>
                        </div>
                        <div class="mt-auto d-grid gap-2">
                            <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editOnlineModal_{{ $product->id }}">
                                Editar
                            </button>
                            <button class="btn btn-sm btn-primary-glow add-to-cart-btn"
                                data-product-id="{{ $product->id }}"
                                data-name="{{ $product->name }}"
                                data-price="{{ $product->price }}"
                                {{ (!$product->is_active || !$product->is_published || $product->stock <= 0) ? 'disabled' : '' }}>
                                {{ (!$product->is_active || !$product->is_published) ? 'No disponible para venta' : ($product->stock <= 0 ? 'Sin stock' : 'Agregar a venta') }}
                            </button>
                            <form action="{{ route('ecommerce.destroy', $product) }}" method="POST" onsubmit="return confirm('Eliminar producto online?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Eliminar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="card-glass p-4 text-center text-muted">
                        No hay productos en catalogo online.
                    </div>
                @endforelse
            </div>
        </div>

    </div>
</div>

@foreach($products as $product)
    <div class="modal fade" id="editOnlineModal_{{ $product->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal rounded-4">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Editar Producto Online
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('ecommerce.update', $product) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label text-muted small">Nombre</label>
                                <input type="text" name="name" class="form-control form-control-theme" value="{{ $product->name }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">SKU</label>
                                <input type="text" name="sku" class="form-control form-control-theme" value="{{ $product->sku }}" placeholder="SKU opcional">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">Categoria</label>
                                <input type="text" name="category" class="form-control form-control-theme" value="{{ $product->category }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted small">Stock</label>
                                <input type="number" name="stock" class="form-control form-control-theme" value="{{ $product->stock }}" min="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted small">Precio</label>
                                <input type="number" name="price" class="form-control form-control-theme" value="{{ $product->price }}" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small">Vincular a Inventario</label>
                                <select name="inventory_item_id" class="form-select form-control-theme">
                                    <option value="">Sin vincular</option>
                                    @foreach($inventoryItems as $inventoryItem)
                                        <option value="{{ $inventoryItem->id }}" {{ (int) $product->inventory_item_id === (int) $inventoryItem->id ? 'selected' : '' }}>
                                            {{ $inventoryItem->name }} (Stock: {{ $inventoryItem->stock }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label text-muted small">Descripcion corta</label>
                                <input type="text" name="short_description" class="form-control form-control-theme" value="{{ $product->short_description }}" placeholder="Descripcion corta">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label text-muted small">Imagen (opcional)</label>
                                <input type="file" name="image" class="form-control form-control-theme" accept="image/*">
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $product->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label text-muted-theme">Producto activo</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_published" value="1" {{ $product->is_published ? 'checked' : '' }}>
                                    <label class="form-check-label text-muted-theme">Producto publicado</label>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer px-0 pb-0 mt-3">
                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary-glow px-4">Guardar cambios</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endforeach

<div class="modal fade" id="newOnlineProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-store me-2 text-primary"></i>Nuevo Producto Online</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('ecommerce.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Nombre</label>
                            <input type="text" name="name" class="form-control form-control-theme" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">SKU</label>
                            <input type="text" name="sku" class="form-control form-control-theme" placeholder="Opcional">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">Categoria</label>
                            <input type="text" name="category" class="form-control form-control-theme" placeholder="Accesorios" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label text-muted small">Stock</label>
                            <input type="number" name="stock" class="form-control form-control-theme" min="0" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-muted small">Precio</label>
                            <input type="number" name="price" class="form-control form-control-theme" step="0.01" min="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Vincular a Inventario (opcional)</label>
                            <select name="inventory_item_id" class="form-select form-control-theme">
                                <option value="">Sin vincular</option>
                                @foreach($inventoryItems as $inventoryItem)
                                    <option value="{{ $inventoryItem->id }}">
                                        {{ $inventoryItem->name }} (Stock: {{ $inventoryItem->stock }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Descripcion corta</label>
                        <input type="text" name="short_description" class="form-control form-control-theme" maxlength="500" placeholder="Resumen para el catalogo">
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Imagen (opcional)</label>
                        <input type="file" name="image" class="form-control form-control-theme" accept="image/*">
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" checked>
                                <label class="form-check-label text-muted-theme" for="is_active">Producto activo</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" checked>
                                <label class="form-check-label text-muted-theme" for="is_published">Publicar en tienda online</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer px-0 pb-0 mt-3">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-glow px-4">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="newSaleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="fa-solid fa-cash-register me-2 text-primary"></i>Venta de Catalogo Online
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="checkoutForm" action="{{ route('ecommerce.checkout') }}" method="POST">
                    @csrf
                    <div id="cart-hidden-inputs"></div>

                    <div class="mb-3">
                        <h6 class="text-muted mb-2 text-uppercase small fw-bold">Resumen de Venta</h6>
                        <div id="cart-items-container" class="d-flex flex-column gap-2"></div>
                        <div class="text-center text-muted py-3" id="empty-cart-msg">El carrito esta vacio</div>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total</span>
                        <span class="fw-bold" id="cart-total">$0.00</span>
                    </div>

                    <div class="d-grid">
                        <button class="btn btn-success" id="checkout-btn" disabled>
                            <i class="fa-solid fa-check me-2"></i> Cobrar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@vite(['resources/js/ecommerce-index.js'])
@endpush
