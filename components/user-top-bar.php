<?php
$userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Użytkownik';
$roleDisplay = 'Użytkownik';
$initials = urlencode($userName);
?>
<header class="top-bar">
        <button class="menu-toggle" id="menu-toggle" aria-label="Otwórz menu">
            <i class="ph ph-list"></i>
        </button>
        
        <div class="user-profile">
            <div class="avatar">
                <img src="https://ui-avatars.com/api/?name=<?php echo $initials; ?>&background=d32f2f&color=fff" alt="<?php echo htmlspecialchars($userName); ?>">
            </div>
            <div class="user-info">
                <span class="name"><?php echo htmlspecialchars($userName); ?></span>
                <span class="role"><?php echo htmlspecialchars($roleDisplay); ?></span>
            </div>
        </div>
</header>
