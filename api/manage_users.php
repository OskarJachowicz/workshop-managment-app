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
$userId = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;

if ($userId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowy identyfikator użytkownika']);
    exit;
}

switch ($action) {
    case 'delete':
        deleteUser($conn, $userId);
        break;
    
    case 'change_role':
        $newRole = $_POST['new_role'] ?? '';
        changeUserRole($conn, $userId, $newRole);
        break;
    
    case 'update_user':
        $name = $_POST['name'] ?? '';
        $surname = $_POST['surname'] ?? '';
        $email = $_POST['email'] ?? '';
        $role = $_POST['role'] ?? 'user';
        updateUser($conn, $userId, $name, $surname, $email, $role);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Nieznana akcja']);
        break;
}

function deleteUser($conn, $userId) {
    $checkQuery = "SELECT id, role FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Użytkownik nie istnieje']);
        return;
    }
    
    $deleteQuery = "DELETE FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $deleteQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    
    if (mysqli_stmt_execute($stmt)) {
        echo json_encode([
            'success' => true, 
            'message' => 'Użytkownik został pomyślnie usunięty'
        ]);
    } else {
        error_log('Błąd usuwania użytkownika: ' . mysqli_error($conn));
        echo json_encode([
            'success' => false, 
            'message' => 'Błąd podczas usuwania użytkownika'
        ]);
    }
}

function changeUserRole($conn, $userId, $newRole) {
    
    $allowedRoles = ['user', 'admin'];
    if (!in_array($newRole, $allowedRoles)) {
        echo json_encode(['success' => false, 'message' => 'Nieprawidłowa rola']);
        return;
    }
    
    
    $checkQuery = "SELECT id FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Użytkownik nie istnieje']);
        return;
    }
    
    $updateQuery = "UPDATE users SET role = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "si", $newRole, $userId);
    
    if (mysqli_stmt_execute($stmt)) {
        $roleLabel = $newRole === 'admin' ? 'Administrator' : 'Użytkownik';
        echo json_encode([
            'success' => true, 
            'message' => 'Rola została zmieniona na: ' . $roleLabel,
            'new_role' => $newRole,
            'role_label' => $roleLabel
        ]);
    } else {
        error_log('Błąd zmiany roli: ' . mysqli_error($conn));
        echo json_encode([
            'success' => false, 
            'message' => 'Błąd podczas zmiany roli'
        ]);
    }
}

function updateUser($conn, $userId, $name, $surname, $email, $role) {
    
    $name = trim(htmlspecialchars($name, ENT_QUOTES, 'UTF-8'));
    $surname = trim(htmlspecialchars($surname, ENT_QUOTES, 'UTF-8'));
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    
    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Imię jest wymagane']);
        return;
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Podaj prawidłowy adres email']);
        return;
    }
    
    $allowedRoles = ['user', 'admin'];
    if (!in_array($role, $allowedRoles)) {
        $role = 'user';
    }
    
    $checkQuery = "SELECT id FROM users WHERE id = ?";
    $stmt = mysqli_prepare($conn, $checkQuery);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) === 0) {
        echo json_encode(['success' => false, 'message' => 'Użytkownik nie istnieje']);
        return;
    }
    
    $emailCheckQuery = "SELECT id FROM users WHERE email = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $emailCheckQuery);
    mysqli_stmt_bind_param($stmt, "si", $email, $userId);
    mysqli_stmt_execute($stmt);
    $emailResult = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($emailResult) > 0) {
        echo json_encode(['success' => false, 'message' => 'Ten adres email jest już używany przez innego użytkownika']);
        return;
    }
    
    $updateQuery = "UPDATE users SET name = ?, surname = ?, email = ?, role = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $updateQuery);
    mysqli_stmt_bind_param($stmt, "ssssi", $name, $surname, $email, $role, $userId);
    
    if (mysqli_stmt_execute($stmt)) {
        $roleLabel = $role === 'admin' ? 'Administrator' : 'Użytkownik';
        echo json_encode([
            'success' => true, 
            'message' => 'Dane użytkownika zostały zaktualizowane',
            'user' => [
                'name' => htmlspecialchars($name, ENT_QUOTES, 'UTF-8'),
                'surname' => htmlspecialchars($surname, ENT_QUOTES, 'UTF-8'),
                'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
                'role' => $role,
                'role_label' => $roleLabel,
                'full_name' => htmlspecialchars($name . ' ' . $surname, ENT_QUOTES, 'UTF-8'),
                'avatar_letter' => strtoupper(substr($name, 0, 1))
            ]
        ]);
    } else {
        error_log('Błąd aktualizacji użytkownika: ' . mysqli_error($conn));
        echo json_encode([
            'success' => false, 
            'message' => 'Błąd podczas aktualizacji danych'
        ]);
    }
}
?>
