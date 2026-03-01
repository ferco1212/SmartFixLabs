@extends('layouts.app')

@section('title', 'Inventario')

@push('styles')
<style>
    .inventory-shell .inventory-list-wrap { display: block; }
    .inventory-shell .inventory-grid-wrap { display: none; }
    .inventory-shell.view-list .inventory-list-wrap { display: block; }
    .inventory-shell.view-list .inventory-grid-wrap { display: none; }
    .inventory-shell.view-grid-3 .inventory-list-wrap,
    .inventory-shell.view-grid-4 .inventory-list-wrap,
    .inventory-shell.view-grid-5 .inventory-list-wrap { display: none; }
    .inventory-shell.view-grid-3 .inventory-grid-wrap,
    .inventory-shell.view-grid-4 .inventory-grid-wrap,
    .inventory-shell.view-grid-5 .inventory-grid-wrap { display: block; }

    .inventory-grid {
        display: grid;
        gap: 1rem;
    }

    .inventory-shell.view-grid-3 .inventory-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .inventory-shell.view-grid-4 .inventory-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .inventory-shell.view-grid-5 .inventory-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }

    .view-mode-toolbar .btn.active {
        background: rgba(59, 130, 246, 0.25);
        border-color: rgba(59, 130, 246, 0.7);
        color: #fff;
    }

    @media (max-width: 1199.98px) {
        .inventory-shell.view-grid-5 .inventory-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }

    @media (max-width: 991.98px) {
        .inventory-shell.view-grid-3 .inventory-grid,
        .inventory-shell.view-grid-4 .inventory-grid,
        .inventory-shell.view-grid-5 .inventory-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }

    @media (max-width: 575.98px) {
        .inventory-shell.view-grid-3 .inventory-grid,
        .inventory-shell.view-grid-4 .inventory-grid,
        .inventory-shell.view-grid-5 .inventory-grid { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h2 class="mb-1">Inventario de Repuestos</h2>
            <p class="text-muted mb-0">Control real de stock y existencias.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group view-mode-toolbar" role="group" data-view-scope="inventory" aria-label="Modo de vista inventario">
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
            <a href="{{ route('inventory.export') }}" class="btn btn-outline-light">
                <i class="fa-solid fa-file-export me-2"></i> Exportar CSV
            </a>
            <button class="btn btn-primary-glow" data-bs-toggle="modal" data-bs-target="#newProductModal">
                <i class="fa-solid fa-plus me-2"></i> Nuevo Articulo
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

    <div id="inventoryViewRoot" class="inventory-shell view-list">
        <div class="card-glass inventory-list-wrap">
            <div class="table-responsive">
                <table class="table-custom align-middle">
                    <thead>
                        <tr>
                            <th>Imagen</th>
                            <th>Item</th>
                            <th>SKU</th>
                            <th>Categoria</th>
                            <th>Stock</th>
                            <th>Precio</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $item)
                            <tr>
                                <td>
                                    @if($item->image_url)
                                        <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="rounded" style="width:48px;height:48px;object-fit:cover;">
                                    @else
                                        <span class="text-muted small">Sin foto</span>
                                    @endif
                                </td>
                                <td class="fw-bold">{{ $item->name }}</td>
                                <td class="text-muted">{{ $item->sku }}</td>
                                <td>{{ $item->category }}</td>
                                <td class="fw-bold {{ $item->stock === 0 ? 'text-danger' : ($item->stock < 5 ? 'text-warning' : '') }}">{{ $item->stock }} u.</td>
                                <td>${{ number_format($item->price, 2) }}</td>
                                <td>
                                    @if(!$item->is_active)
                                        <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
                                    @elseif($item->stock === 0)
                                        <span class="badge bg-danger-subtle text-danger">Agotado</span>
                                    @elseif($item->stock < 5)
                                        <span class="badge bg-warning-subtle text-warning">Bajo Stock</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Disponible</span>
                                    @endif
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editInventoryModal_{{ $item->id }}">
                                        Editar
                                    </button>
                                    <form action="{{ route('inventory.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Eliminar item de inventario?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No hay items de inventario registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="inventory-grid-wrap">
            <div class="inventory-grid">
                @forelse($items as $item)
                    <div class="card-glass p-3 h-100 d-flex flex-column">
                        <div class="mb-3">
                            @if($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" class="rounded w-100" style="height:140px;object-fit:cover;">
                            @else
                                <div class="rounded d-flex align-items-center justify-content-center border border-theme text-muted" style="height:140px;">
                                    Sin imagen
                                </div>
                            @endif
                        </div>

                        <h6 class="fw-bold mb-1">{{ $item->name }}</h6>
                        <p class="text-muted small mb-1">SKU: {{ $item->sku }}</p>
                        <p class="text-muted small mb-2">{{ $item->category }}</p>
                        <p class="mb-2">Stock: <strong class="{{ $item->stock === 0 ? 'text-danger' : ($item->stock < 5 ? 'text-warning' : '') }}">{{ $item->stock }}</strong></p>
                        <p class="fw-bold mb-3">${{ number_format($item->price, 2) }}</p>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            @if(!$item->is_active)
                                <span class="badge bg-secondary-subtle text-secondary">Inactivo</span>
                            @elseif($item->stock === 0)
                                <span class="badge bg-danger-subtle text-danger">Agotado</span>
                            @elseif($item->stock < 5)
                                <span class="badge bg-warning-subtle text-warning">Bajo Stock</span>
                            @else
                                <span class="badge bg-success-subtle text-success">Disponible</span>
                            @endif
                        </div>

                        <div class="mt-auto d-grid gap-2">
                            <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#editInventoryModal_{{ $item->id }}">
                                Editar
                            </button>
                            <form action="{{ route('inventory.destroy', $item) }}" method="POST" onsubmit="return confirm('Eliminar item de inventario?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100">Eliminar</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="card-glass p-4 text-center text-muted">
                        No hay items de inventario registrados.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

@foreach($items as $item)
    <div class="modal fade" id="editInventoryModal_{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content glass-modal rounded-4">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Editar Item
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form action="{{ route('inventory.update', $item) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label text-muted small">Nombre</label>
                                <input type="text" name="name" class="form-control form-control-theme" value="{{ $item->name }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">SKU</label>
                                <input type="text" name="sku" class="form-control form-control-theme" value="{{ $item->sku }}" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label text-muted small">Categoria</label>
                                <input type="text" name="category" class="form-control form-control-theme" value="{{ $item->category }}" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted small">Stock</label>
                                <input type="number" name="stock" class="form-control form-control-theme" value="{{ $item->stock }}" min="0" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted small">Precio</label>
                                <input type="number" name="price" class="form-control form-control-theme" value="{{ $item->price }}" step="0.01" min="0" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted small">Imagen (opcional)</label>
                                <input type="file" name="image" class="form-control form-control-theme" accept="image/*">
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $item->is_active ? 'checked' : '' }}>
                                    <label class="form-check-label text-muted-theme">Item activo</label>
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

<div class="modal fade" id="newProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-box-open me-2 text-primary"></i>Nuevo Item</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('inventory.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3 mb-3">
                        <div class="col-8">
                            <label class="form-label text-muted small">Nombre del Producto</label>
                            <input type="text" name="name" class="form-control form-control-theme" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label text-muted small">SKU</label>
                            <input type="text" name="sku" class="form-control form-control-theme" placeholder="Auto si vacio">
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label text-muted small">Categoria</label>
                            <input type="text" name="category" class="form-control form-control-theme" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small">Precio</label>
                            <input type="number" name="price" class="form-control form-control-theme" step="0.01" min="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Stock Inicial</label>
                        <input type="number" name="stock" class="form-control form-control-theme" min="0" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Imagen (opcional)</label>
                        <input type="file" name="image" class="form-control form-control-theme" accept="image/*">
                    </div>
                    <div class="modal-footer px-0 pb-0">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary-glow px-4">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const root = document.getElementById('inventoryViewRoot');
        if (!root) {
            return;
        }

        const storageKey = 'smartfix.inventory.view.mode';
        const validModes = ['list', 'grid-3', 'grid-4', 'grid-5'];
        const buttons = Array.from(document.querySelectorAll('[data-view-scope="inventory"] .view-mode-btn'));

        const applyMode = (mode) => {
            root.classList.remove('view-list', 'view-grid-3', 'view-grid-4', 'view-grid-5');
            root.classList.add(mode === 'list' ? 'view-list' : `view-${mode}`);

            buttons.forEach((btn) => {
                btn.classList.toggle('active', btn.dataset.mode === mode);
            });
        };

        const savedMode = localStorage.getItem(storageKey);
        const initialMode = validModes.includes(savedMode) ? savedMode : 'list';
        applyMode(initialMode);

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.dataset.mode;
                if (!validModes.includes(mode)) {
                    return;
                }

                applyMode(mode);
                localStorage.setItem(storageKey, mode);
            });
        });
    });
</script>
@endpush
