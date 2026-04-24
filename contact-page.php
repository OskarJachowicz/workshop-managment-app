<?php
    session_start();
    
    // Generuj token CSRF jeśli nie istnieje
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    // Sprawdzenie, czy użytkownik jest zalogowany
    $is_logged_in = isset($_SESSION["user_id"]);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Strona kontaktowa</title>
    <link rel="stylesheet" href="./css/contact-page.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'components/header.php' ?>
    
    <main class="main-content">
        
        <section class="contact-section">
            <?php if (isset($_GET['mailsend']) && $_GET['mailsend'] === 'success'): ?>
                <div class="alert alert-success">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span>Wiadomość została wysłana pomyślnie!</span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span>
                        <?php 
                            $error = $_GET['error'];
                            switch($error) {
                                case 'csrf': echo 'Błąd bezpieczeństwa. Odśwież stronę i spróbuj ponownie.'; break;
                                case 'email': echo 'Podany adres email jest nieprawidłowy.'; break;
                                case 'required': echo 'Wypełnij wszystkie wymagane pola.'; break;
                                case 'send': echo 'Nie udało się wysłać wiadomości. Spróbuj ponownie później.'; break;
                                default: echo 'Wystąpił nieznany błąd.';
                            }
                        ?>
                    </span>
                </div>
            <?php endif; ?>

            <div class="contact-card">
                <h1 class="form-title">Skontaktuj się z nami</h1>

                <form action="./db/contact_bckend.php" method="POST" class="contact-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="form-row-split">
                        <div class="input-group">
                            <label for="name" class="sr-only">Imię</label>
                            <input type="text" id="name" name="name" placeholder="Imię" required>
                        </div>
                        <div class="input-group">
                            <label for="surname" class="sr-only">Nazwisko</label>
                            <input type="text" id="surname" name="surname" placeholder="Nazwisko" required>
                        </div>
                    </div>

                    <div class="form-row-split">
                        <div class="input-group">
                            <label for="email" class="sr-only">Adres email</label>
                            <input type="email" id="email" name="email" placeholder="Adres email" required>
                        </div>
                        <div class="input-group">
                            <label for="phone" class="sr-only">Nr telefonu</label>
                            <input type="tel" id="phone" name="phone" placeholder="Nr telefonu">
                        </div>
                    </div>

                    <div class="input-group full-width">
                        <label for="subject" class="sr-only">Temat</label>
                        <input type="text" id="subject" name="subject" placeholder="Temat" required>
                    </div>

                    <div class="input-group full-width">
                        <label for="message" class="sr-only">Wiadomość</label>
                        <textarea id="message" name="message" rows="5" placeholder="Wiadomość" required></textarea>
                    </div>

                    <button type="submit" name="submit" class="submit-btn">Wyślij wiadomość</button>

                </form>
            </div>
        </section>

    </main>

    <?php include 'components/footer.php' ?>
    <script>
        const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>';
        const IS_LOGGED_IN = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    </script>
    <script src="./js/pending-reservation.js"></script>
    <script src="./js/header.js"></script>
</body>
</html>