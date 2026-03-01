@extends('layouts.app')

@section('title', 'Cotizador')

@section('content')
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Cotizador Rapido</h2>
            <p class="text-muted mb-0">Genera presupuestos reales para clientes.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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

    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="card-glass h-100">
                <h5 class="mb-4">Nueva Cotizacion</h5>

                <form id="quoteForm" action="{{ route('quotes.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label text-muted small">Cliente / Empresa</label>
                        <input type="text" name="customer_name" class="form-control form-control-theme" placeholder="Nombre del cliente" value="{{ old('customer_name') }}" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Dispositivo</label>
                            <input type="text" name="device" class="form-control form-control-theme" placeholder="Ej: iPhone 12" value="{{ old('device') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Falla reportada</label>
                            <input type="text" name="fault_description" class="form-control form-control-theme" placeholder="Ej: Pantalla rota" value="{{ old('fault_description') }}">
                        </div>
                    </div>

                    <hr class="border-theme my-4">

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label text-muted small mb-0">Servicios / Repuestos</label>
                            <button type="button" class="btn btn-sm btn-outline-light" id="addItemBtn">
                                <i class="fa-solid fa-plus"></i> Agregar item
                            </button>
                        </div>

                        <div id="quoteItemsContainer" class="d-flex flex-column gap-2">
                            <div class="d-flex gap-2 quote-item-row position-relative">
                                <div class="w-50 position-relative">
                                    <input type="text" name="items[0][description]" class="form-control form-control-theme item-desc" placeholder="Descripcion" required autocomplete="off">
                                </div>
                                <input type="number" name="items[0][qty]" class="form-control form-control-theme w-25 item-qty" placeholder="Cant." min="1" value="1">
                                <input type="number" name="items[0][price]" class="form-control form-control-theme w-25 item-price" placeholder="Precio" step="0.01" min="0" required>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 p-3 rounded bg-card-theme border border-theme">
                        <span class="fs-6 fw-bold">Total Estimado:</span>
                        <span class="fs-4 fw-bold text-accent" id="quoteTotal">$0.00</span>
                    </div>

                    <div class="d-flex justify-content-end gap-3 mt-4">
                        <button type="submit" name="action" value="draft" class="btn btn-outline-light">Guardar Borrador</button>
                        <button type="submit" name="action" value="pending" class="btn btn-primary-glow px-4">Enviar Cotizacion</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="card-glass h-100">
                <h5 class="mb-3">Historial Reciente</h5>

                @if($quotes->isEmpty())
                    <div class="text-muted small">No hay cotizaciones registradas.</div>
                @else
                    <ul class="list-group list-group-flush bg-transparent">
                        @foreach($quotes as $quote)
                            <li class="list-group-item bg-transparent text-theme border-theme px-0 py-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="fw-bold">{{ $quote->customer_name }}</div>
                                        <small class="text-muted">{{ $quote->quote_number }} - {{ $quote->created_at->diffForHumans() }}</small>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold">${{ number_format($quote->total_amount, 2) }}</div>
                                        @php
                                            $badgeClass = match($quote->status) {
                                                'approved' => 'bg-success-subtle text-success',
                                                'rejected' => 'bg-danger-subtle text-danger',
                                                'pending' => 'bg-warning-subtle text-warning',
                                                default => 'bg-secondary-subtle text-secondary'
                                            };
                                        @endphp
                                        <span class="badge {{ $badgeClass }}">{{ strtoupper($quote->status) }}</span>
                                    </div>
                                </div>

                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="{{ route('quotes.pdf', $quote) }}" target="_blank" class="btn btn-sm btn-outline-light">
                                        <i class="fa-solid fa-file-pdf me-1"></i> PDF
                                    </a>

                                    @if($quote->status !== 'approved')
                                        <form action="{{ route('quotes.status', $quote) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="approved">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Aprobar</button>
                                        </form>
                                    @endif

                                    @if($quote->status !== 'rejected')
                                        <form action="{{ route('quotes.status', $quote) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Rechazar</button>
                                        </form>
                                    @endif

                                    <form action="{{ route('quotes.destroy', $quote) }}" method="POST" onsubmit="return confirm('Eliminar cotizacion?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<style>
    .autocomplete-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 1000;
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 0.5rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        display: none;
        max-height: 200px;
        overflow-y: auto;
    }
    .autocomplete-item {
        padding: 0.5rem 1rem;
        cursor: pointer;
        color: var(--text-main);
        transition: background-color 0.2s;
        border-bottom: 1px solid var(--border-color);
    }
    .autocomplete-item:last-child {
        border-bottom: none;
    }
    .autocomplete-item:hover {
        background-color: rgba(37, 99, 234, 0.15);
    }
    .autocomplete-item strong {
        color: #fff;
    }
    .autocomplete-item .stock-info {
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 4px;
    }
    .stock-ok { background: rgba(16, 185, 129, 0.2); color: #10b981; }
    .stock-low { background: rgba(245, 158, 11, 0.2); color: #f59e0b; }
    .stock-out { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
    .autocomplete-item small {
        display: block;
        opacity: 0.7;
    }
</style>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const itemsContainer = document.getElementById('quoteItemsContainer');
        const addItemBtn = document.getElementById('addItemBtn');
        const quoteForm = document.getElementById('quoteForm');
        const quoteTotal = document.getElementById('quoteTotal');

        let itemIndex = 1;

        const reindexRows = () => {
            const rows = itemsContainer.querySelectorAll('.quote-item-row');
            rows.forEach((row, index) => {
                row.querySelectorAll('input').forEach((input) => {
                    const field = input.dataset.field;
                    input.name = `items[${index}][${field}]`;
                });
            });
        };

        const calculateTotal = () => {
            let total = 0;
            const rows = itemsContainer.querySelectorAll('.quote-item-row');

            rows.forEach((row) => {
                const qtyInput = row.querySelector('.item-qty');
                const priceInput = row.querySelector('.item-price');
                const qty = Number(qtyInput?.value || 0);
                const price = Number(priceInput?.value || 0);
                total += (qty > 0 ? qty : 0) * (price > 0 ? price : 0);
            });

            quoteTotal.textContent = `$${total.toFixed(2)}`;
        };

        addItemBtn.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'd-flex gap-2 quote-item-row position-relative';
            row.innerHTML = `
                <div class="w-50 position-relative">
                    <input type="text" data-field="description" class="form-control form-control-theme item-desc" placeholder="Descripcion" required autocomplete="off">
                </div>
                <input type="number" data-field="qty" class="form-control form-control-theme w-25 item-qty" placeholder="Cant." min="1" value="1">
                <input type="number" data-field="price" class="form-control form-control-theme w-25 item-price" placeholder="Precio" step="0.01" min="0" required>
                <button type="button" class="btn btn-outline-danger btn-sm remove-item">x</button>
            `;
            itemsContainer.appendChild(row);
            itemIndex += 1;
            reindexRows();
            calculateTotal();
        });

        itemsContainer.addEventListener('click', (event) => {
            const button = event.target.closest('.remove-item');
            if (!button) return;

            const rows = itemsContainer.querySelectorAll('.quote-item-row');
            if (rows.length <= 1) return;

            button.closest('.quote-item-row').remove();
            reindexRows();
            calculateTotal();
        });

        quoteForm.addEventListener('input', (event) => {
            if (event.target.classList.contains('item-qty') || event.target.classList.contains('item-price')) {
                calculateTotal();
            }
        });

        // Autocomplete Logic
        let searchTimeout;
        itemsContainer.addEventListener('input', (event) => {
            if (event.target.classList.contains('item-desc')) {
                const input = event.target;
                const query = input.value.trim();
                const wrapper = input.closest('.position-relative');
                
                // Clear existing dropdown
                let existingDropdown = wrapper.querySelector('.autocomplete-dropdown');
                if (existingDropdown) existingDropdown.remove();

                if (query.length < 2) return;

                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    fetch(`{{ route('api.inventory.search') }}?q=${encodeURIComponent(query)}`)
                        .then(res => res.json())
                        .then(data => {
                            if (data.length === 0) return;

                            const dropdown = document.createElement('div');
                            dropdown.className = 'autocomplete-dropdown';
                            dropdown.style.display = 'block';

                            data.forEach(item => {
                                const div = document.createElement('div');
                                div.className = 'autocomplete-item';
                                    const stockClass = item.stock <= 0 ? 'stock-out' : (item.stock < 5 ? 'stock-low' : 'stock-ok');
                                    const stockLabel = item.stock <= 0 ? 'Agotado' : `Stock: ${item.stock}`;

                                    div.innerHTML = `
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <strong>${item.name}</strong>
                                            <span class="text-accent fw-bold">$${parseFloat(item.price).toFixed(2)}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">${item.category || 'Sin categoria'} | ${item.sku || 'Sin SKU'}</small>
                                            <span class="stock-info ${stockClass}">${stockLabel}</span>
                                        </div>
                                    `;
                                
                                    div.addEventListener('click', () => {
                                        input.value = item.name;
                                        const row = input.closest('.quote-item-row');
                                        const priceInput = row.querySelector('.item-price');
                                        if (priceInput) {
                                            priceInput.value = parseFloat(item.price).toFixed(2);
                                            calculateTotal();
                                            
                                            // Focus and select price so user can "subir el precio"
                                            setTimeout(() => {
                                                priceInput.focus();
                                                priceInput.select();
                                            }, 50);
                                        }
                                        dropdown.remove();
                                    });
                                dropdown.appendChild(div);
                            });

                            wrapper.appendChild(dropdown);
                        });
                }, 300); // 300ms debounce
            }
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.position-relative')) {
                document.querySelectorAll('.autocomplete-dropdown').forEach(el => el.remove());
            }
        });

        const firstRow = itemsContainer.querySelector('.quote-item-row');
        if (firstRow) {
            const desc = firstRow.querySelector('input[placeholder="Descripcion"]');
            const qty = firstRow.querySelector('.item-qty');
            const price = firstRow.querySelector('.item-price');
            if (desc) { desc.dataset.field = 'description'; }
            if (qty) { qty.dataset.field = 'qty'; }
            if (price) { price.dataset.field = 'price'; }
            reindexRows();
        }

        calculateTotal();
    });
</script>
@endpush
