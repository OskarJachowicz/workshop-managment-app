<?php 
$current = basename($_SERVER['PHP_SELF']); 

if (!isset($pending_bookings_count)) {
    require_once __DIR__ . '/../db/database.php';
    $pending_bookings_count = 0;
    $pendingQuery = "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'";
    $pendingResult = @mysqli_query($conn, $pendingQuery);
    if ($pendingResult) {
        $pendingRow = mysqli_fetch_assoc($pendingResult);
        $pending_bookings_count = $pendingRow['count'];
    }
}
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
            <a href="admin-panel.php" class="nav-item <?php echo ($current === 'admin-panel.php') ? 'active' : ''; ?>">
                <i class="ph ph-squares-four"></i>
                <span>Pulpit</span>
            </a>
            <a href="admin-bookings.php" class="nav-item <?php echo ($current === 'admin-bookings.php') ? 'active' : ''; ?>">
                <i class="ph ph-calendar-check"></i>
                <span>Rezerwacje</span>
                <?php if ($pending_bookings_count > 0): ?>
                    <span class="badge"><?php echo $pending_bookings_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="admin-users.php" class="nav-item <?php echo ($current === 'admin-users.php') ? 'active' : ''; ?>">
                <i class="ph ph-users"></i>
                <span>Użytkownicy</span>
            </a>
            <a href="admin-settings.php" class="nav-item <?php echo ($current === 'admin-settings.php') ? 'active' : ''; ?>">
                <i class="ph ph-gear"></i>
                <span>Ustawienia</span>
            </a>
        </nav>
    </aside>