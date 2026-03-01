@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
@endphp
<!-- Modal: Nuevo Ticket -->
<div class="modal fade" id="newTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-modal rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-ticket me-2 text-primary"></i>Nuevo Ticket</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="newTicketForm" action="{{ route('reception.store') }}" method="POST" enctype="multipart/form-data"
                data-has-success="{{ session('success') ? '1' : '0' }}"
                data-has-old="{{ session()->getOldInput() ? '1' : '0' }}">
                @csrf
                <div class="modal-body">
                    
                    <!-- Customer Info -->
                    <div class="mb-3 position-relative">
                        <label class="form-label text-muted small">Cliente <span class="text-danger">*</span></label>
                        <input type="hidden" name="customer_id" id="customerIdInput" value="{{ old('customer_id') }}">
                        <input type="text" name="customer_name" id="customerNameInput" class="form-control form-control-theme @error('customer_name') is-invalid @enderror" placeholder="Buscar por nombre o teléfono, o escribe para crear uno nuevo..." value="{{ old('customer_name') }}" required autocomplete="off">
                        <!-- Autocomplete Dropdown -->
                        <ul id="customerAutocompleteResults" class="dropdown-menu w-100 shadow border-theme glass-modal scroll-mac" style="display:none; position:absolute; z-index:1050; max-height: 250px; overflow-y:auto; overflow-x:hidden;"></ul>
                        @error('customer_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="row g-3 mb-3">
                         <div class="col-6">
                            <label class="form-label text-muted small">Teléfono</label>
                            <input type="text" name="customer_phone" id="customerPhoneInput" class="form-control form-control-theme @error('customer_phone') is-invalid @enderror" 
                                placeholder="9 dígitos o 'none'" value="{{ old('customer_phone') }}">
                            <div class="form-text text-muted small">Escribe 'none' si no tiene teléfono.</div>
                            @error('customer_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small">Email</label>
                            <input type="text" name="customer_email" id="customerEmailInput" class="form-control form-control-theme @error('customer_email') is-invalid @enderror" placeholder="ejemplo@dominio.com o 'none'" value="{{ old('customer_email') }}">
                             <div class="form-text text-muted small">Escribe 'none' si no tiene email.</div>
                             @error('customer_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Device Info -->
                    <h6 class="mb-3 text-theme">Dispositivo (Identificación por IMEI)</h6>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                             <div class="input-group">
                                <span class="input-group-text bg-transparent border-theme text-muted">IMEI / Serie</span>
                                <input type="text" name="imei" id="imeiInput" class="form-control form-control-theme @error('imei') is-invalid @enderror" placeholder="Escanea o escribe el IMEI para autocompletar..." value="{{ old('imei') }}">
                                <button class="btn btn-outline-primary" type="button" id="searchImeiBtn"><i class="fa-solid fa-search"></i></button>
                                @error('imei')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="noImeiCheck" name="no_imei" {{ old('no_imei') ? 'checked' : '' }}>
                                <label class="form-check-label text-muted small" for="noImeiCheck">
                                    Equipo sin IMEI / Información limitada
                                </label>
                            </div>
                        </div>

                        <!-- History Alert Area -->
                        <div class="col-12 d-none" id="historyAlertContainer">
                            <div class="alert alert-warning border-warning bg-warning-subtle text-warning-emphasis p-3 mb-0 rounded-3 shadow-sm">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fa-solid fa-clock-rotate-left fa-lg me-2"></i>
                                    <h6 class="mb-0 fw-bold">Cliente con Historial Previo</h6>
                                </div>
                                <div id="historyAlertContent" style="max-height: 150px; overflow-y: auto;" class="small">
                                    <!-- Dynamic content will be injected here -->
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label text-muted small">Marca</label>
                            <input type="text" name="brand_name" id="brandInput" class="form-control form-control-theme @error('brand_name') is-invalid @enderror" placeholder="Ej: Samsung" value="{{ old('brand_name') }}" required>
                             @error('brand_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Modelo</label>
                            <input type="text" name="model_name" id="modelInput" class="form-control form-control-theme @error('model_name') is-invalid @enderror" placeholder="Ej: Galaxy S23" value="{{ old('model_name') }}" required>
                             @error('model_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label text-muted small">Contraseña/Patrón</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-theme text-muted"><i class="fa-solid fa-key"></i></span>
                                <input type="text" name="pattern" class="form-control form-control-theme" placeholder="1234 / Patrón Z" value="{{ old('pattern') }}">
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small">Falla Reportada <span class="text-danger">*</span></label>
                        <textarea name="fault_description" class="form-control form-control-theme @error('fault_description') is-invalid @enderror" rows="3" placeholder="Describe el problema detalladamente..." required>{{ old('fault_description') }}</textarea>
                         @error('fault_description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small">Fotos del Dispositivo (Cámara o galería)</label>
                        <div class="bg-card-theme border border-theme rounded p-3 text-center">
                            <!-- Camera Feed (Hidden by default) -->
                            <div id="camera-ui" class="d-none">
                                <video id="video-feed" class="w-100 rounded mb-2" autoplay playsinline
                                    style="max-height: 200px; object-fit: cover;"></video>
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button" id="snap-btn"
                                        class="btn btn-light rounded-circle p-3 shadow">
                                        <i class="fa-solid fa-camera text-dark fa-lg"></i>
                                    </button>
                                    <button type="button" id="close-camera-btn"
                                        class="btn btn-outline-danger rounded-circle p-3">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Placeholder / Start Button -->
                            <div id="camera-start">
                                <div class="d-flex flex-column flex-sm-row gap-2">
                                    <button type="button" id="start-camera-btn"
                                        class="btn btn-outline-secondary border-dashed flex-fill py-4">
                                        <i class="fa-solid fa-camera fa-2x mb-2 d-block"></i>
                                        Tomar foto
                                    </button>
                                    <button type="button" id="pick-gallery-btn"
                                        class="btn btn-outline-secondary border-dashed flex-fill py-4">
                                        <i class="fa-solid fa-images fa-2x mb-2 d-block"></i>
                                        Elegir de galeria
                                    </button>
                                </div>
                                <input type="file" id="gallery-upload-input" accept="image/*" multiple class="d-none">
                            </div>

<!-- Canvas for capturing (Hidden) -->
                            <canvas id="camera-canvas" class="d-none"></canvas>

                            <!-- Preview Area -->
                            <div id="photo-preview" class="d-flex gap-2 mt-3 overflow-auto"></div>
                            <div class="text-muted small text-start mt-2" id="photo-counter">0 / 10 fotos</div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small">Estado Físico del Equipo / Notas</label>
                        <textarea name="physical_condition_notes" class="form-control form-control-theme" rows="2" placeholder="Ej: Pantalla estrellada, raspones en bordes, falta bandeja SIM...">{{ old('physical_condition_notes') }}</textarea>
                    </div>

                    <div class="mb-3">
                        <div class="card-glass p-3 border-theme bg-dark-subtle">
                            <h6 class="text-warning mb-2"><i class="fa-solid fa-scale-balanced me-2"></i>Términos y Condiciones</h6>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="termsAccepted" name="terms_accepted" value="1" required>
                                <label class="form-check-label text-muted small" for="termsAccepted">
                                    El cliente acepta los términos de servicio (Equipos mojados o apagados no tienen garantía de encendido). <span class="text-danger">*</span>
                                </label>
                            </div>
                            
                            <label class="form-label text-muted small mt-2">Firma del Cliente <span class="text-danger">*</span></label>
                            <div class="signature-container bg-white rounded border border-secondary mb-2" style="height: 150px; position:relative;">
                                <canvas id="signatureCanvas" style="width: 100%; height: 100%; cursor: crosshair; touch-action: none;"></canvas>
                                <button type="button" class="btn btn-sm btn-outline-secondary position-absolute bottom-0 end-0 m-2" id="clearSignatureBtn" style="opacity: 0.7;">Limpiar</button>
                            </div>
                            <input type="hidden" name="customer_signature_base64" id="signatureBase64">
                        </div>
                    </div>

                    <!-- Financials -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Costo Estimado</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-theme text-muted">$</span>
                                <input type="number" name="estimated_cost" step="0.01" class="form-control form-control-theme @error('estimated_cost') is-invalid @enderror" placeholder="0.00" value="{{ old('estimated_cost') }}">
                                @error('estimated_cost')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                         <div class="col-md-6">
                            <label class="form-label text-muted small">Anticipo</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-theme text-muted">$</span>
                                <input type="number" name="advance_payment" step="0.01" class="form-control form-control-theme @error('advance_payment') is-invalid @enderror" placeholder="0.00" value="{{ old('advance_payment') }}">
                                @error('advance_payment')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label text-muted small">Prioridad</label>
                            <select name="priority" class="form-select form-select-theme">
                                <option value="normal" {{ old('priority') == 'normal' ? 'selected' : '' }}>Normal</option>
                                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>Alta (Urgente)</option>
                                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>Baja</option>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" id="is_warranty_claim_check" name="is_warranty_claim" value="1" {{ old('is_warranty_claim') ? 'checked' : '' }}>
                                <label class="form-check-label text-theme fw-bold" for="is_warranty_claim_check">
                                    ¿Es Garantía (RMA)?
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer border-top-0 px-0 pb-0 d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-danger" id="clear-ticket-form-btn" title="Limpiar formulario">
                            <i class="fa-solid fa-trash-can me-2"></i>Limpiar formulario
                        </button>
                        <div class="d-flex gap-2">
                            <span class="text-muted small align-self-center" id="ticket-draft-status"></span>
                            <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary-glow px-4">Crear Ticket</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
        <script>
    // Configuración base si es necesaria
</script>
@vite(['resources/js/new-ticket-modal.js'])
@endpush
