document.addEventListener('DOMContentLoaded', function () {
    const deleteModal = document.getElementById('deleteModal');
    const editModal = document.getElementById('editModal');
    const toastContainer = document.getElementById('toastContainer');

    const deleteUserNameSpan = document.getElementById('deleteUserName');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

    const editName = document.getElementById('editName');
    const editSurname = document.getElementById('editSurname');
    const editEmail = document.getElementById('editEmail');
    const editRole = document.getElementById('editRole');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const confirmEditBtn = document.getElementById('confirmEditBtn');

    let currentUserId = null;
    let currentUserRow = null;

    document.addEventListener('click', function (e) {
        const deleteBtn = e.target.closest('.delete-user-btn');
        if (deleteBtn) {
            currentUserId = deleteBtn.dataset.userId;
            currentUserRow = deleteBtn.closest('tr');
            deleteUserNameSpan.textContent = deleteBtn.dataset.userName;
            openModal(deleteModal);
        }
    });

    cancelDeleteBtn.addEventListener('click', function () {
        closeModal(deleteModal);
        resetState();
    });

    confirmDeleteBtn.addEventListener('click', async function () {
        if (!currentUserId) return;

        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Usuwanie...';

        try {
            const response = await fetch('./api/manage_users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=delete&user_id=${currentUserId}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            });

            const data = await response.json();

            if (data.success) {
                const rowToRemove = currentUserRow;

                if (rowToRemove) {
                    rowToRemove.style.transition = 'opacity 0.3s ease, transform 0.3s ease, max-height 0.3s ease';
                    rowToRemove.style.opacity = '0';
                    rowToRemove.style.transform = 'translateX(-20px)';

                    setTimeout(() => {
                        rowToRemove.remove();
                        updateUserCount();
                    }, 300);
                }

                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Błąd podczas usuwania', 'error');
            }
        } catch (error) {
            showToast('Wystąpił błąd podczas komunikacji z serwerem', 'error');
        } finally {
            closeModal(deleteModal);
            resetState();
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.innerHTML = 'Usuń';
        }
    });

    document.addEventListener('click', function (e) {
        const editBtn = e.target.closest('.edit-user-btn');
        if (editBtn) {
            currentUserId = editBtn.dataset.userId;
            currentUserRow = editBtn.closest('tr');

            editName.value = editBtn.dataset.userName || '';
            editSurname.value = editBtn.dataset.userSurname || '';
            editEmail.value = editBtn.dataset.userEmail || '';
            editRole.value = editBtn.dataset.currentRole || 'user';

            openModal(editModal);
        }
    });

    cancelEditBtn.addEventListener('click', function () {
        closeModal(editModal);
        resetState();
    });

    confirmEditBtn.addEventListener('click', async function () {
        if (!currentUserId) return;

        const name = editName.value.trim();
        const surname = editSurname.value.trim();
        const email = editEmail.value.trim();
        const role = editRole.value;

        if (!name) {
            showToast('Imię jest wymagane', 'error');
            editName.focus();
            return;
        }

        if (!email || !isValidEmail(email)) {
            showToast('Podaj prawidłowy adres email', 'error');
            editEmail.focus();
            return;
        }

        confirmEditBtn.disabled = true;
        confirmEditBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Zapisywanie...';

        try {
            const response = await fetch('./api/manage_users.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_user&user_id=${currentUserId}&name=${encodeURIComponent(name)}&surname=${encodeURIComponent(surname)}&email=${encodeURIComponent(email)}&role=${role}&csrf_token=${encodeURIComponent(CSRF_TOKEN)}`
            });

            const data = await response.json();

            if (data.success) {
                if (currentUserRow && data.user) {
                    const userNameSpan = currentUserRow.querySelector('.user-name span');
                    if (userNameSpan) {
                        userNameSpan.textContent = data.user.full_name;
                    }

                    const userAvatar = currentUserRow.querySelector('.user-avatar');
                    if (userAvatar) {
                        userAvatar.textContent = data.user.avatar_letter;
                    }

                    const emailCell = currentUserRow.querySelectorAll('td')[2];
                    if (emailCell) {
                        emailCell.textContent = data.user.email;
                    }

                    const roleBadge = currentUserRow.querySelector('.role-badge');
                    if (roleBadge) {
                        roleBadge.className = `role-badge ${data.user.role}`;
                        roleBadge.textContent = data.user.role_label;
                    }

                    const editBtn = currentUserRow.querySelector('.edit-user-btn');
                    if (editBtn) {
                        editBtn.dataset.userName = data.user.name;
                        editBtn.dataset.userSurname = data.user.surname;
                        editBtn.dataset.userEmail = data.user.email;
                        editBtn.dataset.currentRole = data.user.role;
                    }

                    currentUserRow.style.animation = 'highlightRow 1s ease';
                    setTimeout(() => {
                        currentUserRow.style.animation = '';
                    }, 1000);
                }

                showToast(data.message, 'success');
            } else {
                showToast(data.message || 'Błąd podczas aktualizacji', 'error');
            }
        } catch (error) {
            showToast('Wystąpił błąd podczas komunikacji z serwerem', 'error');
        } finally {
            closeModal(editModal);
            resetState();
            confirmEditBtn.disabled = false;
            confirmEditBtn.innerHTML = 'Zapisz zmiany';
        }
    });

    function openModal(modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }

    function resetState() {
        currentUserId = null;
        currentUserRow = null;
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    function updateUserCount() {
        const countElement = document.querySelector('.users-count strong');
        if (countElement) {
            const rows = document.querySelectorAll('.users-table tbody tr:not(.no-data)');
            countElement.textContent = rows.length;
        }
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

    [deleteModal, editModal].forEach(modal => {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) {
                closeModal(modal);
                resetState();
            }
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeModal(deleteModal);
            closeModal(editModal);
            resetState();
        }
    });
});
