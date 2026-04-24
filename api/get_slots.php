<?php

require '../db/database.php';
header('Content-Type: application/json');

$date = $_GET['date'] ?? null;

if (!$date) {
    echo json_encode([]);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['error' => 'Nieprawidłowy format daty']);
    exit;
}

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    echo json_encode(['error' => 'Nieprawidłowa data']);
    exit;
}

$today = new DateTime('today');
if ($dateObj < $today) {
    echo json_encode([]);
    exit;
}

try {
    $sqlSettings = "SELECT setting_key, setting_value FROM shop_settings";
    $resultSettings = mysqli_query($conn, $sqlSettings);
    
    $settings = [];
    while ($row = mysqli_fetch_assoc($resultSettings)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $startHour = isset($settings['start_hour']) ? (int)substr($settings['start_hour'], 0, 2) : 9;
    $endHour = isset($settings['end_hour']) ? (int)substr($settings['end_hour'], 0, 2) : 17;
    $slotDuration = isset($settings['slot_duration_minutes']) ? (int)$settings['slot_duration_minutes'] : 60;

    $sqlBookings = "SELECT booking_time FROM bookings WHERE booking_date = ? AND status != 'canceled'";
    $stmt = mysqli_prepare($conn, $sqlBookings);
    mysqli_stmt_bind_param($stmt, "s", $date);
    mysqli_stmt_execute($stmt);
    
    $resultBookings = mysqli_stmt_get_result($stmt);
    $bookedTimes = [];
    while ($row = mysqli_fetch_assoc($resultBookings)) {
    
        $bookedTimes[] = substr($row['booking_time'], 0, 5);
    }

    $availableSlots = [];
    $currentTime = new DateTime("$date $startHour:00:00");
    $endTime = new DateTime("$date $endHour:00:00");
    $now = new DateTime(); 

    while ($currentTime < $endTime) {
        if ($currentTime > $now) {
            $displayTime = $currentTime->format('H:i');
            
            if (!in_array($displayTime, $bookedTimes)) {
                $availableSlots[] = $displayTime;
            }
        }
        $currentTime->modify("+$slotDuration minutes");
    }

    echo json_encode($availableSlots);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => "Błąd serwera: " . $e->getMessage()]);
}
?>