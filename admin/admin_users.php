<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin_users.php
*/
session_start();
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Połączenie z bazą danych
require_once '../include/db.php';

// Logika wyszukiwania
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$query = "SELECT * FROM forum_users WHERE username LIKE :search";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => '%' . $searchQuery . '%']);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <title>Zarządzanie użytkownikami</title>
    <script>
        // Funkcja do aktualizacji danych użytkownika
        async function updateUser(username) {
            const usernameInput = document.getElementById(`user-username-${username}`);
            const emailInput = document.getElementById(`user-email-${username}`);
            const roleInput = document.getElementById(`user-role-${username}`);
            const passwordInput = document.getElementById(`user-password-${username}`);
            const newUsername = usernameInput.value;
            const newEmail = emailInput.value;
            const newRole = roleInput.value;
            const newPassword = passwordInput.value;

            const response = await fetch('func/admin_update_user.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id, username: newUsername, email: newEmail, role: newRole, password: newPassword })
            });

            const result = await response.json();
            if (result.success) {
                alert('Dane użytkownika zostały zaktualizowane.');
                location.reload();
            } else {
                alert('Wystąpił problem przy aktualizacji danych użytkownika.');
            }
        }

        // Funkcja do usuwania użytkownika
        async function deleteUser(username) {
            if (confirm('Czy na pewno chcesz usunąć tego użytkownika?')) {
                const response = await fetch('func/admin_delete_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id })
                });

                const result = await response.json();
                if (result.success) {
                    alert('Użytkownik został usunięty.');
                    location.reload();
                } else {
                    alert('Wystąpił problem przy usuwaniu użytkownika.');
                }
            }
        }
    </script>
</head>
<body>
    
    <div class="admin-content">
        <h2>Zarządzanie użytkownikami</h2>
        <div class="management-bar">
            <form method="get" class="search-form">
                <input type="text" name="search" placeholder="Szukaj użytkownika..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                <button type="submit" class="small-button">Szukaj</button>
            </form>
        </div>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Rola</th>
                    <th>Akcje</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($user['username']); ?>
                        </td>
                        <td>
                            <input 
                                type="email" 
                                id="user-email-<?php echo $user['username']; ?>" 
                                value="<?php echo htmlspecialchars($user['email']); ?>" 
                                class="edit-input"
                            >
                        </td>
                        <td>
                            <select id="user-role-<?php echo $user['username']; ?>" class="edit-input">
                                <option value="user" <?php if ($user['account_type'] === 'user') echo 'selected'; ?>>Użytkownik</option>
                                <option value="admin" <?php if ($user['account_type'] === 'admin') echo 'selected'; ?>>Administrator</option>
                            </select>
                        </td>
                        <td>
                            <input 
                                type="password" 
                                id="user-password-<?php echo $user['username']; ?>" 
                                placeholder="Nowe hasło (opcjonalnie)" 
                                class="edit-input"
                            >
                        </td>
                        <td>
                            <button 
                                class="small-button save-button" 
                                onclick="updateUser(<?php echo $user['username']; ?>)">
                                Zapisz
                            </button>
                            <button 
                                class="small-button delete-button" 
                                onclick="deleteUser(<?php echo $user['username']; ?>)">
                                Usuń
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
   
</body>
</html>
