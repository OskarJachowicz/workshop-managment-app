document.addEventListener('DOMContentLoaded', function () {
    const detailsModal = document.getElementById('detailsModal');
    const statusModal = document.getElementById('statusModal');
    const cancelModal = document.getElementById('cancelModal');
    const toastContainer = document.getElementById('toastContainer');

    const statusFilter = document.getElementById('statusFilter');
    const dateFilter = document.getElementById('dateFilter');
    const clearFiltersBtn = document.getElementById('clearFilters');

    const closeDetailsBtn = document.getElementById('closeDetailsBtn');
    const cancelStatusBtn = document.getElementById('cancelStatusBtn');
    const confirmStatusBtn = document.getElementById('confirmStatusBtn');
    const cancelCancelBtn = document.getElementById('cancelCancelBtn');
    const confirmCancelBtn = document.getElementById('confirmCancelBtn');
    const newStatusSelect = document.getElementById('newStatus');

    let currentBookingId = null;
    let currentBookingRow = null;

    statusFilter.addEventListener('change', applyFilters);
    dateFilter.addEventListener('change', applyFilters);

    clearFiltersBtn.addEventListener('click', function () {
        statusFilter.value = 'all';
        dateFilter.value = '';
        applyFilters();
    });

    function applyFilters() {
        const statusValue = statusFilter.value;
        const dateValue = dateFilter.value;
        const rows = document.querySelectorAll('.bookings-table tbody tr[data-status]');

        rows.forEach(row => {
            const rowStatus = row.dataset.status;
            const rowDate = row.dataset.date;

            let showByStatus = statusValue === 'all' || rowStatus === statusValue;
            let showByDate = !dateValue || rowDate === dateValue;

            row.style.display = (showByStatus && showByDate) ? '' : 'none';
        });
    }

    document.addEventListener('click', function (e) {
        const viewBtn = e.target.closest('.view-btn');
        if (viewBtn) {
            showDetailsModal(viewBtn);
        }
    });

    function showDetailsModal(btn) {
        document.getElementById('detailsBookingId').textContent = btn.dataset.bookingId;
        document.getElementById('detailsClientName').textContent = btn.dataset.clientName || '-';
        document.getElementById('detailsClientEmail').textContent = btn.dataset.clientEmail || '-';
        document.getElementById('detailsClientPhone').textContent = btn.dataset.clientPhone || '-';

        const date = new Date(btn.dataset.date);
        document.getElementById('detailsDate').textContent = date.toLocaleDateString('pl-PL');

        document.getElementById('detailsTime').textContent = btn.dataset.time.substring(0, 5);

        const statusLabels = {
            'pending': 'Oczekuje',
            'confirmed': 'Potwierdzona',
            'completed': 'Zakończona',
            'canceled': 'Anulowana'
        };
        const statusBadge = document.getElementById('detailsStatus');
        statusBadge.className = 'status-badge ' + btn.dataset.status;
        statusBadge.textContent = statusLabels[btn.dataset.status] || btn.dataset.status;

        document.getElementById('detailsCar').textContent = btn.dataset.car || '-';
        document.getElementById('detailsPlate').textContent = btn.dataset.plate || '-';
        document.getElementById('detailsDescription').textContent = btn.dataset.description || 'Brak opisu';

        if (btn.dataset.created) {
            const created = new Date(btn.dataset.created);
            document.getElementById('detailsCreated').textContent = created.toLocaleString('pl-PL');
        } else {
            document.getElementById('detailsCreated').textContent = '-';
        }

        openModal(detailsModal);
    }

    closeDetailsBtn.addEventListener('click', function () {
        closeModal(detailsModal);
    });

    document.addEventListener('click', function (e) {
        const statusBtn = e.target.closest('.status-btn');
        if (statusBtn) {
            currentBookingId = statusBtn.dataset.bookingId;
            currentBookingRow = statusBtn.closest('tr');
            newStatusSelect.value = statusBtn.dataset.currentStatus;
            openModal(statusModal);
        }
    });

    cancelStatusBtn.addEventListener('click', function () {
        closeModal(statusModal);
        resetState();
    });

    confirmStatusBtn.addEventListener('click', async function () {
        if (!currentBookingId) return;

        const newStatus = newStatusSelect.value;

        confirmStatusBtn.disabled = true;
        confirmStatusBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Zapisywanie...';

        try {
            const response = await fetch('./api/manage_bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=change_status&booking_id=${currentBookingId}&new_status=${newStatus}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            });

            const data = await response.json();

            if (data.success) {
                updateRowStatus(currentBookingRow, newStatus, data.status_label);

                updatePendingBadge(data.pending_count);

                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Błąd podczas zmiany statusu', 'error');
            }
        } catch (error) {
            showToast('Wystąpił błąd podczas komunikacji z serwerem', 'error');
        } finally {
            closeModal(statusModal);
            resetState();
            confirmStatusBtn.disabled = false;
            confirmStatusBtn.innerHTML = 'Zapisz';
        }
    });

    document.addEventListener('click', function (e) {
        const cancelBtn = e.target.closest('.cancel-btn');
        if (cancelBtn) {
            currentBookingId = cancelBtn.dataset.bookingId;
            currentBookingRow = cancelBtn.closest('tr');
            openModal(cancelModal);
        }
    });

    cancelCancelBtn.addEventListener('click', function () {
        closeModal(cancelModal);
        resetState();
    });

    confirmCancelBtn.addEventListener('click', async function () {
        if (!currentBookingId) return;

        confirmCancelBtn.disabled = true;
        confirmCancelBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Anulowanie...';

        try {
            const response = await fetch('./api/manage_bookings.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=cancel&booking_id=${currentBookingId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            });

            const data = await response.json();

            if (data.success) {
                updateRowStatus(currentBookingRow, 'canceled', 'Anulowana');

                const cancelBtn = currentBookingRow.querySelector('.cancel-btn');
                if (cancelBtn) {
                    cancelBtn.remove();
                }

                updatePendingBadge(data.pending_count);

                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Błąd podczas anulowania', 'error');
            }
        } catch (error) {
            showToast('Wystąpił błąd podczas komunikacji z serwerem', 'error');
        } finally {
            closeModal(cancelModal);
            resetState();
            confirmCancelBtn.disabled = false;
            confirmCancelBtn.innerHTML = 'Tak, anuluj';
        }
    });

    function updateRowStatus(row, newStatus, statusLabel) {
        if (!row) return;

        row.dataset.status = newStatus;

        const statusBadge = row.querySelector('.status-badge');
        if (statusBadge) {
            statusBadge.className = 'status-badge ' + newStatus;
            statusBadge.textContent = statusLabel;
        }

        const statusBtn = row.querySelector('.status-btn');
        if (statusBtn) {
            statusBtn.dataset.currentStatus = newStatus;
        }

        row.style.animation = 'highlightRow 1s ease';
        setTimeout(() => {
            row.style.animation = '';
        }, 1000);
    }

    function updatePendingBadge(count) {
        const badge = document.querySelector('.sidebar .nav-item[href="admin-bookings.php"] .badge');
        const pendingNumber = document.querySelector('.pending-number');
        const pendingInfo = document.querySelector('.pending-info');

        if (count > 0) {
            if (badge) {
                badge.textContent = count;
            } else {
                const navItem = document.querySelector('.sidebar .nav-item[href="admin-bookings.php"]');
                if (navItem) {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'badge';
                    newBadge.textContent = count;
                    navItem.appendChild(newBadge);
                }
            }

            if (pendingNumber) {
                pendingNumber.textContent = count;
            }
            if (pendingInfo) {
                pendingInfo.style.display = '';
            }
        } else {
            if (badge) {
                badge.remove();
            }
            if (pendingInfo) {
                pendingInfo.style.display = 'none';
            }
        }
    }

    function openModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    function resetState() {
        currentBookingId = null;
        currentBookingRow = null;
    }

    function showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;

        const icon = type === 'success' ? 'check-circle' :
            type === 'error' ? 'x-circle' : 'info';

        toast.innerHTML = `
            <i class="ph ph-${icon}"></i>
            <span>${message}</span>
        `;

        toastContainer.appendChild(toast);

        setTimeout(() => toast.classList.add('show'), 10);

        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    [detailsModal, statusModal, cancelModal].forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal(modal);
                resetState();
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal(detailsModal);
            closeModal(statusModal);
            closeModal(cancelModal);
            resetState();
        }
    });
});
