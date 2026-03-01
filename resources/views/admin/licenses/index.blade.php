@extends('layouts.app')

@section('title', 'Generador de Licencias')

@section('content')
<div class="container-fluid p-0">
    <div class="mb-4">
        <h2 class="mb-1">Gestión de Licencias</h2>
        <p class="text-muted mb-0">Generar y administrar licencias del sistema.</p>
    </div>

    <div class="row g-4">
        <!-- Generator Form -->
        <div class="col-12 col-xl-4">
            <div class="card-glass h-100">
                <div class="card-header border-0 bg-transparent py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-key me-2 text-primary"></i>Generar Nueva Licencia</h5>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form action="{{ route('admin.licenses.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label text-muted small">Tipo de Licencia</label>
                            <select name="type" id="typeSelect" class="form-select form-select-theme" required>
                                <option value="" selected disabled>Seleccionar tipo...</option>
                                <option value="demo">Demo (Prueba)</option>
                                <option value="solo">Solo (Freelancer)</option>
                                <option value="team_biz">Team Biz (Taller/Equipo)</option>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label text-muted small">Duración</label>
                            <select name="duration_months" class="form-select form-select-theme" required>
                                <option value="" selected disabled>Seleccionar duración...</option>
                                <option value="0.23">7 Días (Demo)</option>
                                <option value="1">1 Mes</option>
                                <option value="3">3 Meses</option>
                                <option value="6">6 Meses</option>
                                <option value="12">1 Año (12 Meses)</option>
                            </select>
                        </div>

                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label text-muted small">Precio ($)</label>
                                <input type="number" step="0.01" name="price" id="priceInput" class="form-control" placeholder="0.00" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label text-muted small">Descuento ($)</label>
                                <input type="number" step="0.01" name="discount" id="discountInput" class="form-control" placeholder="0.00">
                            </div>
                        </div>

                        <div class="mb-4 d-flex justify-content-between align-items-center">
                            <span class="text-muted">Total a Pagar:</span>
                            <span class="fs-4 fw-bold text-primary" id="totalPriceDisplay">$0.00</span>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary-glow">
                                <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Generar Licencia
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- License List -->
        <div class="col-12 col-xl-8">
            <div class="card-glass h-100">
                <div class="card-header border-0 bg-transparent py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Historial de Licencias</h5>
                    <span class="badge bg-primary-subtle text-primary">{{ $licenses->count() }} Total</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="background: transparent;">
                            <thead class="bg-light-subtle">
                                <tr>
                                    <th class="ps-4">Código / Key</th>
                                    <th>Tipo</th>
                                    <th>Duración</th>
                                    <th>Precio Original</th>
                                    <th>Descuento</th>
                                    <th>Total</th>
                                    <th>Estado</th>
                                    <th>Generada</th>
                                    <th>Canjeada / Info</th>
                                    <th>Tiempo Restante</th>
                                    <th class="pe-4 text-end">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($licenses as $license)
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="user-select-all text-primary fw-bold">{{ $license->key }}</code>
                                            <button class="btn btn-sm btn-link p-0 text-muted" onclick="copyToClipboard('{{ $license->key }}')" title="Copiar">
                                                <i class="fa-regular fa-copy"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td>
                                        @if($license->type == 'demo')
                                            <span class="badge bg-secondary-subtle text-secondary">Demo</span>
                                        @elseif($license->type == 'solo')
                                            <span class="badge bg-info-subtle text-info">Solo</span>
                                        @elseif($license->type == 'team_biz')
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Team Biz</span>
                                        @else
                                            <span class="badge bg-light text-dark">{{ $license->type }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $license->duration_days }} Días</td>
                                    <td><span class="text-muted text-decoration-line-through">${{ number_format($license->price, 2) }}</span></td>
                                    <td><span class="text-danger">-${{ number_format($license->discount, 2) }}</span></td>
                                    <td><span class="fw-bold text-success">${{ number_format($license->total_paid, 2) }}</span></td>
                                    <td>
                                        @if($license->status == 'active')
                                            <span class="badge bg-success-subtle text-success">Activa</span>
                                        @elseif($license->status == 'redeemed')
                                            <span class="badge bg-primary-subtle text-primary">En Uso</span>
                                        @elseif($license->status == 'expired')
                                            <span class="badge bg-danger-subtle text-danger">Expirada</span>
                                        @elseif($license->status == 'suspended')
                                            <span class="badge bg-danger text-white">Suspendida</span>
                                        @else
                                            <span class="badge bg-light text-dark">{{ $license->status }}</span>
                                        @endif
                                    </td>
                                    <td class="small text-muted">
                                        {{ $license->created_at->format('d/m/Y') }}
                                    </td>
                                    <td class="small">
                                        @if($license->redeemer)
                                            <div class="fw-bold">{{ $license->redeemer->name }}</div>
                                            <div class="text-muted text-xs">{{ $license->redeemed_at ? \Carbon\Carbon::parse($license->redeemed_at)->format('d/m/Y') : '' }}</div>
                                        @else
                                            <span class="text-muted fst-italic">Sin canjear</span>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($license->redeemer && $license->status != 'expired')
                                            <span class="text-success fw-bold">{{ $license->remaining_time }}</span>
                                            <div class="text-muted text-xs">Expira: {{ optional($license->expires_at)->format('d/m/Y') }}</div>
                                        @elseif($license->status == 'expired')
                                            <span class="text-danger">Vencida</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-end">
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-light text-dark" type="button" data-bs-toggle="dropdown">
                                                <i class="fa-solid fa-ellipsis-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                                                <li>
                                                    <form action="{{ route('admin.licenses.toggle', $license->id) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="dropdown-item">
                                                            @if($license->status == 'suspended')
                                                                <i class="fa-solid fa-play text-success w-20px"></i> Reactivar
                                                            @else
                                                                <i class="fa-solid fa-pause text-warning w-20px"></i> Suspender
                                                            @endif
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <button class="dropdown-item" onclick="openRenewModal({{ $license->id }}, '{{ $license->key }}')">
                                                        <i class="fa-solid fa-clock-rotate-left text-info w-20px"></i> Renovar / Extender
                                                    </button>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="{{ route('admin.licenses.destroy', $license->id) }}" method="POST" onsubmit="return confirm('¿Eliminar esta licencia permanentemente?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="fa-solid fa-trash w-20px"></i> Eliminar
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-ticket fa-2x mb-3 opacity-50"></i>
                                        <p class="mb-0">No se han generado licencias aún.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Renovar/Extender -->
<div class="modal fade" id="renewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Renovar / Extender Licencia</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="renewForm" action="" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <p class="mb-3">Licencia: <strong id="renewLicenseKey" class="text-primary"></strong></p>
                    <div class="mb-3">
                        <label class="form-label text-muted small">Tiempo a añadir (Meses)</label>
                        <select name="months" class="form-select form-select-theme" required>
                            <option value="1">1 Mes</option>
                            <option value="3">3 Meses</option>
                            <option value="6">6 Meses</option>
                            <option value="12">1 Año (12 Meses)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary-glow">Extender Licencia</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(function() {
            // Optional: Show a toast or checkmark
            // alert('Licencia copiada al portapapeles: ' + text); 
        }, function(err) {
            console.error('Async: Could not copy text: ', err);
        });
    }

    function openRenewModal(id, key) {
        const modal = new bootstrap.Modal(document.getElementById('renewModal'));
        document.getElementById('renewLicenseKey').textContent = key;
        document.getElementById('renewForm').action = "/admin/licenses/" + id + "/renew";
        modal.show();
    }

    // Dynamic Pricing Logic
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.querySelector('select[name="type"]');
        const durationSelect = document.querySelector('select[name="duration_months"]');
        const priceInput = document.getElementById('priceInput');
        const discountInput = document.getElementById('discountInput');
        const totalDisplay = document.getElementById('totalPriceDisplay');

        function updatePrice() {
            const type = typeSelect.value;
            const duration = parseFloat(durationSelect.value);
            
            let basePrice = 0;

            if (type === 'demo') {
                basePrice = 0.00;
                // Auto-select 7 days if not selected? Done by controller but UI feedback is good
                if (durationSelect.value !== '0.23') {
                     // potentially force selection logic here
                }
            } else if (type === 'solo') {
                // Example pricing: 9.99/mo
                if (duration) basePrice = 9.99 * duration;
            } else if (type === 'team_biz') {
                // Example pricing: 19.99/mo
                if (duration) basePrice = 19.99 * duration;
            }

            priceInput.value = basePrice.toFixed(2);
            calculateTotal();
        }

        function calculateTotal() {
            const price = parseFloat(priceInput.value) || 0;
            const discount = parseFloat(discountInput.value) || 0;
            const total = Math.max(0, price - discount);
            totalDisplay.textContent = '$' + total.toFixed(2);
        }

        typeSelect.addEventListener('change', updatePrice);
        durationSelect.addEventListener('change', updatePrice);
        priceInput.addEventListener('input', calculateTotal);
        discountInput.addEventListener('input', calculateTotal);
    });
</script>
@endsection
