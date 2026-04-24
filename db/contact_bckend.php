<?php 
require "../vendor/autoload.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        header("Location: ../contact-page.php?error=csrf");
        exit();
    }
    
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_SPECIAL_CHARS);
    $surname = filter_input(INPUT_POST, 'surname', FILTER_SANITIZE_SPECIAL_CHARS);
    $mailFrom = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_SPECIAL_CHARS);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_SPECIAL_CHARS);
    
    if (!$mailFrom) {
        header("Location: ../contact-page.php?error=email");
        exit();
    }
    
    if (empty($name) || empty($surname) || empty($subject) || empty($message)) {
        header("Location: ../contact-page.php?error=required");
        exit();
    }

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->SMTPAuth = true;

    $mail->Host = "smtp.gmail.com";
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->Username = "manthey@gmail.com";
    $mail->Password = "password";

    $mail->setFrom($mailFrom, $name . " " . $surname);
    $mail->addAddress("manthey@gmail.com", "Manthey");
    $mail->addReplyTo($mailFrom, $name);

    $mail->Subject = $subject;
    $mail->Body = "Wiadomość od: " . $name . " " . $surname . "\n";
    $mail->Body .= "Email: " . $mailFrom . "\n\n";
    $mail->Body .= "Treść wiadomości:\n" . $message;

    try {
        $mail->send();
        header("Location: ../contact-page.php?mailsend=success");
    } catch (Exception $e) {
        header("Location: ../contact-page.php?error=send");
    }
    exit();
}
?>