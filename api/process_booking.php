<?php

session_start();
require '../db/database.php';
header('Content-Type: application/json');

if (!isset($_SESSION["user_id"])) {
    echo json_encode(['success' => false, 'message' => 'Musisz być zalogowany.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowa metoda żądania.']);
    exit();
}

if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    echo json_encode(['success' => false, 'message' => 'Błąd bezpieczeństwa (CSRF). Odśwież stronę.']);
    exit();
}

try {
    $user_id = $_SESSION["user_id"];
    
    $booking_date = $_POST['booking_date'] ?? null;
    $booking_time = $_POST['booking_time'] ?? null;
    $car_make = $_POST['car_make'] ?? null;
    $car_model = $_POST['car_model'] ?? null;
    $license_plate = $_POST['license_plate'] ?? null;
    $phone_number = $_POST['phone_number'] ?? null;
    $problem_description = $_POST['problem_description'] ?? null;

    if (!$booking_date || !$booking_time || !$car_make || !$car_model || !$license_plate || !$phone_number) {
        echo json_encode(['success' => false, 'message' => 'Wszystkie pola są wymagane.']);
        exit();
    }

    $car_make = htmlspecialchars($car_make, ENT_QUOTES, 'UTF-8');
    $car_model = htmlspecialchars($car_model, ENT_QUOTES, 'UTF-8');
    $license_plate = htmlspecialchars($license_plate, ENT_QUOTES, 'UTF-8');
    $phone_number = htmlspecialchars($phone_number, ENT_QUOTES, 'UTF-8');
    $problem_description = htmlspecialchars($problem_description, ENT_QUOTES, 'UTF-8');

    $booking_time_formatted = $booking_time . ':00';

    $checkSql = "SELECT id FROM bookings WHERE booking_date = ? AND booking_time = ? AND status != 'canceled'";
    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "ss", $booking_date, $booking_time_formatted);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if (mysqli_num_rows($checkResult) > 0) {
        echo json_encode(['success' => false, 'message' => 'Ten termin został już zarezerwowany. Wybierz inny.']);
        exit();
    }

    $insertSql = "INSERT INTO bookings (user_id, booking_date, booking_time, car_make, car_model, license_plate, phone_number, problem_description, status, created_at) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    $insertStmt = mysqli_prepare($conn, $insertSql);
    mysqli_stmt_bind_param($insertStmt, "isssssss", 
        $user_id, 
        $booking_date, 
        $booking_time_formatted, 
        $car_make, 
        $car_model, 
        $license_plate, 
        $phone_number, 
        $problem_description
    );

    if (mysqli_stmt_execute($insertStmt)) {
        $booking_id = mysqli_insert_id($conn);
        echo json_encode([
            'success' => true, 
            'booking_id' => $booking_id,
            'message' => 'Rezerwacja została zapisana.'
        ]);
    } else {
        error_log("Błąd SQL: " . mysqli_error($conn)); 
        throw new Exception('Wystąpił błąd podczas zapisywania rezerwacji.');
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>