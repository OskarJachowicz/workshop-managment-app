<div class="contact">
    <p>Kontakt</p>
    <form action="db/contact_bckend.php" class="contact-form" method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
        <input type="text" name="name" placeholder="Imie" required>
        <input type="text" name="surname" placeholder="Nazwisko" required>
        <input type="email" name="email" placeholder="Adres e-mail" required>
        <input type="text" name="subject" placeholder="Temat" required>
        <textarea name="message" placeholder="Twoja wiadomość" required></textarea>
        <button type="submit" name="submit">Wyślij</button>
    </form>
</div>