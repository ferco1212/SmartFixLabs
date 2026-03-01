(() => {
    const configElement = document.getElementById('repairs-index-config');
    if (!configElement) {
        return;
    }

    let config = {};
    try {
        config = JSON.parse(configElement.textContent || '{}');
    } catch (_) {
        config = {};
    }

    const repairsData = Array.isArray(config.repairs) ? config.repairs : [];
    const canManageAssignments = Boolean(config.canManageAssignments);
    const updateUrl = typeof config.updateUrl === 'string' ? config.updateUrl : '';
    const csrfToken = typeof config.csrfToken === 'string'
        ? config.csrfToken
        : (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');

    if (!updateUrl || !csrfToken) {
        return;
    }

    const repairsByTicket = new Map(
        repairsData.map((repair) => [String(repair.ticket_id || ''), repair])
    );

    const btnFlow = document.getElementById('btn-flow-view');
    const btnList = document.getElementById('btn-list-view');
    const flowContainer = document.getElementById('flow-view-container');
    const listContainer = document.getElementById('list-view-container');
    const btnSubmitUpdate = document.getElementById('btn-submit-update');
    const updateModalElement = document.getElementById('updateRepairModal');

    if (!btnFlow || !btnList || !flowContainer || !listContainer || !updateModalElement) {
        return;
    }

    const updateModal = new bootstrap.Modal(updateModalElement);

    const setRepairsView = (view) => {
        const targetView = view === 'list' ? 'list' : 'flow';
        const isList = targetView === 'list';

        flowContainer.classList.toggle('d-none', isList);
        listContainer.classList.toggle('d-none', !isList);
        btnFlow.classList.toggle('active', !isList);
        btnList.classList.toggle('active', isList);
        localStorage.setItem('repairsView', targetView);
    };

    const openUpdateModal = (ticketId) => {
        const repair = repairsByTicket.get(String(ticketId || ''));
        if (!repair) {
            return;
        }

        const updateTicketId = document.getElementById('update_ticket_id');
        const modalDeviceName = document.getElementById('modal_device_name');
        const modalTicketId = document.getElementById('modal_ticket_id');
        const modalCustomerName = document.getElementById('modal_customer_name');
        const updateStatus = document.getElementById('update_status');
        const technicianNotes = document.getElementById('technician_notes');
        const notifyCustomer = document.getElementById('notify_customer');

        if (!updateTicketId || !modalDeviceName || !modalTicketId || !modalCustomerName || !updateStatus || !technicianNotes || !notifyCustomer) {
            return;
        }

        updateTicketId.value = String(repair.ticket_id || '');
        modalDeviceName.textContent = `${repair.device_name || 'Dispositivo'} - ${repair.fault_description || ''}`;
        modalTicketId.textContent = `#${repair.ticket_id || ''}`;
        modalCustomerName.textContent = repair.customer_name || '-';
        updateStatus.value = repair.status || 'pending';
        technicianNotes.value = repair.technician_notes || '';
        technicianNotes.placeholder = '';
        notifyCustomer.checked = false;

        if (canManageAssignments) {
            const primaryTechSelect = document.getElementById('update_technician_id');
            if (primaryTechSelect) {
                primaryTechSelect.value = repair.technician_id ? String(repair.technician_id) : '';
            }

            const assistingSelect = document.getElementById('assisting_technicians');
            if (assistingSelect) {
                Array.from(assistingSelect.options).forEach((option) => {
                    option.selected = false;
                });

                if (Array.isArray(repair.assisting_technicians)) {
                    repair.assisting_technicians.forEach((tech) => {
                        const option = assistingSelect.querySelector(`option[value="${tech.id}"]`);
                        if (option) {
                            option.selected = true;
                        }
                    });
                }
            }
        }

        updateModal.show();
    };

    const requestRepairUpdate = async (payload) => {
        const response = await fetch(updateUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });

        try {
            return await response.json();
        } catch (_) {
            return { success: false, message: 'Respuesta invalida del servidor.' };
        }
    };

    const submitUpdateRepair = async () => {
        const ticketId = document.getElementById('update_ticket_id')?.value || '';
        const status = document.getElementById('update_status')?.value || '';
        const notes = document.getElementById('technician_notes')?.value || '';
        const notify = document.getElementById('notify_customer')?.checked || false;

        if (!ticketId || !status) {
            alert('Datos incompletos para actualizar la reparacion.');
            return;
        }

        const payload = {
            ticket_id: ticketId,
            status,
            technician_notes: notes,
            notify_customer: notify,
        };

        if (canManageAssignments) {
            const primaryTechSelect = document.getElementById('update_technician_id');
            if (primaryTechSelect && primaryTechSelect.value !== '') {
                payload.technician_id = primaryTechSelect.value;
            }

            const assistingSelect = document.getElementById('assisting_technicians');
            if (assistingSelect) {
                payload.assisting_technicians = Array.from(assistingSelect.selectedOptions).map((option) => option.value);
            }
        }

        try {
            const data = await requestRepairUpdate(payload);
            if (data.success) {
                location.reload();
                return;
            }

            alert(data.message || 'No se pudo actualizar la reparacion.');
        } catch (_) {
            alert('Error de conexion al actualizar la reparacion.');
        }
    };

    const revertMove = (evt) => {
        const referenceNode = evt.from.children[evt.oldIndex] || null;
        evt.from.insertBefore(evt.item, referenceNode);
    };

    const initKanbanDrag = () => {
        if (typeof Sortable === 'undefined') {
            return;
        }

        const columns = Array.from(document.querySelectorAll('.ticket-state-list[data-status-group][data-status-index]'));
        columns.forEach((column) => {
            new Sortable(column, {
                group: 'kanban',
                animation: 150,
                ghostClass: 'hovered-card',
                dragClass: 'dragged-card',
                onEnd: async (evt) => {
                    const itemEl = evt.item;
                    const fromList = evt.from;
                    const toList = evt.to;

                    const originalStateId = fromList.dataset.statusGroup || '';
                    const newStateId = toList.dataset.statusGroup || '';

                    if (!itemEl || !originalStateId || !newStateId || originalStateId === newStateId) {
                        return;
                    }

                    const originIndex = parseInt(fromList.dataset.statusIndex || '-1', 10);
                    const destinationIndex = parseInt(toList.dataset.statusIndex || '-1', 10);
                    const jumpDelta = destinationIndex - originIndex;

                    // Se ha removido la restricción de saltar pasos para mayor flexibilidad.

                    if (jumpDelta < 0) {
                        revertMove(evt);

                        const ticketId = itemEl.getAttribute('data-ticket-id');
                        openUpdateModal(ticketId);

                        const statusDropdown = document.getElementById('update_status');
                        const notesArea = document.getElementById('technician_notes');
                        if (statusDropdown) {
                            statusDropdown.value = newStateId;
                        }
                        if (notesArea) {
                            notesArea.value = '';
                            notesArea.placeholder = 'ES OBLIGATORIO INDICAR POR QUE SE RETROCEDE ESTE TICKET.';
                            notesArea.focus();
                        }

                        return;
                    }

                    const ticketId = itemEl.getAttribute('data-ticket-id');
                    if (!ticketId) {
                        revertMove(evt);
                        return;
                    }

                    try {
                        const data = await requestRepairUpdate({
                            ticket_id: ticketId,
                            status: newStateId,
                            technician_notes: 'Avanzado desde Kanban (Drag y Drop)',
                            notify_customer: false,
                        });

                        if (data.success) {
                            location.reload();
                            return;
                        }

                        alert(data.message || 'Hubo un error al mover la tarjeta.');
                        revertMove(evt);
                    } catch (_) {
                        alert('Fallo la comunicacion con el servidor.');
                        revertMove(evt);
                    }
                },
            });
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        const currentView = localStorage.getItem('repairsView') || 'flow';
        setRepairsView(currentView);

        btnFlow.addEventListener('click', () => setRepairsView('flow'));
        btnList.addEventListener('click', () => setRepairsView('list'));

        document.querySelectorAll('.btn-open-repair').forEach((button) => {
            button.addEventListener('click', () => {
                const canUpdate = button.getAttribute('data-can-update') === '1';
                const showUrl = button.getAttribute('data-show-url');
                const ticketId = button.getAttribute('data-ticket-id');

                if (!canUpdate) {
                    if (showUrl) {
                        window.location.href = showUrl;
                    }
                    return;
                }

                openUpdateModal(ticketId);
            });
        });

        if (btnSubmitUpdate) {
            btnSubmitUpdate.addEventListener('click', submitUpdateRepair);
        }

        initKanbanDrag();
    });
})();
