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
    <title>Strona umawiania wizyty</title>

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./css/reservation.css">
</head>
<body>
    <?php include 'components/header.php' ?>

    <main class="main-content">
        <section class="booking-card">
            <h1 class="main-title">Umów się na wizytę</h1>

            <div class="booking-layout-grid">

                <div class="booking-column column-left">
                    <h2 class="column-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Wybierz termin
                    </h2>

                    <div class="date-input-wrapper">
                        <input type="date" id="booking-date" class="manthey-input date-input" required>
                    </div>

                    <div class="time-slots-grid">
                    </div>
                </div>

                <div class="booking-column column-right">
                    <h2 class="column-title">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        Szczegóły wizyty
                    </h2>

                    <form class="details-form-grid">
                        <div class="form-group">
                            <input type="text" placeholder="Marka pojazdu" class="manthey-input" required>
                        </div>
                        <div class="form-group">
                            <input type="text" placeholder="Model pojazdu" class="manthey-input" required>
                        </div>
                        <div class="form-group">
                            <input type="text" placeholder="Numer rejestracyjny" class="manthey-input" required>
                        </div>
                        <div class="form-group">
                            <input type="tel" placeholder="Telefon kontaktowy" class="manthey-input" required>
                        </div>
                        
                        <div class="form-group full-width">
                            <textarea placeholder="Opis problemu / Zlecenie" rows="5" class="manthey-input textarea-input" required></textarea>
                        </div>
                    </form>
                </div>
            </div> <button type="submit" class="confirm-btn">Potwierdź rezerwację</button>

        </section>
    </main>
    <?php include 'components/footer.php' ?>
    <script>
        const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>';
        const IS_LOGGED_IN = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    </script>
    <script src="./js/pending-reservation.js"></script>
    <script src="./js/header.js"></script>
    <script src="./js/reservation.js"></script>
</body>
</html>