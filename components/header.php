<header class="main_header" id="main-header">
    <button class="header-menu-toggle" id="header-menu-toggle" aria-label="Otwórz menu">
        <span class="hamburger-line"></span>
        <span class="hamburger-line"></span>
        <span class="hamburger-line"></span>
    </button>

    <div class="logo">
        <a href="index.php">
            <img src="assets/logos/logo_black.png" alt="logo warsztatu">
        </a>
    </div>
    <div class="login-button">
        <div class="pending-reservation-container" id="pending-reservation-container"></div>
        
        <?php if(isset($_SESSION["user_id"])): ?>
            <?php if(isset($_SESSION["user_role"]) && $_SESSION["user_role"] === "admin"): ?>
                <a href="admin-panel.php" class="admin-icon" title="Panel admina">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </a>
            <?php elseif(isset($_SESSION["user_role"]) && $_SESSION["user_role"] === "user"): ?>
                <a href="user-panel.php" class="admin-icon" title="Panel użytkownika">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </a>
            <?php endif; ?>
            <a href="logout.php">Wyloguj się</a>
        <?php else: ?>
            <a href="login.php">Zaloguj się</a>
        <?php endif; ?>
    </div>
    
    <div class="header-nav-overlay" id="header-nav-overlay"></div>
    
    <nav class="nav_links" id="nav-links">
        <button class="nav-close-btn" id="nav-close-btn" aria-label="Zamknij menu">
            <span></span>
            <span></span>
        </button>
        <a href="index.php">Strona główna</a>
        <a href="index.php#about">O nas</a>
        <a href="index.php#services">Usługi</a>
        <a href="reservation.php">Umów się</a>
        <a href="contact-page.php">Kontakt</a>
        <div class="nav-phone">
            <a href="tel:+48123456789" id="phone-button">
                <img src="assets/icons/phone_icon.png" alt="ikona telefonu komórkowego">
            </a>
            <a href="tel:+48123456789" id="phone-button">123 456 789</a>
        </div>
    </nav>
</header>