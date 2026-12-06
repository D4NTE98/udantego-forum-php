<?php
session_start();
require 'include/db.php';

$success = false;
$recoveredPassword = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $code = trim($_POST['recovery_code'] ?? '');

    if ($username && preg_match('/^\d{6}$/', $code)) {
        $stmt = $pdo->prepare("SELECT password_hash FROM forum_users WHERE username = :username AND recovery_code = :code");
        $stmt->execute(['username' => $username, 'code' => $code]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            $success = true;

            $temporaryPassword = bin2hex(random_bytes(4)); // 8 znaków
            $hashed = password_hash($temporaryPassword, PASSWORD_DEFAULT);

            $update = $pdo->prepare("UPDATE forum_users SET password_hash = :new WHERE username = :username");
            $update->execute([
                'new' => $hashed,
                'username' => $username
            ]);

            $recoveredPassword = $temporaryPassword;
        } else {
            $error = "Nieprawidłowe dane. Sprawdź nazwę użytkownika i kod.";
        }
    } else {
        $error = "Wprowadź poprawne dane.";
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Odzyskiwanie konta</title>
    <link rel="stylesheet" href="assets/styles/style-login.css">
</head>
<body>
    <div class="login-container">
        <h1>Odzyskiwanie hasła</h1>

        <?php if ($success): ?>
            <p class="success-message">Twoje tymczasowe hasło: <strong><?= htmlspecialchars($recoveredPassword) ?></strong><br>Zaloguj się i zmień je jak najszybciej w ustawieniach profilu.</p>
            <a href="login.php" class="login-button">Przejdź do logowania</a>
        <?php else: ?>
            <?php if (isset($error)): ?>
                <p class="error-message"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <form method="POST">
                <div class="input-group">
                    <input type="text" name="username" placeholder="Nazwa użytkownika" required>
                </div>
                <div class="input-group">
                    <input type="text" name="recovery_code" placeholder="6-cyfrowy kod odzyskiwania" maxlength="6" pattern="\d{6}" required>
                </div>
                <button type="submit" class="login-button">Odzyskaj hasło</button>
            </form>
        <?php endif; ?>
        <a href="index.php" class="back-link">Powrót do strony głównej</a>
    </div>
</body>
</html>
