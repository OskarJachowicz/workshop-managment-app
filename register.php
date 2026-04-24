<?php
    session_start();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); 
    }

    include("db/database.php");

    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

    $error_email = "";
    $error_password = "";

    if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])){

        $name = trim(filter_input(INPUT_POST, "name", FILTER_SANITIZE_SPECIAL_CHARS));
        $surname = trim(filter_input(INPUT_POST, "surname", FILTER_SANITIZE_SPECIAL_CHARS));
        $email = filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL);
        $email = filter_var($email, FILTER_VALIDATE_EMAIL);
        $password = filter_input(INPUT_POST, "password", FILTER_SANITIZE_SPECIAL_CHARS);
        
        $error_message = "";
        
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
            die("Błąd weryfikacji żądania (CSRF). Spróbuj odświeżyć stronę.");
        }

        if($password && strlen($password) < 6){
            $error_password = "Hasło musi mieć przynajmniej 6 znaków!";
        }

        if($name && $surname && $email && $password && empty($error_password)){
            $check_stmt = mysqli_prepare($conn, "SELECT email FROM users WHERE email = ?");
            
            mysqli_stmt_bind_param($check_stmt, 's', $email);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);
            
            if(mysqli_stmt_num_rows($check_stmt) > 0){
                $error_email = "Ten adres email jest już zarejestrowany!";
                
            } else {
                
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $insert_stmt = mysqli_prepare($conn,"INSERT INTO users (name, surname, email, password) VALUES (?, ?, ?, ?)");
                
                mysqli_stmt_bind_param($insert_stmt, 'ssss', $name, $surname, $email, $hash);

                if(mysqli_stmt_execute($insert_stmt)){
                    $redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'login';
                    
                    if ($redirect === 'reservation') {
                        $user_query = "SELECT id, name, email FROM users WHERE email = ?";
                        if ($user_stmt = mysqli_prepare($conn, $user_query)) {
                            mysqli_stmt_bind_param($user_stmt, "s", $email);
                            mysqli_stmt_execute($user_stmt);
                            $user_result = mysqli_stmt_get_result($user_stmt);
                            if ($user_data = mysqli_fetch_assoc($user_result)) {
                                session_regenerate_id(true);
                                $_SESSION["user_id"] = $user_data['id'];
                                $_SESSION["user_name"] = $user_data['name'];
                                $_SESSION["user_email"] = $user_data['email'];
                                header("Location: reservation.php");
                                exit();
                            }
                            mysqli_stmt_close($user_stmt);
                        }
                    }
                    
                    header("Location: confirmation-screen.php?redirect=login");
                    exit();
                } else {
                    $error_message = "Błąd podczas rejestracji. Spróbuj ponownie.";
                }

                mysqli_stmt_close($insert_stmt);
            }
            mysqli_stmt_close($check_stmt);
        }
    }
    
    mysqli_close($conn); 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Strona rejestracji</title>
    <link rel="stylesheet" href="./css/register.css">
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
</head>
<body>

    <div class="container">
        <div class="form-box" id="register-form">
            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <a href="index.php" class="return-button">
                    <img src="./assets/logos/logo_no_text.png" alt="Logo warsztatu">
                </a>
                <h2>Zarejestruj się</h2>
                <input type="text" name="name" id="name" placeholder="Imie">
                <div class="error-message" id="name-error">To pole jest wymagane</div>
                <input type="text" name="surname" id="surname" placeholder="Nazwisko">
                <div class="error-message" id="surname-error">To pole jest wymagane</div>
                <input type="email" name="email" id="email" placeholder="Email" class="<?php echo !empty($error_email) ? 'error' : ''; ?>" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                <div class="error-message <?php echo !empty($error_email) ? 'show' : ''; ?>" id="email-error">
                    <?php echo !empty($error_email) ? $error_email : 'To pole jest wymagane'; ?>
                </div>
                <div class="password-wrapper">
                    <input type="password" name="password" id="password" placeholder="Hasło" minlength="6" class="<?php echo !empty($error_password) ? 'error' : ''; ?>">
                    
                    <button type="button" id="toggle-password-btn" class="toggle-password-btn">
                        <span class="icon-eye-open">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        </span>
                        
                        <span class="icon-eye-closed" style="display: none;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </span>
                    </button>
                </div>
                <div class="error-message <?php echo !empty($error_password) ? 'show' : ''; ?>" id="password-error">
                    <?php echo !empty($error_password) ? $error_password : 'To pole jest wymagane'; ?>
                </div>
                <button type="submit" name="register">Zarejestruj się</button>
                <p>Masz już konto? <a href="login.php<?php echo $redirect === 'reservation' ? '?redirect=reservation' : ''; ?>">&nbsp;Zaloguj się</a></p>
            </form>
        </div>
    </div>

    <script src="js/password-lookup.js"></script>
    <script>
        document.getElementById('register-form').addEventListener('submit', function(e) {
            const name = document.getElementById('name');
            const surname = document.getElementById('surname');
            const email = document.getElementById('email');
            const password = document.getElementById('password');
            const nameError = document.getElementById('name-error');
            const surnameError = document.getElementById('surname-error');
            const emailError = document.getElementById('email-error');
            const passwordError = document.getElementById('password-error');
            
            let isValid = true;

            name.classList.remove('error');
            surname.classList.remove('error');
            email.classList.remove('error');
            password.classList.remove('error');
            nameError.classList.remove('show');
            surnameError.classList.remove('show');
            emailError.classList.remove('show');
            passwordError.classList.remove('show');

            if (!name.value.trim()) {
                name.classList.add('error');
                nameError.classList.add('show');
                isValid = false;
            }

            if (!surname.value.trim()) {
                surname.classList.add('error');
                surnameError.classList.add('show');
                isValid = false;
            }

            if (!email.value.trim()) {
                email.classList.add('error');
                emailError.classList.add('show');
                isValid = false;
            }

            if (!password.value.trim()) {
                password.classList.add('error');
                passwordError.textContent = 'To pole jest wymagane';
                passwordError.classList.add('show');
                isValid = false;
            } else if (password.value.length < 6) {
                password.classList.add('error');
                passwordError.textContent = 'Hasło musi mieć przynajmniej 6 znaków!';
                passwordError.classList.add('show');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });

        document.getElementById('name').addEventListener('input', function() {
            this.classList.remove('error');
            document.getElementById('name-error').classList.remove('show');
        });

        document.getElementById('surname').addEventListener('input', function() {
            this.classList.remove('error');
            document.getElementById('surname-error').classList.remove('show');
        });

        document.getElementById('email').addEventListener('input', function() {
            const emailError = document.getElementById('email-error');
            
            this.classList.remove('error');
            emailError.classList.remove('show');
            
            if (emailError.innerText !== 'To pole jest wymagane') {
                emailError.innerText = 'To pole jest wymagane';
            }
        });

        document.getElementById('password').addEventListener('input', function() {
            const passwordError = document.getElementById('password-error');
            
            this.classList.remove('error');
            passwordError.classList.remove('show');
            
            if (passwordError.textContent !== 'To pole jest wymagane') {
                passwordError.textContent = 'To pole jest wymagane';
            }
        });
    </script>

    <?php include 'components/footer.php'; ?>
</body>
</html>
