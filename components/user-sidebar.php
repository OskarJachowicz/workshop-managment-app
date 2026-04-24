<?php 
$current = basename($_SERVER['PHP_SELF']); 
?>
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<aside class="sidebar" id="sidebar">
        <button class="sidebar-close" id="sidebar-close" aria-label="Zamknij menu">
            <i class="ph ph-x"></i>
        </button>

        <div class="logo-area">
            <a href="index.php">    
                <img src="./assets/logos/logo_black.png" alt="Manthey" class="logo-image" width="100" height="100">
            </a>
        </div>

        <nav class="nav-links">
            <a href="user-panel.php" class="nav-item <?php echo ($current === 'user-panel.php') ? 'active' : ''; ?>">
                <i class="ph ph-calendar-check"></i>
                <span>Moje wizyty</span>
            </a>
            <a href="user-data.php" class="nav-item <?php echo ($current === 'user-data.php') ? 'active' : ''; ?>">
                <i class="ph ph-user-circle"></i>
                <span>Moje dane</span>
            </a>
        </nav>
    </aside>
