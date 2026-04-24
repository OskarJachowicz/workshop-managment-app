<?php
    session_start();
    include("db/database.php");

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); 
    }

    if(isset($_SESSION["user_id"])){
        $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index';
        if ($redirect === 'reservation') {
            header("Location: reservation.php");
        } else {
            header("Location: index.php");
        }
        exit();
    }

    $login_error = "";

    if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["login"])){

        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
            die("Błąd weryfikacji żądania (CSRF). Spróbuj odświeżyć stronę.");
        }

        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL);
        $email = filter_var($email, FILTER_VALIDATE_EMAIL);
        $password = $_POST["password"] ?? '';

        if($email && $password){
            $query = "SELECT id, name, email, password, role FROM users WHERE email = ?";

            if($stmt = mysqli_prepare($conn, $query)){
                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if($user_data = mysqli_fetch_assoc($result)){
                    if(password_verify($password, $user_data['password'])){
                        session_regenerate_id(true);
                        $_SESSION["user_id"] = $user_data['id'];
                        $_SESSION["user_name"] = $user_data['name'];
                        $_SESSION["user_email"] = $user_data['email'];
                        $_SESSION["user_role"] = $user_data['role'];
                        
                        $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index';
                        if ($redirect === 'reservation') {
                            header("Location: reservation.php");
                        } else {
                            header("Location: confirmation-screen.php?redirect=index");
                        }
                        exit(); 
                    }
                }
                
                $login_error = "Nieprawidłowy adres email lub hasło!";
                mysqli_stmt_close($stmt);
            } else {
                $login_error = "Błąd połączenia z bazą.";
            }
        }
    }
    mysqli_close($conn);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Strona logowania</title>
    <link rel="stylesheet" href="./css/login.css">
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="form-box" id="login-form">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <a href="index.php" class="return-button">
                    <img src="./assets/logos/logo_no_text.png" alt="Logo warsztatu">
                </a>
                <h2>Zaloguj się</h2>
                
                <input 
                    type="email" name="email" id="email" placeholder="Email" 
                    class="<?php echo !empty($login_error) ? 'error' : ''; ?>"
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                >

                <div class="error-message <?php echo !empty($login_error) ? 'show' : ''; ?>" id="email-error">
                    <?php echo !empty($login_error) ? $login_error : 'To pole jest wymagane'; ?>
                </div>

                <div class="password-wrapper">
                    <input type="password" name="password" id="password" placeholder="Hasło">
                    
                    <button type="button" id="toggle-password-btn" class="toggle-password-btn">
                        <span class="icon-eye-open">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </span>
                        <span class="icon-eye-closed" style="display: none;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </span>
                    </button>
                </div>
                <div class="error-message" id="password-error">To pole jest wymagane</div>
                
                <button type="submit" name="login">Zaloguj się</button>
                <p>Nie masz konta? <a href="register.php">&nbsp;Załóż konto</a></p>
            </form>
        </div>
    </div>

    <script src="js/password-lookup.js"></script>
    <script>
        document.getElementById('login-form').querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const emailError = document.getElementById('email-error');
            const passwordError = document.getElementById('password-error');
            
            let isValid = true;

            // Resetujemy błędy (to usunie też błąd PHP jeśli użytkownik próbuje wysłać ponownie)
            email.classList.remove('error');
            password.classList.remove('error');
            emailError.classList.remove('show');
            passwordError.classList.remove('show');

            // Przywracamy domyślny tekst walidacji JS, jeśli został podmieniony przez PHP
            // Dzięki temu jak user zostawi puste pole, zobaczy "To pole jest wymagane"
            if (emailError.innerText !== 'To pole jest wymagane') {
                 emailError.innerText = 'To pole jest wymagane';
            }

            if (!email.value.trim()) {
                email.classList.add('error');
                emailError.classList.add('show');
                isValid = false;
            }

            if (!password.value.trim()) {
                password.classList.add('error');
                passwordError.classList.add('show');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        // Kiedy użytkownik zaczyna pisać, usuwamy błąd (również ten z PHP)
        document.getElementById('email').addEventListener('input', function() {
            this.classList.remove('error');
            document.getElementById('email-error').classList.remove('show');
        });

        document.getElementById('password').addEventListener('input', function() {
            this.classList.remove('error');
            document.getElementById('password-error').classList.remove('show');
        });
    </script>
    <?php include 'components/footer.php'; ?>
</body>
</html>