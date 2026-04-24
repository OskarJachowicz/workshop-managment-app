document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('booking-date');
    const timeSlotsContainer = document.querySelector('.time-slots-grid');
    let selectedSlot = null;

    const today = new Date();
    const tomorrow = new Date(today);
    tomorrow.setDate(tomorrow.getDate() + 1);
    dateInput.min = tomorrow.toISOString().split('T')[0];

    dateInput.value = tomorrow.toISOString().split('T')[0];

    restoreSavedData();

    loadAvailableSlots(dateInput.value);

    dateInput.addEventListener('change', function () {
        const selectedDate = this.value;
        if (selectedDate) {
            loadAvailableSlots(selectedDate);
        }
    });

    function restoreSavedData() {
        const savedData = sessionStorage.getItem('reservationData');
        if (savedData) {
            const data = JSON.parse(savedData);

            if (data.booking_date) {
                dateInput.value = data.booking_date;
            }

            const formInputs = document.querySelectorAll('.details-form-grid input, .details-form-grid textarea');
            if (formInputs[0]) formInputs[0].value = data.car_make || '';
            if (formInputs[1]) formInputs[1].value = data.car_model || '';
            if (formInputs[2]) formInputs[2].value = data.license_plate || '';
            if (formInputs[3]) formInputs[3].value = data.phone_number || '';
            if (formInputs[4]) formInputs[4].value = data.problem_description || '';

            if (data.booking_time) {
                selectedSlot = data.booking_time;
            }
        }
    }

    function loadAvailableSlots(date) {
        timeSlotsContainer.innerHTML = '<p style="text-align: center; color: #888;">Ładowanie dostępnych terminów...</p>';

        fetch(`api/get_slots.php?date=${date}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Błąd pobierania danych');
                }
                return response.json();
            })
            .then(slots => {
                displaySlots(slots);
            })
            .catch(error => {
                timeSlotsContainer.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #ff0000;">Błąd ładowania terminów. Spróbuj ponownie.</p>';
            });
    }

    function displaySlots(slots) {
        timeSlotsContainer.innerHTML = '';

        if (slots.length === 0) {
            timeSlotsContainer.innerHTML = '<p style="grid-column: 1 / -1; text-align: center; color: #888;">Brak dostępnych terminów w tym dniu.</p>';
            return;
        }

        slots.forEach(timeSlot => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'slot-btn';
            button.textContent = timeSlot;
            button.dataset.time = timeSlot;

            if (selectedSlot === timeSlot) {
                button.classList.add('selected');
            }

            button.addEventListener('click', function () {
                const previousSelected = timeSlotsContainer.querySelector('.slot-btn.selected');
                if (previousSelected) {
                    previousSelected.classList.remove('selected');
                }

                this.classList.add('selected');
                selectedSlot = this.dataset.time;
            });

            timeSlotsContainer.appendChild(button);
        });
    }

    const confirmBtn = document.querySelector('.confirm-btn');
    const form = document.querySelector('.details-form-grid');

    confirmBtn.addEventListener('click', function (e) {
        e.preventDefault();

        if (!selectedSlot) {
            alert('Proszę wybrać godzinę wizyty.');
            return;
        }

        const formInputs = form.querySelectorAll('input, textarea');
        let isValid = true;

        formInputs.forEach(input => {
            if (input.hasAttribute('required') && !input.value.trim()) {
                isValid = false;
                input.style.borderColor = '#fc1212';
            } else {
                input.style.borderColor = 'transparent';
            }
        });

        if (!isValid) {
            return;
        }

        const reservationData = {
            booking_date: dateInput.value,
            booking_time: selectedSlot,
            car_make: formInputs[0].value,
            car_model: formInputs[1].value,
            license_plate: formInputs[2].value,
            phone_number: formInputs[3].value,
            problem_description: formInputs[4].value
        };

        sessionStorage.setItem('reservationData', JSON.stringify(reservationData));

        if (!IS_LOGGED_IN) {
            if (typeof PendingReservation !== 'undefined') {
                PendingReservation.save(reservationData);
            }

            showLoginRequiredMessage();
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('booking_date', reservationData.booking_date);
        formData.append('booking_time', reservationData.booking_time);
        formData.append('car_make', reservationData.car_make);
        formData.append('car_model', reservationData.car_model);
        formData.append('license_plate', reservationData.license_plate);
        formData.append('phone_number', reservationData.phone_number);
        formData.append('problem_description', reservationData.problem_description);

        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Zapisywanie...';

        fetch('api/process_booking.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    sessionStorage.removeItem('reservationData');
                    window.location.href = 'confirmation-screen.php?redirect=index';
                } else {
                    alert('Błąd: ' + (data.message || 'Nie udało się zapisać rezerwacji.'));
                    confirmBtn.disabled = false;
                    confirmBtn.textContent = 'Potwierdź rezerwację';
                }
            })
            .catch(error => {
                alert('Wystąpił błąd podczas zapisywania rezerwacji. Spróbuj ponownie.');
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Potwierdź rezerwację';
            });
    });
});

function showLoginRequiredMessage() {
    const existingMessage = document.querySelector('.login-required-message');
    if (existingMessage) {
        existingMessage.remove();
    }

    const messageDiv = document.createElement('div');
    messageDiv.className = 'login-required-message';
    messageDiv.innerHTML = `
        <div class="login-message-content">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
            </svg>
            <span>Zaloguj się aby potwierdzić rezerwację</span>
            <button class="close-message-btn" onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;

    const confirmBtn = document.querySelector('.confirm-btn');
    if (confirmBtn) {
        confirmBtn.parentElement.insertBefore(messageDiv, confirmBtn);
    }

    setTimeout(() => {
        if (messageDiv.parentElement) {
            messageDiv.remove();
        }
    }, 10000);
}