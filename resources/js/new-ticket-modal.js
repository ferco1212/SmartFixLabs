document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('newTicketForm');
    if (!form) {
        return;
    }

    const userIdStr = document.body.dataset.userId || 'guest';
    const DRAFT_KEY = 'smartfix_new_ticket_draft_v1_' + userIdStr;
    const DRAFT_TTL_MS = 60 * 60 * 1000;
    const MAX_PHOTOS = 10;

    const hasCreationSuccess = form.dataset.hasSuccess === '1';
    const hasServerOldInput = form.dataset.hasOld === '1';

    const modal = document.getElementById('newTicketModal');
    const draftStatus = document.getElementById('ticket-draft-status');
    const clearTicketFormBtn = document.getElementById('clear-ticket-form-btn');

    const startBtn = document.getElementById('start-camera-btn');
    const pickGalleryBtn = document.getElementById('pick-gallery-btn');
    const galleryUploadInput = document.getElementById('gallery-upload-input');
    const cameraUi = document.getElementById('camera-ui');
    const cameraStart = document.getElementById('camera-start');
    const video = document.getElementById('video-feed');
    const snapBtn = document.getElementById('snap-btn');
    const closeBtn = document.getElementById('close-camera-btn');
    const cameraCanvas = document.getElementById('camera-canvas');
    const previewArea = document.getElementById('photo-preview');
    const photoCounter = document.getElementById('photo-counter');

    const searchBtn = document.getElementById('searchImeiBtn');
    const imeiInput = document.getElementById('imeiInput');
    const brandInput = document.getElementById('brandInput');
    const modelInput = document.getElementById('modelInput');
    const noImeiCheck = document.getElementById('noImeiCheck');
    const phoneInput = document.getElementById('customerPhoneInput');
    const emailInput = document.getElementById('customerEmailInput');
    const historyContainer = document.getElementById('historyAlertContainer');
    const historyContent = document.getElementById('historyAlertContent');

    const customerNameInput = document.getElementById('customerNameInput');
    const customerIdInput = document.getElementById('customerIdInput');
    const customerAutocompleteResults = document.getElementById('customerAutocompleteResults');
    let customerSearchTimeout = null;

    const sigCanvas = document.getElementById('signatureCanvas');
    const clearSigBtn = document.getElementById('clearSignatureBtn');
    const sigInput = document.getElementById('signatureBase64');

    const draftFieldNames = [
        'customer_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'imei',
        'brand_name',
        'model_name',
        'pattern',
        'fault_description',
        'physical_condition_notes',
        'estimated_cost',
        'advance_payment',
        'priority',
    ];
    const draftBooleanFieldNames = ['no_imei', 'terms_accepted', 'is_warranty_claim'];

    let stream = null;
    let draftSaveTimer = null;
    let historyTimeout = null;
    let drawing = false;
    const sigCtx = sigCanvas ? sigCanvas.getContext('2d') : null;

    function setDraftStatus(text) {
        if (draftStatus) {
            draftStatus.textContent = text || '';
        }
    }

    function formatDraftTime(epochMs) {
        const date = new Date(epochMs);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function syncPhotoCounter() {
        if (!photoCounter || !previewArea) {
            return;
        }
        const count = previewArea.querySelectorAll('input[name="photos[]"]').length;
        photoCounter.textContent = `${count} / ${MAX_PHOTOS} fotos`;
    }

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }

        if (video) {
            video.srcObject = null;
        }
        if (cameraUi) {
            cameraUi.classList.add('d-none');
        }
        if (cameraStart) {
            cameraStart.classList.remove('d-none');
        }
    }

    function getPhotoValues() {
        if (!previewArea) {
            return [];
        }
        return Array.from(previewArea.querySelectorAll('input[name="photos[]"]')).map((input) => input.value);
    }

    function attachPhotoRemoveHandler(button) {
        button.addEventListener('click', () => {
            const wrapper = button.closest('.ticket-photo-item');
            if (wrapper) {
                wrapper.remove();
            }
            syncPhotoCounter();
            scheduleDraftSave();
        });
    }

    function addPhotoFromDataUrl(imageUrl, shouldSave = true) {
        if (!previewArea || !imageUrl) {
            return false;
        }

        const currentCount = previewArea.querySelectorAll('input[name="photos[]"]').length;
        if (currentCount >= MAX_PHOTOS) {
            alert('Maximo 10 fotos permitidas.');
            return false;
        }

        const container = document.createElement('div');
        container.className = 'position-relative flex-shrink-0 ticket-photo-item';
        container.innerHTML = `
            <img src="${imageUrl}" class="rounded border border-secondary" style="height: 60px; width: 60px; object-fit: cover;">
            <button type="button" class="btn-close btn-close-white position-absolute top-0 start-100 translate-middle badge bg-danger rounded-circle p-1 remove-photo-btn"
                style="width:20px; height:20px; font-size: 0.5rem;"></button>
            <input type="hidden" name="photos[]" value="${imageUrl}">
        `;

        previewArea.appendChild(container);
        const removeBtn = container.querySelector('.remove-photo-btn');
        if (removeBtn) {
            attachPhotoRemoveHandler(removeBtn);
        }

        syncPhotoCounter();
        if (shouldSave) {
            scheduleDraftSave();
        }
        return true;
    }

    function clearPhotoPreview(shouldSave = true) {
        if (previewArea) {
            previewArea.innerHTML = '';
        }
        syncPhotoCounter();
        if (shouldSave) {
            scheduleDraftSave();
        }
    }

    function fileToDataUrl(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(String(reader.result || ''));
            reader.onerror = () => reject(new Error('No se pudo leer el archivo.'));
            reader.readAsDataURL(file);
        });
    }

    async function handleGallerySelection(files) {
        const imageFiles = Array.from(files || []).filter((file) => file.type.startsWith('image/'));
        for (const file of imageFiles) {
            if (!previewArea) {
                break;
            }

            const currentCount = previewArea.querySelectorAll('input[name="photos[]"]').length;
            if (currentCount >= MAX_PHOTOS) {
                alert('Maximo 10 fotos permitidas.');
                break;
            }

            try {
                const imageUrl = await fileToDataUrl(file);
                addPhotoFromDataUrl(imageUrl, false);
            } catch (_err) {
                alert('No se pudo procesar una imagen de la galeria.');
            }
        }
        scheduleDraftSave();
    }

    function toggleImeiMode() {
        if (!noImeiCheck || !imeiInput || !searchBtn) {
            return;
        }

        if (noImeiCheck.checked) {
            imeiInput.value = '';
            imeiInput.disabled = true;
            imeiInput.placeholder = 'Informacion limitada / Sin IMEI';
            searchBtn.disabled = true;
        } else {
            imeiInput.disabled = false;
            imeiInput.placeholder = 'Escanea o escribe el IMEI para autocompletar...';
            searchBtn.disabled = false;
        }
    }

    function clearSignature(shouldSave = true) {
        if (!sigCanvas || !sigCtx || !sigInput) {
            return;
        }

        sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
        sigInput.value = '';

        if (shouldSave) {
            scheduleDraftSave();
        }
    }

    function resizeSignatureCanvas() {
        if (!sigCanvas || !sigCtx) {
            return;
        }

        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        sigCanvas.width = sigCanvas.offsetWidth * ratio;
        sigCanvas.height = sigCanvas.offsetHeight * ratio;
        sigCtx.setTransform(1, 0, 0, 1, 0, 0);
        sigCtx.scale(ratio, ratio);
        sigCtx.lineWidth = 2;
        sigCtx.lineCap = 'round';
        sigCtx.strokeStyle = '#000';
    }

    function getSignaturePos(e) {
        const rect = sigCanvas.getBoundingClientRect();
        let clientX = e.clientX;
        let clientY = e.clientY;
        if (e.touches && e.touches.length > 0) {
            clientX = e.touches[0].clientX;
            clientY = e.touches[0].clientY;
        }
        return {
            x: clientX - rect.left,
            y: clientY - rect.top,
        };
    }

    function serializeDraftData() {
        const data = {};

        draftFieldNames.forEach((name) => {
            const el = form.elements.namedItem(name);
            data[name] = el ? el.value || '' : '';
        });

        draftBooleanFieldNames.forEach((name) => {
            const el = form.elements.namedItem(name);
            data[name] = !!(el && el.checked);
        });

        data.photos = getPhotoValues();
        data.customer_signature_base64 = sigInput ? (sigInput.value || '') : '';
        return data;
    }

    function draftHasContent(data) {
        if (!data) {
            return false;
        }

        if ((data.photos || []).length > 0 || data.customer_signature_base64) {
            return true;
        }

        const allFields = [...draftFieldNames, ...draftBooleanFieldNames];
        return allFields.some((name) => {
            const value = data[name];
            if (typeof value === 'boolean') {
                return value;
            }
            return String(value || '').trim() !== '';
        });
    }

    function clearDraft() {
        localStorage.removeItem(DRAFT_KEY);
        setDraftStatus('');
    }

    function saveDraftNow() {
        const data = serializeDraftData();
        if (!draftHasContent(data)) {
            clearDraft();
            return;
        }

        const payload = { saved_at: Date.now(), data: data };
        localStorage.setItem(DRAFT_KEY, JSON.stringify(payload));
        setDraftStatus(`Borrador guardado ${formatDraftTime(payload.saved_at)}`);
    }

    function scheduleDraftSave() {
        if (draftSaveTimer) {
            clearTimeout(draftSaveTimer);
        }
        draftSaveTimer = setTimeout(saveDraftNow, 400);
    }

    function drawSignatureFromDataUrl(dataUrl) {
        if (!sigCanvas || !sigCtx || !sigInput || !dataUrl) {
            return;
        }
        const image = new Image();
        image.onload = () => {
            sigCtx.clearRect(0, 0, sigCanvas.width, sigCanvas.height);
            sigCtx.drawImage(image, 0, 0, sigCanvas.offsetWidth, sigCanvas.offsetHeight);
            sigInput.value = dataUrl;
        };
        image.src = dataUrl;
    }

    function applyDraft(payload) {
        const data = payload && payload.data ? payload.data : null;
        if (!data) {
            return;
        }

        draftFieldNames.forEach((name) => {
            const el = form.elements.namedItem(name);
            if (!el) {
                return;
            }
            if (!el.value || !hasServerOldInput) {
                el.value = data[name] || '';
            }
        });

        draftBooleanFieldNames.forEach((name) => {
            const el = form.elements.namedItem(name);
            if (el) {
                el.checked = !!data[name];
            }
        });

        toggleImeiMode();
        clearPhotoPreview(false);
        (data.photos || []).forEach((photo) => addPhotoFromDataUrl(photo, false));

        if (data.customer_signature_base64) {
            drawSignatureFromDataUrl(data.customer_signature_base64);
        }

        setDraftStatus(`Borrador restaurado (${formatDraftTime(payload.saved_at)})`);
    }

    function restoreDraftIfAvailable() {
        if (hasCreationSuccess) {
            clearDraft();
            return;
        }

        const raw = localStorage.getItem(DRAFT_KEY);
        if (!raw) {
            return;
        }

        let payload;
        try {
            payload = JSON.parse(raw);
        } catch (_err) {
            clearDraft();
            return;
        }

        const savedAt = Number(payload && payload.saved_at ? payload.saved_at : 0);
        if (!savedAt || Date.now() - savedAt > DRAFT_TTL_MS) {
            clearDraft();
            return;
        }

        applyDraft(payload);
    }

    function clearEntireForm() {
        form.reset();
        clearPhotoPreview(false);
        clearSignature(false);
        toggleImeiMode();
        stopCamera();

        if (historyContainer) {
            historyContainer.classList.add('d-none');
        }

        clearDraft();
        setDraftStatus('Formulario limpio');
    }

    function renderHistoryList(history) {
        if (!historyContent) {
            return;
        }

        const ul = document.createElement('ul');
        ul.className = 'mb-0 ps-3';

        history.forEach((item) => {
            const li = document.createElement('li');

            const strongDate = document.createElement('strong');
            strongDate.textContent = String(item.date || '');
            li.appendChild(strongDate);
            li.appendChild(document.createTextNode(' - Ticket '));

            const strongTicket = document.createElement('strong');
            strongTicket.textContent = `#${String(item.ticket_id || '')}`;
            li.appendChild(strongTicket);

            const device = String(item.device || 'Desconocido');
            const fault = String(item.fault || '');
            const status = String(item.status || '');
            li.appendChild(document.createTextNode(`: ${device} - "${fault}" (${status})`));

            ul.appendChild(li);
        });

        historyContent.replaceChildren(ul);
    }

    function lookupHistory() {
        const imei = imeiInput ? imeiInput.value.trim() : '';
        const phone = phoneInput ? phoneInput.value.trim() : '';

        if (!historyContainer || !historyContent) {
            return;
        }

        if (imei.length < 5 && phone.length < 5) {
            historyContainer.classList.add('d-none');
            return;
        }

        const url = `/api/history-lookup?imei=${encodeURIComponent(imei)}&phone=${encodeURIComponent(phone)}`;
        fetch(url, { headers: { Accept: 'application/json' } })
            .then((res) => res.json())
            .then((data) => {
                if (data.success && data.has_history && data.history.length > 0) {
                    renderHistoryList(data.history);
                    historyContainer.classList.remove('d-none');
                } else {
                    historyContent.replaceChildren();
                    historyContainer.classList.add('d-none');
                }
            })
            .catch(() => {
                historyContent.replaceChildren();
                historyContainer.classList.add('d-none');
            });
    }

    if (startBtn) {
        startBtn.addEventListener('click', async () => {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                if (video) {
                    video.srcObject = stream;
                }
                if (cameraStart) {
                    cameraStart.classList.add('d-none');
                }
                if (cameraUi) {
                    cameraUi.classList.remove('d-none');
                }
            } catch (_err) {
                alert('No se pudo acceder a la camara. Revisa permisos del navegador.');
            }
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', stopCamera);
    }

    if (snapBtn) {
        snapBtn.addEventListener('click', () => {
            if (!video || !cameraCanvas) {
                return;
            }
            cameraCanvas.width = video.videoWidth;
            cameraCanvas.height = video.videoHeight;
            const ctx = cameraCanvas.getContext('2d');
            ctx.drawImage(video, 0, 0, cameraCanvas.width, cameraCanvas.height);
            addPhotoFromDataUrl(cameraCanvas.toDataURL('image/png'), true);
        });
    }

    if (pickGalleryBtn && galleryUploadInput) {
        pickGalleryBtn.addEventListener('click', () => {
            galleryUploadInput.click();
        });

        galleryUploadInput.addEventListener('change', async (e) => {
            await handleGallerySelection(e.target.files);
            galleryUploadInput.value = '';
        });
    }

    if (modal) {
        modal.addEventListener('hidden.bs.modal', stopCamera);
        modal.addEventListener('shown.bs.modal', resizeSignatureCanvas);
    }

    if (noImeiCheck) {
        noImeiCheck.addEventListener('change', () => {
            toggleImeiMode();
            scheduleDraftSave();
        });
        toggleImeiMode();
    }

    const warrantyCheck = document.getElementById('is_warranty_claim_check');
    if (warrantyCheck) {
        warrantyCheck.addEventListener('change', () => {
            if (warrantyCheck.checked) {
                const estCost = form.elements.namedItem('estimated_cost');
                const advPay = form.elements.namedItem('advance_payment');
                if (estCost) estCost.value = '0';
                if (advPay) advPay.value = '0';
            }
            scheduleDraftSave();
        });
    }

    if (searchBtn && imeiInput) {
        searchBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const imei = imeiInput.value.trim();
            if (!imei) {
                alert('Por favor ingresa un IMEI o número de serie.');
                return;
            }

            if (imei.match(/^\d+$/) && imei.length !== 15) {
                alert('Si estás ingresando un IMEI, debe tener exactamente 15 dígitos numéricos.');
                return;
            } else if (imei.length < 5) {
                alert('El número de serie debe tener al menos 5 caracteres.');
                return;
            }

            const originalIcon = searchBtn.innerHTML;
            searchBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            searchBtn.disabled = true;

            fetch(`/api/imei-lookup?imei=${encodeURIComponent(imei)}`, { headers: { Accept: 'application/json' } })
                .then(async (response) => {
                    const contentType = response.headers.get('content-type') || '';
                    const payload = contentType.includes('application/json')
                        ? await response.json()
                        : { success: false, message: 'Respuesta invalida del servidor para IMEI.' };
                    if (!response.ok) {
                        throw new Error(payload.message || `Error HTTP ${response.status}`);
                    }
                    return payload;
                })
                .then((data) => {
                    if (data.success) {
                        if (brandInput) {
                            brandInput.value = data.brand || '';
                        }
                        if (modelInput) {
                            modelInput.value = data.clean_model || '';
                        }
                        scheduleDraftSave();
                    } else {
                        alert(data.message || 'No se encontraron datos para este IMEI.');
                    }
                })
                .catch((error) => {
                    alert(error.message || 'Error al consultar el servicio de IMEI.');
                })
                .finally(() => {
                    searchBtn.innerHTML = originalIcon;
                    searchBtn.disabled = false;
                });
        });
    }

    if (sigCanvas && sigCtx && sigInput) {
        setTimeout(resizeSignatureCanvas, 300);
        window.addEventListener('resize', resizeSignatureCanvas);

        const startDraw = (e) => {
            e.preventDefault();
            drawing = true;
            const pos = getSignaturePos(e);
            sigCtx.beginPath();
            sigCtx.moveTo(pos.x, pos.y);
        };
        const draw = (e) => {
            if (!drawing) {
                return;
            }
            e.preventDefault();
            const pos = getSignaturePos(e);
            sigCtx.lineTo(pos.x, pos.y);
            sigCtx.stroke();
        };
        const stopDraw = (e) => {
            if (!drawing) {
                return;
            }
            e.preventDefault();
            drawing = false;
            sigCtx.closePath();
            sigInput.value = sigCanvas.toDataURL('image/png');
            scheduleDraftSave();
        };

        sigCanvas.addEventListener('mousedown', startDraw);
        sigCanvas.addEventListener('mousemove', draw);
        sigCanvas.addEventListener('mouseup', stopDraw);
        sigCanvas.addEventListener('mouseout', stopDraw);
        sigCanvas.addEventListener('touchstart', startDraw, { passive: false });
        sigCanvas.addEventListener('touchmove', draw, { passive: false });
        sigCanvas.addEventListener('touchend', stopDraw);
    }

    if (clearSigBtn) {
        clearSigBtn.addEventListener('click', () => clearSignature(true));
    }

    if (imeiInput) {
        imeiInput.addEventListener('input', () => {
            clearTimeout(historyTimeout);
            historyTimeout = setTimeout(lookupHistory, 600);
            scheduleDraftSave();
        });
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', () => {
            clearTimeout(historyTimeout);
            historyTimeout = setTimeout(lookupHistory, 600);
            scheduleDraftSave();
        });
    }

    // --- CUSTOMER AUTOCOMPLETE LOGIC ---
    function renderCustomerResults(results) {
        if (!customerAutocompleteResults) return;

        customerAutocompleteResults.innerHTML = '';
        if (results.length === 0) {
            customerAutocompleteResults.innerHTML = '<li><span class="dropdown-item text-muted small">No se encontraron clientes. Se creará uno nuevo.</span></li>';
            customerAutocompleteResults.style.display = 'block';
            return;
        }

        results.forEach(customer => {
            const li = document.createElement('li');
            li.innerHTML = `
                <a href="#" class="dropdown-item py-2 d-flex flex-column border-bottom border-theme">
                    <span class="fw-bold text-accent"><i class="fa-solid fa-user me-2"></i>${customer.name}</span>
                    <span class="text-muted small"><i class="fa-solid fa-phone me-1"></i>${customer.phone || 'Sin tel'} - <i class="fa-solid fa-envelope me-1"></i>${customer.email || 'Sin email'}</span>
                </a>
            `;

            li.querySelector('a').addEventListener('click', (e) => {
                e.preventDefault();
                // Fill form
                if (customerIdInput) customerIdInput.value = customer.id;
                if (customerNameInput) customerNameInput.value = customer.name;
                if (phoneInput) phoneInput.value = customer.phone || 'none';
                if (emailInput) emailInput.value = customer.email || 'none';

                customerAutocompleteResults.style.display = 'none';

                // Trigger history lookup implicitly now that we have data
                clearTimeout(historyTimeout);
                historyTimeout = setTimeout(lookupHistory, 300);
                scheduleDraftSave();
            });
            customerAutocompleteResults.appendChild(li);
        });

        customerAutocompleteResults.style.display = 'block';
    }

    if (customerNameInput) {
        customerNameInput.addEventListener('input', (e) => {
            // If the user types, assume they might be creating a new user or searching another one
            // So we clear the hidden ID to prevent overwriting accidentally
            if (customerIdInput) customerIdInput.value = '';

            const query = e.target.value.trim();
            if (query.length < 2) {
                if (customerAutocompleteResults) customerAutocompleteResults.style.display = 'none';
                return;
            }

            clearTimeout(customerSearchTimeout);
            customerSearchTimeout = setTimeout(() => {
                fetch(`/api/customers/search?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } })
                    .then(res => res.json())
                    .then(data => {
                        renderCustomerResults(data);
                    })
                    .catch(() => {
                        if (customerAutocompleteResults) customerAutocompleteResults.style.display = 'none';
                    });
            }, 400); // 400ms debounce
        });

        // Hide dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (customerNameInput && customerAutocompleteResults) {
                if (!customerNameInput.contains(e.target) && !customerAutocompleteResults.contains(e.target)) {
                    customerAutocompleteResults.style.display = 'none';
                }
            }
        });

        // Show again if focused and has value
        customerNameInput.addEventListener('focus', (e) => {
            const query = e.target.value.trim();
            if (query.length >= 2 && customerAutocompleteResults && customerAutocompleteResults.children.length > 0) {
                customerAutocompleteResults.style.display = 'block';
            }
        });
    }

    form.querySelectorAll('input, textarea, select').forEach((field) => {
        if (field.name === '_token' || field.name === 'photos[]' || field.name === 'customer_signature_base64') {
            return;
        }
        field.addEventListener('input', scheduleDraftSave);
        field.addEventListener('change', scheduleDraftSave);
    });

    if (clearTicketFormBtn) {
        clearTicketFormBtn.addEventListener('click', () => {
            if (!confirm('Limpiar todo el formulario y borrar el borrador?')) {
                return;
            }
            clearEntireForm();
        });
    }

    form.addEventListener('submit', (e) => {
        if (sigInput && !sigInput.value) {
            e.preventDefault();
            alert('Por favor recaba la firma del cliente antes de crear el ticket.');
            return false;
        }
        setDraftStatus('Enviando ticket...');
        return true;
    });

    syncPhotoCounter();
    restoreDraftIfAvailable();
});
