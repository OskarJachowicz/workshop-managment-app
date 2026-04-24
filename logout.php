<?php
    session_start();
    
    session_unset();
    
    session_destroy();
    
    header("Location: logout-screen.php");
    exit();
?>
