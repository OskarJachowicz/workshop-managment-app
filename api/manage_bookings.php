<?php
session_start();
require_once '../db/database.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Brak uprawnień']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowa metoda żądania']);
    exit;
}

if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowy token bezpieczeństwa']);
    exit;
}

$action = $_POST['action'] ?? '';
$bookingId = isset($_POST['booking_id']) ? intval($_POST['booking_id']) : 0;

if ($bookingId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowy identyfikator rezerwacji']);
    exit;
}

switch ($action) {
    case 'change_status':
        $newStatus = $_POST['new_status'] ?? '';
        changeBookingStatus($conn, $bookingId, $newStatus);
        break;
    
    case 'cancel':
        cancelBooking($conn, $bookingId);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Nieznana akcja']);
        break;
}

function changeBookingStatus($conn, $bookingId, $newStatus) {

    $allowedStatuses = ['pending', 'confirmed', 'completed', 'canceled'];
    if (!in_array($newStatus, $allowedStatuses)) {
        echo json_encode(['success' => false, 'message' => 'Nieprawidłowy status']);
        return;
    }
    
    $checkQuery = "SELECT id, status FROM bookings WHERE id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $bookingId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Rezerwacja nie istnieje']);
        return;
    }
    
    $updateQuery = "UPDATE bookings SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $bookingId);
    
    if (mysqli_stmt_execute($stmt)) {
        $statusLabels = [
            'pending' => 'Oczekuje',
            'confirmed' => 'Potwierdzona',
            'completed' => 'Zakończona',
            'canceled' => 'Anulowana'
        ];
        
        $pendingCount = getPendingCount($conn);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Status rezerwacji został zmieniony na: ' . $statusLabels[$newStatus],
            'new_status' => $newStatus,
            'status_label' => $statusLabels[$newStatus],
            'pending_count' => $pendingCount
        ]);
    } else {
        error_log('Błąd zmiany statusu rezerwacji: ' . mysqli_error($conn));
        echo json_encode([
            'success' => false, 
            'message' => 'Błąd podczas zmiany statusu'
        ]);
    }
}

function cancelBooking($conn, $bookingId) {
    $checkQuery = "SELECT id, status FROM bookings WHERE id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $bookingId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $booking = mysqli_fetch_assoc($result);
    
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Rezerwacja nie istnieje']);
        return;
    }
    
    if ($booking['status'] === 'canceled') {
        echo json_encode(['success' => false, 'message' => 'Rezerwacja jest już anulowana']);
        return;
    }
    
    $updateQuery = "UPDATE bookings SET status = 'canceled' WHERE id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "i", $bookingId);
    
    if (mysqli_stmt_execute($stmt)) {
        $pendingCount = getPendingCount($conn);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Rezerwacja została anulowana',
            'pending_count' => $pendingCount
        ]);
    } else {
        error_log('Błąd anulowania rezerwacji: ' . mysqli_error($conn));
        echo json_encode([
            'success' => false, 
            'message' => 'Błąd podczas anulowania rezerwacji'
        ]);
    }
}

function getPendingCount($conn) {
    $query = "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'";
    $result = mysqli_query($conn, $query);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return intval($row['count']);
    }
    return 0;
}
?>
