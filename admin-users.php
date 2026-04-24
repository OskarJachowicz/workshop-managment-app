<?php
session_start();
require_once 'db/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$users = [];
$query = "SELECT id, name, surname, email, role, reg_date FROM users ORDER BY reg_date DESC";
$result = mysqli_query($conn, $query);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $users[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel admina - Klienci</title>
    <link rel="stylesheet" href="./css/admin-panel.css">
    <link rel="stylesheet" href="./css/admin-users.css">

    <link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Stencil:opsz,wght@10..72,100..900&family=Big+Shoulders:opsz,wght@10..72,100..900&family=Outfit:wght@100..900&family=Roboto+Mono:ital,wght@0,100..700;1,100..700&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body>

<div class="admin-wrapper">
   <?php include 'components/sidebar.php' ?>
   
    <main class="main-content">
        <?php include 'components/top-bar.php' ?>

        <div class="content-container">
            <div class="users-header">
                <h1>Lista użytkowników</h1>
                <p class="users-count">Łącznie: <strong><?php echo count($users); ?></strong> użytkowników</p>
            </div>

            <div class="users-table-wrapper card">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Imię i nazwisko</th>
                            <th class="hide-on-mobile">Email</th>
                            <th class="hide-on-mobile">Rola</th>
                            <th class="hide-on-mobile">Data rejestracji</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr>
                                <td colspan="6" class="no-data">Brak użytkowników w bazie danych</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['id']); ?></td>
                                    <td>
                                        <div class="user-name">
                                            <div class="user-avatar">
                                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                            </div>
                                            <span><?php echo htmlspecialchars($user['name'] . ' ' . ($user['surname'] ?? '')); ?></span>
                                        </div>
                                    </td>
                                    <td class="hide-on-mobile"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="hide-on-mobile">
                                        <span class="role-badge <?php echo ($user['role'] ?? 'user') === 'admin' ? 'admin' : 'user'; ?>">
                                            <?php echo ($user['role'] ?? 'user') === 'admin' ? 'Administrator' : 'Użytkownik'; ?>
                                        </span>
                                    </td>
                                    <td class="hide-on-mobile">
                                        <?php 
                                            if (!empty($user['reg_date'])) {
                                                echo date('d.m.Y H:i', strtotime($user['reg_date']));
                                            } else {
                                                echo '-';
                                            }
                                        ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if (($user['role'] ?? 'user') !== 'admin'): ?>
                                            <button class="btn-icon edit-user-btn" 
                                                    title="Edytuj użytkownika" 
                                                    data-user-id="<?php echo $user['id']; ?>"
                                                    data-user-name="<?php echo htmlspecialchars($user['name']); ?>"
                                                    data-user-surname="<?php echo htmlspecialchars($user['surname'] ?? ''); ?>"
                                                    data-user-email="<?php echo htmlspecialchars($user['email']); ?>"
                                                    data-current-role="<?php echo $user['role'] ?? 'user'; ?>">
                                                <i class="ph ph-pencil-simple"></i>
                                            </button>
                                            <button class="btn-icon delete delete-user-btn" 
                                                    title="Usuń"
                                                    data-user-id="<?php echo $user['id']; ?>"
                                                    data-user-name="<?php echo htmlspecialchars($user['name'] . ' ' . ($user['surname'] ?? '')); ?>">
                                                <i class="ph ph-trash"></i>
                                            </button>
                                            <?php else: ?>
                                            <span class="admin-protected" title="Administratorzy są chronieni">
                                                <i class="ph ph-shield-check"></i>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="deleteModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <i class="ph ph-warning-circle modal-icon warning"></i>
            <h2>Potwierdź usunięcie</h2>
        </div>
        <p class="modal-message">Czy na pewno chcesz usunąć użytkownika <strong id="deleteUserName"></strong>?</p>
        <p class="modal-warning">Ta operacja jest nieodwracalna!</p>
        <div class="modal-actions">
            <button class="btn btn-secondary" id="cancelDeleteBtn">Anuluj</button>
            <button class="btn btn-danger" id="confirmDeleteBtn">Usuń</button>
        </div>
    </div>
</div>

<div id="editModal" class="modal-overlay">
    <div class="modal-content modal-content-wide">
        <div class="modal-header">
            <i class="ph ph-user-gear modal-icon"></i>
            <h2>Edytuj użytkownika</h2>
        </div>
        
        <form id="editUserForm" class="edit-user-form">
            <div class="form-row">
                <div class="form-group">
                    <label for="editName">Imię</label>
                    <input type="text" id="editName" name="name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="editSurname">Nazwisko</label>
                    <input type="text" id="editSurname" name="surname" class="form-input">
                </div>
            </div>
            
            <div class="form-group">
                <label for="editEmail">Adres email</label>
                <input type="email" id="editEmail" name="email" class="form-input" required>
            </div>
            
            <div class="form-group">
                <label for="editRole">Rola</label>
                <select id="editRole" name="role" class="form-input">
                    <option value="user">Użytkownik</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
        </form>
        
        <div class="modal-actions">
            <button class="btn btn-secondary" id="cancelEditBtn">Anuluj</button>
            <button class="btn btn-primary" id="confirmEditBtn">Zapisz zmiany</button>
        </div>
    </div>
</div>

<div id="toastContainer" class="toast-container"></div>

<script>
    const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>';
</script>
<script src="./js/admin-sidebar.js"></script>
<script src="./js/admin-users.js"></script>
</body>
</html>