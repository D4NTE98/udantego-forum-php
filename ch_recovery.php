<?php
session_start();
require 'include/db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $old_code = trim($_POST['old_recovery_code']);
    $new_code = trim($_POST['new_recovery_code']);
    $password = $_POST['password'];

    if (!preg_match('/^\d{6}$/', $old_code) || !preg_match('/^\d{6}$/', $new_code)) {
        $error = "Kody odzyskiwania muszą zawierać dokładnie 6 cyfr.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM forum_users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ($user['recovery_code'] !== $old_code) {
                $error = "Nieprawidłowy stary kod odzyskiwania.";
            } elseif (!password_verify($password, $user['password_hash'])) {
                $error = "Nieprawidłowe hasło.";
            } else {
                $update = $pdo->prepare("UPDATE forum_users SET recovery_code = :new_code WHERE username = :username");
                $update->execute([
                    'new_code' => $new_code,
                    'username' => $username
                ]);
                $message = "Kod odzyskiwania został pomyślnie zaktualizowany.";
            }
        } else {
            $error = "Nie znaleziono użytkownika.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Zmiana kodu odzyskiwania</title>
    <link rel="stylesheet" href="assets/styles/style-login.css">
</head>
<body>
<div class="container-wrapper">
    <div class="card">
        <h1>Zmiana kodu odzyskiwania</h1>
        <?php if ($message): ?>
            <p class="success-message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Nazwa użytkownika" required>
            </div>
            <div class="input-group">
                <input type="text" name="old_recovery_code" placeholder="Stary kod odzyskiwania (6 cyfr)" maxlength="6" pattern="\d{6}" required>
            </div>
            <div class="input-group">
                <input type="text" name="new_recovery_code" placeholder="Nowy kod odzyskiwania (6 cyfr)" maxlength="6" pattern="\d{6}" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Aktualne hasło" required>
            </div>
            <button type="submit" class="login-button">Zmień kod</button>
        </form>
        <a href="index.php" class="back-link">Powrót do strony głównej forum</a>
    </div>
</div>
</body>
</html>