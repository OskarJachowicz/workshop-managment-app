const PendingReservation = {
    STORAGE_KEY: 'pendingReservation',
    EXPIRY_TIME: 30 * 60 * 1000,

    save: function (data) {
        const pendingData = {
            ...data,
            createdAt: Date.now()
        };
        localStorage.setItem(this.STORAGE_KEY, JSON.stringify(pendingData));
        this.updateUI();
    },

    get: function () {
        const data = localStorage.getItem(this.STORAGE_KEY);
        if (!data) return null;

        const parsed = JSON.parse(data);

        if (Date.now() - parsed.createdAt > this.EXPIRY_TIME) {
            this.remove();
            return null;
        }

        return parsed;
    },

    remove: function () {
        localStorage.removeItem(this.STORAGE_KEY);
        sessionStorage.removeItem('reservationData');
        this.updateUI();
    },

    getRemainingTime: function () {
        const data = this.get();
        if (!data) return 0;

        const elapsed = Date.now() - data.createdAt;
        const remaining = this.EXPIRY_TIME - elapsed;
        return Math.max(0, remaining);
    },

    formatTime: function (ms) {
        const minutes = Math.floor(ms / 60000);
        const seconds = Math.floor((ms % 60000) / 1000);
        return `${minutes}:${seconds.toString().padStart(2, '0')}`;
    },

    updateUI: function () {
        const container = document.getElementById('pending-reservation-container');
        if (!container) return;

        const data = this.get();

        if (!data) {
            container.classList.remove('has-pending');
            container.innerHTML = '';
            return;
        }

        container.classList.add('has-pending');

        const remainingTime = this.getRemainingTime();
        const isLoggedIn = typeof IS_LOGGED_IN !== 'undefined' ? IS_LOGGED_IN : false;

        container.innerHTML = `
            <div class="pending-icon" title="Oczekująca rezerwacja">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
                    <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/>
                </svg>
            </div>
            <div class="pending-dropdown">
                <div class="pending-header">
                    <h4>Oczekująca rezerwacja</h4>
                </div>
                <div class="pending-details">
                    <div class="pending-detail-row">
                        <span class="label">Data:</span>
                        <span class="value">${data.booking_date}</span>
                    </div>
                    <div class="pending-detail-row">
                        <span class="label">Godzina:</span>
                        <span class="value">${data.booking_time}</span>
                    </div>
                    <div class="pending-detail-row">
                        <span class="label">Pojazd:</span>
                        <span class="value">${data.car_make} ${data.car_model}</span>
                    </div>
                    <div class="pending-detail-row">
                        <span class="label">Rejestracja:</span>
                        <span class="value">${data.license_plate}</span>
                    </div>
                </div>
                <div class="pending-timer">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="currentColor">
                        <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/>
                    </svg>
                    <span id="pending-timer-value">Wygasa za: ${this.formatTime(remainingTime)}</span>
                </div>
                <div class="pending-actions">
                    ${isLoggedIn ? `
                        <button class="pending-btn confirm" onclick="PendingReservation.confirm()">
                            Potwierdź rezerwację
                        </button>
                    ` : `
                        <button class="pending-btn login" onclick="PendingReservation.goToLogin()">
                            Zaloguj się aby potwierdzić
                        </button>
                    `}
                    <button class="pending-btn cancel" onclick="PendingReservation.remove()">
                        Anuluj
                    </button>
                </div>
            </div>
        `;

        this.startTimer();
    },

    timerInterval: null,
    startTimer: function () {
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
        }

        this.timerInterval = setInterval(() => {
            const remaining = this.getRemainingTime();
            const timerElement = document.getElementById('pending-timer-value');

            if (remaining <= 0) {
                clearInterval(this.timerInterval);
                this.remove();
                return;
            }

            if (timerElement) {
                timerElement.textContent = `Wygasa za: ${this.formatTime(remaining)}`;
            }
        }, 1000);
    },

    goToLogin: function () {
        window.location.href = 'login.php?redirect=reservation';
    },

    confirm: function () {
        const data = this.get();
        if (!data) {
            alert('Rezerwacja wygasła. Wypełnij formularz ponownie.');
            return;
        }

        if (typeof IS_LOGGED_IN === 'undefined' || !IS_LOGGED_IN) {
            this.goToLogin();
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', typeof CSRF_TOKEN !== 'undefined' ? CSRF_TOKEN : '');
        formData.append('booking_date', data.booking_date);
        formData.append('booking_time', data.booking_time);
        formData.append('car_make', data.car_make);
        formData.append('car_model', data.car_model);
        formData.append('license_plate', data.license_plate);
        formData.append('phone_number', data.phone_number);
        formData.append('problem_description', data.problem_description || '');

        const confirmBtn = document.querySelector('.pending-btn.confirm');
        if (confirmBtn) {
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Zapisywanie...';
        }

        fetch('api/process_booking.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    this.remove();
                    window.location.href = 'confirmation-screen.php?redirect=index';
                } else {
                    alert('Błąd: ' + (result.message || 'Nie udało się zapisać rezerwacji.'));
                    if (confirmBtn) {
                        confirmBtn.disabled = false;
                        confirmBtn.textContent = 'Potwierdź rezerwację';
                    }
                }
            })
            .catch(error => {
                alert('Wystąpił błąd podczas zapisywania rezerwacji. Spróbuj ponownie.');
                if (confirmBtn) {
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Potwierdź rezerwację';
                }
            });
    },

    init: function () {
        this.get();
        this.updateUI();
    }
};

document.addEventListener('DOMContentLoaded', function () {
    PendingReservation.init();
});
