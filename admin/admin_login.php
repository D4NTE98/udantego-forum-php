<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin_login.php
*/
require '../include/db.php';
session_start();

if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: admin_index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, password_hash FROM forum_admins WHERE username = ?');
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Nieprawidłowy login lub hasło.';
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Logowanie do ACP</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <div class="admin-login">
        <h2>uDantego.pl - Logowanie do ACP</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" id="username" placeholder="Login" required>
            </div>

            <div class="form-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" id="password" placeholder="Hasło" required>
            </div>

            <button type="submit">Zaloguj się</button>
        </form>

        <a class="back-link" href="https://udantego.pl/">← Powrót na stronę główną forum</a>
    </div>
</body>
</html>