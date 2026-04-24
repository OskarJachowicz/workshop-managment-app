<?php
session_start();

$allowed_redirects = ['index', 'login'];
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

if (!in_array($redirect, $allowed_redirects)) {
    header("Location: index.php");
    exit();
}

if ($redirect === 'index' && !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ekran potwierdzenia</title>
    <link rel="stylesheet" href="scss/confirmation-screen.scss">
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="confirmation-container">
        <div class="animation-wrapper">
            <div class="spinner"></div>
            <div class="checkmark">
                <svg viewBox="0 0 52 52">
                    <circle class="checkmark-circle" cx="26" cy="26" r="25" fill="none"/>
                    <path class="checkmark-check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                </svg>
            </div>
        </div>
    </div>
    
    <script>
        const redirectTo = '<?php echo htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8'); ?>';
        
        setTimeout(() => {
            document.querySelector('.spinner').style.display = 'none';
            document.querySelector('.checkmark').style.display = 'block';
            
            setTimeout(() => {
                if (redirectTo === 'index') {
                    window.location.href = 'index.php';
                } else if (redirectTo === 'login') {
                    window.location.href = 'login.php';
                }
            }, 500);
        }, 1000);
    </script>
</body>
</html>