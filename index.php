<?php
    session_start();
    
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    $is_logged_in = isset($_SESSION["user_id"]);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./css/main.css">
    <title>Strona Glowna</title>

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css" />
</head>
<body>
    <?php include 'components/header.php' ?>

    <main class="main-content">

        <?php include 'components/slider.php' ?>

        <?php include 'components/about.php' ?>

        <?php include 'components/logo_slider.php' ?>

        <?php include 'components/services.php' ?>

        <?php include 'components/map.php' ?>

        <!--<?php include 'components/contact.php' ?>!-->

        <?php include 'components/footer.php' ?>
        <script>
            const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>';
            const IS_LOGGED_IN = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
        </script>
        <script src="js/pending-reservation.js"></script>
        <script src="js/slider.js"></script>
        <script src="js/header.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.js"></script>
        <script src="js/services.js"></script>
        <script src="js/scroll-animations.js"></script>
    </main>

    

</body>
</html>