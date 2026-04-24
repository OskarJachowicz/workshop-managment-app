<?php
session_start();
require_once 'db/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$bookings = [];
$query = "SELECT b.*, u.name as user_name, u.surname as user_surname, u.email as user_email 
          FROM bookings b 
          LEFT JOIN users u ON b.user_id = u.id 
          ORDER BY b.booking_date DESC, b.booking_time DESC";
$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $bookings[] = $row;
    }
}

$pendingCount = 0;
$pendingQuery = "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'";
$pendingResult = mysqli_query($conn, $pendingQuery);
if ($pendingResult) {
    $pendingRow = mysqli_fetch_assoc($pendingResult);
    $pendingCount = $pendingRow['count'];
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel admina - rezerwacje</title>

    <link rel="stylesheet" href="./css/admin-panel.css">
    <link rel="stylesheet" href="./css/admin-bookings.css">

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>    
</head>
<body>
   
<div class="admin-wrapper">
    <?php 
    $pending_bookings_count = $pendingCount;
    include 'components/sidebar.php'; 
    ?>
    
    <main class="main-content">
        <?php include 'components/top-bar.php' ?>
        
        <div class="content-container">
            <div class="bookings-header">
                <h1>Lista rezerwacji</h1>
                <p class="bookings-count">Łącznie: <strong><?php echo count($bookings); ?></strong> rezerwacji 
                    <?php if ($pendingCount > 0): ?>
                        <span class="pending-info">(<span class="pending-number"><?php echo $pendingCount; ?></span> oczekujących)</span>
                    <?php endif; ?>
                </p>
            </div>
            
            <div class="filters-bar card">
                <div class="filter-group">
                    <label for="statusFilter">Status:</label>
                    <select id="statusFilter" class="filter-select">
                        <option value="all">Wszystkie</option>
                        <option value="pending">Oczekujące</option>
                        <option value="confirmed">Potwierdzone</option>
                        <option value="completed">Zakończone</option>
                        <option value="canceled">Anulowane</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="dateFilter">Data:</label>
                    <input type="date" id="dateFilter" class="filter-input">
                </div>
                <button class="btn-clear-filters" id="clearFilters">
                    <i class="ph ph-x"></i> Wyczyść filtry
                </button>
            </div>

            <div class="bookings-table-wrapper card">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Klient</th>
                            <th>Data wizyty</th>
                            <th class="hide-on-mobile">Godzina</th>
                            <th class="hide-on-mobile">Pojazd</th>
                            <th class="hide-on-mobile">Nr rejestracyjny</th>
                            <th class="hide-on-mobile">Status</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($bookings)): ?>
                            <tr>
                                <td colspan="8" class="no-data">Brak rezerwacji w bazie danych</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $booking): ?>
                                <?php 
                                    $statusClass = $booking['status'] ?? 'pending';
                                    $statusLabels = [
                                        'pending' => 'Oczekuje',
                                        'confirmed' => 'Potwierdzona',
                                        'completed' => 'Zakończona',
                                        'canceled' => 'Anulowana'
                                    ];
                                    $statusLabel = $statusLabels[$statusClass] ?? 'Nieznany';
                                ?>
                                <tr data-status="<?php echo $statusClass; ?>" data-date="<?php echo $booking['booking_date']; ?>">
                                    <td><?php echo htmlspecialchars($booking['id']); ?></td>
                                    <td>
                                        <div class="client-info">
                                            <span class="client-name"><?php echo htmlspecialchars(($booking['user_name'] ?? '') . ' ' . ($booking['user_surname'] ?? '')); ?></span>
                                            <span class="client-phone"><?php echo htmlspecialchars($booking['phone_number'] ?? ''); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="date-display">
                                            <?php echo date('d.m.Y', strtotime($booking['booking_date'])); ?>
                                        </span>
                                    </td>
                                    <td class="hide-on-mobile">
                                        <span class="time-display">
                                            <?php echo date('H:i', strtotime($booking['booking_time'])); ?>
                                        </span>
                                    </td>
                                    <td class="hide-on-mobile">
                                        <span class="vehicle-info">
                                            <?php echo htmlspecialchars($booking['car_make'] . ' ' . $booking['car_model']); ?>
                                        </span>
                                    </td>
                                    <td class="hide-on-mobile">
                                        <span class="license-plate"><?php echo htmlspecialchars($booking['license_plate']); ?></span>
                                    </td>
                                    <td class="hide-on-mobile">
                                        <span class="status-badge <?php echo $statusClass; ?>">
                                            <?php echo $statusLabel; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-icon view-btn" 
                                                    title="Szczegóły"
                                                    data-booking-id="<?php echo $booking['id']; ?>"
                                                    data-client-name="<?php echo htmlspecialchars(($booking['user_name'] ?? '') . ' ' . ($booking['user_surname'] ?? '')); ?>"
                                                    data-client-email="<?php echo htmlspecialchars($booking['user_email'] ?? ''); ?>"
                                                    data-client-phone="<?php echo htmlspecialchars($booking['phone_number'] ?? ''); ?>"
                                                    data-date="<?php echo $booking['booking_date']; ?>"
                                                    data-time="<?php echo $booking['booking_time']; ?>"
                                                    data-car="<?php echo htmlspecialchars($booking['car_make'] . ' ' . $booking['car_model']); ?>"
                                                    data-plate="<?php echo htmlspecialchars($booking['license_plate']); ?>"
                                                    data-description="<?php echo htmlspecialchars($booking['problem_description'] ?? ''); ?>"
                                                    data-status="<?php echo $statusClass; ?>"
                                                    data-created="<?php echo $booking['created_at'] ?? ''; ?>">
                                                <i class="ph ph-eye"></i>
                                            </button>
                                            <button class="btn-icon status-btn" 
                                                    title="Zmień status"
                                                    data-booking-id="<?php echo $booking['id']; ?>"
                                                    data-current-status="<?php echo $statusClass; ?>">
                                                <i class="ph ph-pencil-simple"></i>
                                            </button>
                                            <?php if ($statusClass !== 'canceled'): ?>
                                            <button class="btn-icon delete cancel-btn" 
                                                    title="Anuluj rezerwację"
                                                    data-booking-id="<?php echo $booking['id']; ?>">
                                                <i class="ph ph-x"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="detailsModal" class="modal-overlay">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <i class="ph ph-calendar-check modal-icon"></i>
            <h2>Szczegóły rezerwacji #<span id="detailsBookingId"></span></h2>
        </div>
        <div class="details-grid">
            <div class="detail-section">
                <h3><i class="ph ph-user"></i> Klient</h3>
                <p><strong>Imię i nazwisko:</strong> <span id="detailsClientName"></span></p>
                <p><strong>Email:</strong> <span id="detailsClientEmail"></span></p>
                <p><strong>Telefon:</strong> <span id="detailsClientPhone"></span></p>
            </div>
            <div class="detail-section">
                <h3><i class="ph ph-calendar"></i> Termin</h3>
                <p><strong>Data:</strong> <span id="detailsDate"></span></p>
                <p><strong>Godzina:</strong> <span id="detailsTime"></span></p>
                <p><strong>Status:</strong> <span id="detailsStatus" class="status-badge"></span></p>
            </div>
            <div class="detail-section">
                <h3><i class="ph ph-car"></i> Pojazd</h3>
                <p><strong>Marka i model:</strong> <span id="detailsCar"></span></p>
                <p><strong>Nr rejestracyjny:</strong> <span id="detailsPlate"></span></p>
            </div>
            <div class="detail-section full-width">
                <h3><i class="ph ph-note"></i> Opis problemu</h3>
                <p id="detailsDescription" class="description-text"></p>
            </div>
            <div class="detail-section full-width">
                <p class="created-info"><strong>Utworzono:</strong> <span id="detailsCreated"></span></p>
            </div>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary" id="closeDetailsBtn">Zamknij</button>
        </div>
    </div>
</div>

<div id="statusModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <i class="ph ph-arrows-clockwise modal-icon"></i>
            <h2>Zmień status rezerwacji</h2>
        </div>
        <div class="status-select-wrapper">
            <label for="newStatus">Wybierz nowy status:</label>
            <select id="newStatus" class="status-select">
                <option value="pending">Oczekuje</option>
                <option value="confirmed">Potwierdzona</option>
                <option value="completed">Zakończona</option>
                <option value="canceled">Anulowana</option>
            </select>
        </div>
        <div class="modal-actions">
            <button class="btn btn-secondary" id="cancelStatusBtn">Anuluj</button>
            <button class="btn btn-primary" id="confirmStatusBtn">Zapisz</button>
        </div>
    </div>
</div>

<div id="cancelModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <i class="ph ph-warning-circle modal-icon warning"></i>
            <h2>Anuluj rezerwację</h2>
        </div>
        <p class="modal-message">Czy na pewno chcesz anulować tę rezerwację?</p>
        <div class="modal-actions">
            <button class="btn btn-secondary" id="cancelCancelBtn">Nie</button>
            <button class="btn btn-danger" id="confirmCancelBtn">Tak, anuluj</button>
        </div>
    </div>
</div>

<div id="toastContainer" class="toast-container"></div>

<script>
    const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>';
</script>
<script src="./js/admin-sidebar.js"></script>
<script src="./js/admin-bookings.js"></script>
</body>
</html>