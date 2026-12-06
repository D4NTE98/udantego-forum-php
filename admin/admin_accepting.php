<?php
require '../include/db.php';
session_start();

// Wymaganie zalogowania się jako admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$pendingStmt = $pdo->query("SELECT id, username, email, registration_date FROM forum_users WHERE is_accepted = 0");
$pendingUsers = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['accept_user_id'])) {
        $stmt = $pdo->prepare("UPDATE forum_users SET is_accepted = 1 WHERE id = :id");
        $stmt->execute(['id' => $_POST['accept_user_id']]);
    }

    if (isset($_POST['delete_user_id'])) {
        $stmt = $pdo->prepare("DELETE FROM forum_users WHERE id = :id");
        $stmt->execute(['id' => $_POST['delete_user_id']]);
    }

    header('Location: admin_accepting.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantegp.pl [ACP] - Zatwierdzanie użytkowników</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>
    <main class="admin-content">
        <section class="stats">
            <h2>Zatwierdzanie użytkowników</h2>

            <?php if (count($pendingUsers) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Użytkownik</th>
                            <th>Email</th>
                            <th>Data rejestracji</th>
                            <th>Akcje</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingUsers as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['username']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td><?= htmlspecialchars($user['registered_at']) ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="accept_user_id" value="<?= $user['id'] ?>">
                                        <button type="submit" onclick="return confirm('Zatwierdzić konto?')">Zatwierdź</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="delete_user_id" value="<?= $user['id'] ?>">
                                        <button type="submit" onclick="return confirm('Usunąć konto?')">Usuń</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Brak oczekujących kont.</p>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>