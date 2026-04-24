<?php
session_start();
require_once 'db/database.php';

// Sprawdź czy użytkownik jest zalogowany
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Generuj token CSRF jeśli nie istnieje
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Pobierz aktualne dane użytkownika
$query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Obsługa zapisu danych
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_data'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = 'Błąd bezpieczeństwa. Spróbuj ponownie.';
    } else {
        $name = trim(filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS) ?? '');
        $surname = trim(filter_input(INPUT_POST, 'surname', FILTER_SANITIZE_SPECIAL_CHARS) ?? '');
        $email = trim($_POST['email'] ?? '');
    
    // Walidacja
    if (empty($name) || empty($surname) || empty($email)) {
        $error_message = 'Imię, nazwisko i email są wymagane.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Podaj poprawny adres email.';
    } else {
        $check_query = "SELECT id FROM users WHERE email = ? AND id != ?";
        $check_stmt = mysqli_prepare($conn, $check_query);
        mysqli_stmt_bind_param($check_stmt, 'si', $email, $user_id);
        mysqli_stmt_execute($check_stmt);
        mysqli_stmt_store_result($check_stmt);
        
        if (mysqli_stmt_num_rows($check_stmt) > 0) {
            $error_message = 'Ten adres email jest już używany przez innego użytkownika.';
        } else {
            $update_query = "UPDATE users SET name = ?, surname = ?, email = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'sssi', $name, $surname, $email, $user_id);
            
            if (mysqli_stmt_execute($update_stmt)) {
                $success_message = 'Dane zostały zaktualizowane pomyślnie!';
                $_SESSION['user_name'] = $name;
                
                $user['name'] = $name;
                $user['surname'] = $surname;
                $user['email'] = $email;
            } else {
                $error_message = 'Wystąpił błąd podczas zapisywania danych.';
            }
        }
    }
    }
}

// Obsługa zmiany hasła
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = 'Błąd bezpieczeństwa. Spróbuj ponownie.';
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = 'Wszystkie pola hasła są wymagane.';
    } elseif ($new_password !== $confirm_password) {
        $error_message = 'Nowe hasła nie są identyczne.';
    } elseif (strlen($new_password) < 6) {
        $error_message = 'Nowe hasło musi mieć minimum 6 znaków.';
    } elseif (!password_verify($current_password, $user['password'])) {
        $error_message = 'Aktualne hasło jest nieprawidłowe.';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($update_stmt, 'si', $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $success_message = 'Hasło zostało zmienione pomyślnie!';
        } else {
            $error_message = 'Wystąpił błąd podczas zmiany hasła.';
        }
    }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel użytkownika - Moje dane</title>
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
                <h1>Moje dane</h1>
                <p>Zarządzaj swoimi danymi osobowymi</p>
            </div>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="ph ph-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="ph ph-warning-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="ph ph-user"></i>
                        </div>
                        <h2>Dane osobowe</h2>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="name">Imię</label>
                                <input type="text" id="name" name="name" required
                                       value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="surname">Nazwisko</label>
                                <input type="text" id="surname" name="surname" required
                                       value="<?php echo htmlspecialchars($user['surname'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="email">Adres email</label>
                                <input type="email" id="email" name="email" required
                                       value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" name="save_data" class="btn-primary">
                            <i class="ph ph-floppy-disk"></i>
                            Zapisz zmiany
                        </button>
                    </div>
                </div>
            </form>

            <form method="POST" class="settings-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <div class="card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="ph ph-lock"></i>
                        </div>
                        <h2>Zmiana hasła</h2>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="current_password">Aktualne hasło</label>
                                <input type="password" id="current_password" name="current_password">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password">Nowe hasło</label>
                                <input type="password" id="new_password" name="new_password">
                            </div>
                            <div class="form-group">
                                <label for="confirm_password">Potwierdź nowe hasło</label>
                                <input type="password" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" name="change_password" class="btn-primary">
                            <i class="ph ph-key"></i>
                            Zmień hasło
                        </button>
                    </div>
                </div>
            </form>

        </div>
    </main>
</div>

<script src="js/admin-sidebar.js"></script>

</body>
</html>
