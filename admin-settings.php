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

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = 'Błąd bezpieczeństwa. Spróbuj ponownie.';
    } else {
        $start_hour = filter_input(INPUT_POST, 'start_hour', FILTER_SANITIZE_SPECIAL_CHARS);
        $end_hour = filter_input(INPUT_POST, 'end_hour', FILTER_SANITIZE_SPECIAL_CHARS);
        $slot_duration = filter_input(INPUT_POST, 'slot_duration_minutes', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 15, 'max_range' => 240]
        ]);
        $phone_number = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_SPECIAL_CHARS);
        $email_adress = filter_input(INPUT_POST, 'email_adress', FILTER_VALIDATE_EMAIL);
        
        $settings_to_update = [
            'start_hour' => $start_hour ?: '',
            'end_hour' => $end_hour ?: '',
            'slot_duration_minutes' => $slot_duration ?: '',
            'phone_number' => $phone_number ?: '',
            'email_adress' => $email_adress ?: $_POST['email_adress'] ?? ''
        ];

    $all_success = true;
    foreach ($settings_to_update as $key => $value) {
        if ($value !== '') {
            $check_query = "SELECT setting_key FROM shop_settings WHERE setting_key = ?";
            $check_stmt = mysqli_prepare($conn, $check_query);
            mysqli_stmt_bind_param($check_stmt, 's', $key);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {
                
                $update_query = "UPDATE shop_settings SET setting_value = ? WHERE setting_key = ?";
                $stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($stmt, 'ss', $value, $key);
            } else {
                
                $insert_query = "INSERT INTO shop_settings (setting_key, setting_value) VALUES (?, ?)";
                $stmt = mysqli_prepare($conn, $insert_query);
                mysqli_stmt_bind_param($stmt, 'ss', $key, $value);
            }

            if (!mysqli_stmt_execute($stmt)) {
                $all_success = false;
            }
        }
    }

    if ($all_success) {
        $success_message = 'Ustawienia zostały zapisane pomyślnie!';
    } else {
        $error_message = 'Wystąpił błąd podczas zapisywania ustawień.';
    }
    }
}

$settings = [];
$query = "SELECT setting_key, setting_value FROM shop_settings";
$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel admina - ustawienia</title>
    <link rel="stylesheet" href="./css/admin-panel.css">
    <link rel="stylesheet" href="./css/admin-settings.css">

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<div class="admin-wrapper">
    <?php include 'components/sidebar.php' ?>

    <main class="main-content">
        <?php include 'components/top-bar.php' ?>

        <div class="content-container">
            <div class="settings-header">
                <h1>Ustawienia warsztatu</h1>
                <p>Zarządzaj konfiguracją systemu rezerwacji</p>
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
                <div class="settings-card card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="ph ph-clock"></i>
                        </div>
                        <h2>Godziny pracy</h2>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_hour">Godzina otwarcia</label>
                                <input type="time" id="start_hour" name="start_hour" 
                                       value="<?php echo htmlspecialchars($settings['start_hour'] ?? '09:00'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="end_hour">Godzina zamknięcia</label>
                                <input type="time" id="end_hour" name="end_hour" 
                                       value="<?php echo htmlspecialchars($settings['end_hour'] ?? '17:00'); ?>">
                            </div>
                            <div class="form-group">
                                <label for="slot_duration_minutes">Czas slotu (minuty)</label>
                                <input type="number" id="slot_duration_minutes" name="slot_duration_minutes" 
                                       min="15" max="240" step="15"
                                       value="<?php echo htmlspecialchars($settings['slot_duration_minutes'] ?? '60'); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settings-card card">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="ph ph-phone"></i>
                        </div>
                        <h2>Dane kontaktowe</h2>
                    </div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone_number">Numer telefonu</label>
                                <input type="tel" id="phone_number" name="phone_number" 
                                       placeholder="np. +48 123 456 789"
                                       value="<?php echo htmlspecialchars($settings['phone_number'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <label for="email_adress">Adres email</label>
                                <input type="email" id="email_adress" name="email_adress" 
                                       placeholder="np. kontakt@autoserwis.pl"
                                       value="<?php echo htmlspecialchars($settings['email_adress'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="save_settings" class="btn-primary">
                        <i class="ph ph-floppy-disk"></i>
                        Zapisz ustawienia
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script src="./js/admin-sidebar.js"></script>
</body>
</html>