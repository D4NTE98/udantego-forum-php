<?php
session_start();
require 'include/db.php';

if (!isset($_SESSION['captcha_question'])) {
    $a = rand(1, 10);
    $b = rand(1, 10);
    $operation = rand(0, 1) ? '+' : '-';
    $question = "$a $operation $b";
    $answer = eval("return $a $operation $b;");
    $_SESSION['captcha_question'] = $question;
    $_SESSION['captcha_answer'] = $answer;
}


function sendToDiscord($username, $status, $error = null) {
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
    $timestamp = date('c', strtotime('now'));
    
    $embed = [
        'title' => 'Logowanie do systemu',
        'color' => $status === 'success' ? 3066993 : 15158332,
        'fields' => [
            [
                'name' => 'Użytkownik',
                'value' => $username,
                'inline' => true
            ],
            [
                'name' => 'Status',
                'value' => $status === 'success' ? 'Sukces' : 'Niepowodzenie',
                'inline' => true
            ],
            [
                'name' => 'IP',
                'value' => $ip_address,
                'inline' => true
            ],
            [
                'name' => 'Data',
                'value' => date('Y-m-d H:i:s'),
                'inline' => true
            ]
        ],
        'timestamp' => $timestamp
    ];

    if ($status === 'failure' && $error) {
        $embed['fields'][] = [
            'name' => 'Powód błędu',
            'value' => $error,
            'inline' => false
        ];
    }

    $data = [
        'embeds' => [$embed]
    ];

    $ch = curl_init(DISCORD_WEBHOOK_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $response = curl_exec($ch);
    curl_close($ch);
}

$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
$now = time();

if (isset($_SESSION['captcha_block'][$ip]) && $_SESSION['captcha_block'][$ip] > $now) {
    $remaining = $_SESSION['captcha_block'][$ip] - $now;
    $error = "Zbyt wiele błędnych prób CAPTCHA. Spróbuj ponownie za {$remaining} sek.";
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'GET' || !isset($_SESSION['captcha_question'], $_SESSION['captcha_answer'])) {
        $a = rand(1, 10);
        $b = rand(1, 10);
        $op = rand(0, 1) ? '+' : '-';
        $_SESSION['captcha_question'] = "$a $op $b";
        $_SESSION['captcha_answer'] = eval("return $a $op $b;");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $captcha_input = $_POST['captcha'] ?? '';

    if (!isset($_SESSION['captcha_answer']) || (int)$captcha_input !== (int)$_SESSION['captcha_answer']) {
        $_SESSION['captcha_fails'][$ip] = ($_SESSION['captcha_fails'][$ip] ?? 0) + 1;

        if ($_SESSION['captcha_fails'][$ip] >= 3) {
            $_SESSION['captcha_block'][$ip] = time() + 30;
            $error = "Zbyt wiele błędnych odpowiedzi CAPTCHA. Spróbuj ponownie za 30 sek.";
        } else {
            $error = "Niepoprawna odpowiedź na pytanie zabezpieczające.";
        }

        sendToDiscord($username, 'failure', 'Zła CAPTCHA');
    }
    // CAPTCHA OK — przechodzimy dalej
    elseif (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
        $error = "Przekroczono limit prób logowania. Spróbuj ponownie za 5 minut.";
        sendToDiscord($username, 'failure', 'Limit prób logowania');
    } else {
        $stmt = $pdo->prepare('SELECT * FROM forum_users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['account_type'] = $user['account_type'];

            $pdo->prepare('UPDATE forum_users SET is_online = 1, last_activity = CURRENT_TIMESTAMP WHERE id = ?')->execute([$user['id']]);
            $pdo->prepare("UPDATE forum_users SET last_visit = NOW(), ip = :ip WHERE id = :id")->execute([
                'ip' => $ip,
                'id' => $user['id']
            ]);

            sendToDiscord($username, 'success');
            unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);
            unset($_SESSION['captcha_fails'][$ip], $_SESSION['captcha_block'][$ip]);
            header('Location: index.php');
            exit;
        } else {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            $error = "Nieprawidłowa nazwa użytkownika lub hasło.";
            sendToDiscord($username, 'failure', 'Błędny login/hasło');
        }

        unset($_SESSION['captcha_question'], $_SESSION['captcha_answer']);
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Logowanie</title>
    <link rel="stylesheet" href="assets/styles/style-login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <h1>Logowanie</h1>
        <?php if (isset($error)): ?>
            <p class="error-message"><?= $error ?></p>
        <?php endif; ?>
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Nazwa użytkownika" required>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Hasło" required>
            </div>
            <div class="input-group">
                <label for="captcha">Zabezpieczenie: ile to <?= $_SESSION['captcha_question'] ?>?</label>
                <input type="number" name="captcha" id="captcha" required>
            </div>
            <button type="submit" class="login-button">Zaloguj się</button>
        </form>
        <a href="recovery.php" class="recovery-link"><i class="fa-solid fa-unlock-keyhole"></i> Nie pamiętasz hasła? Odzyskaj konto</a>
        <a href="register.php" class="register-link">Nie posiadam konta, chce je utworzyć</a>
        <a href="index.php" class="back-link">Powrót do strony głównej forum</a>
    </div>
</body>
</html>

