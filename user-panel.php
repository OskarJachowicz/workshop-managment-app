<?php
session_start();
require_once 'db/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Pobierz wizyty użytkownika
$query = "SELECT * FROM bookings WHERE user_id = ? ORDER BY booking_date DESC, booking_time DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$bookings = [];
while ($row = mysqli_fetch_assoc($result)) {
    $bookings[] = $row;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel użytkownika - Moje wizyty</title>
    <link rel="stylesheet" href="./css/user-panel.css">

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<div class="admin-wrapper">
    <?php include 'components/user-sidebar.php' ?>

    <main class="main-content">
        <?php include 'components/user-top-bar.php' ?>

        <div class="content-container">
            <div class="page-header">
                <h1>Moje wizyty</h1>
                <p>Przeglądaj historię swoich wizyt w warsztacie</p>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Lista wizyt</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($bookings)): ?>
                        <div class="empty-state">
                            <i class="ph ph-calendar-x"></i>
                            <p>Nie masz jeszcze żadnych wizyt.</p>
                            <a href="reservation.php" class="btn-primary">Umów wizytę</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="bookings-table">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Godzina</th>
                                        <th>Pojazd</th>
                                        <th>Status</th>
                                        <th>Akcje</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td><?php echo date('d.m.Y', strtotime($booking['booking_date'])); ?></td>
                                            <td><?php echo date('H:i', strtotime($booking['booking_time'])); ?></td>
                                            <td>
                                                <?php 
                                                    $vehicle = trim(($booking['car_make'] ?? '') . ' ' . ($booking['car_model'] ?? ''));
                                                    echo htmlspecialchars($vehicle ?: 'Brak danych');
                                                ?>
                                            </td>
                                            <td>
                                                <?php
                                                    $statusClass = '';
                                                    $statusText = '';
                                                    switch ($booking['status']) {
                                                        case 'pending':
                                                            $statusClass = 'pending';
                                                            $statusText = 'Oczekująca';
                                                            break;
                                                        case 'confirmed':
                                                            $statusClass = 'confirmed';
                                                            $statusText = 'Potwierdzona';
                                                            break;
                                                        case 'completed':
                                                            $statusClass = 'completed';
                                                            $statusText = 'Zakończona';
                                                            break;
                                                        case 'canceled':
                                                            $statusClass = 'canceled';
                                                            $statusText = 'Anulowana';
                                                            break;
                                                        default:
                                                            $statusClass = 'pending';
                                                            $statusText = 'Nieznany';
                                                    }
                                                ?>
                                                <span class="status-badge <?php echo $statusClass; ?>">
                                                    <?php echo $statusText; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button class="btn-icon" onclick="showDetails(<?php echo $booking['id']; ?>)" title="Szczegóły">
                                                    <i class="ph ph-eye"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<div class="modal-overlay" id="detailsModal">
    <div class="modal">
        <div class="modal-header">
            <h3>Szczegóły wizyty</h3>
            <button class="close-btn" onclick="closeModal()">
                <i class="ph ph-x"></i>
            </button>
        </div>
        <div class="modal-body" id="modalContent">
        </div>
    </div>
</div>

<script>
const bookings = <?php echo json_encode($bookings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

// Funkcja do escapowania HTML w celu ochrony przed XSS
function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showDetails(bookingId) {
    const booking = bookings.find(b => b.id == bookingId);
    if (!booking) return;

    const statusTexts = {
        'pending': 'Oczekująca',
        'confirmed': 'Potwierdzona',
        'completed': 'Zakończona',
        'canceled': 'Anulowana'
    };

    const content = `
        <div class="detail-row">
            <span class="detail-label">Data wizyty:</span>
            <span class="detail-value">${new Date(booking.booking_date).toLocaleDateString('pl-PL')}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Godzina:</span>
            <span class="detail-value">${booking.booking_time.substring(0, 5)}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Pojazd:</span>
            <span class="detail-value">${escapeHtml((booking.car_make || '') + ' ' + (booking.car_model || '')) || 'Brak danych'}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Nr rejestracyjny:</span>
            <span class="detail-value">${escapeHtml(booking.license_plate) || 'Brak danych'}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Telefon:</span>
            <span class="detail-value">${escapeHtml(booking.phone_number) || 'Brak danych'}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Status:</span>
            <span class="detail-value status-badge ${booking.status}">${statusTexts[booking.status] || 'Nieznany'}</span>
        </div>
        ${booking.problem_description ? `
        <div class="detail-row">
            <span class="detail-label">Opis problemu:</span>
            <span class="detail-value">${escapeHtml(booking.problem_description)}</span>
        </div>
        ` : ''}
    `;

    document.getElementById('modalContent').innerHTML = content;
    document.getElementById('detailsModal').classList.add('active');
}

function closeModal() {
    document.getElementById('detailsModal').classList.remove('active');
}

document.getElementById('detailsModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>
<script src="js/admin-sidebar.js"></script>

</body>
</html>
