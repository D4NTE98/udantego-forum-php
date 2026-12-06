<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: register.php
*/
session_start();
header("Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none';");
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

require 'include/db.php';

require_once 'include/check_ban.php';

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (!empty($settings['techpause']) && $settings['techpause'] == 1 && basename($_SERVER['PHP_SELF']) !== 'techpause.php' && $_SESSION['account_type'] !== 'admin') {
    header("Location: techpause.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' || !isset($_SESSION['captcha_answer'])) {
    $a = rand(1, 10);
    $b = rand(1, 10);
    $_SESSION['captcha_question'] = "$a + $b";
    $_SESSION['captcha_answer'] = $a + $b;
}

function sendToDiscord($username, $status, $error = null, $email = '', $gender = '') {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'brak';
    $uuid = $_COOKIE['device_uuid'] ?? 'brak';

    // Przycinanie danych do bezpiecznej długości
    $username = mb_substr($username, 0, 100);
    $email = mb_substr($email, 0, 100);
    $gender = mb_substr($gender, 0, 32);
    $userAgent = mb_substr($userAgent, 0, 1024);
    $uuid = mb_substr($uuid, 0, 128);

    $fields = [
        ['name' => 'Użytkownik', 'value' => $username, 'inline' => true],
        ['name' => 'Status', 'value' => $status === 'success' ? 'Sukces' : 'Niepowodzenie', 'inline' => true],
        ['name' => 'IP', 'value' => $ip, 'inline' => true],
        ['name' => 'Email', 'value' => $email, 'inline' => true],
        ['name' => 'Płeć', 'value' => $gender, 'inline' => true],
        ['name' => 'UUID urządzenia', 'value' => $uuid, 'inline' => true],
        ['name' => 'User-Agent', 'value' => $userAgent, 'inline' => false],
        ['name' => 'Data', 'value' => date('Y-m-d H:i:s'), 'inline' => true],
    ];

    if ($status === 'failure' && $error) {
        $fields[] = ['name' => 'Powód błędu', 'value' => mb_substr($error, 0, 1024), 'inline' => false];
    }

    $embed = [
        'title' => 'Rejestracja w systemie',
        'color' => $status === 'success' ? 3066993 : 15158332,
        'fields' => $fields,
        'timestamp' => date('c')
    ];

    $data = ['embeds' => [$embed]];

    $ch = curl_init(DISCORD_WEBHOOK_URL);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $recovery_code = trim($_POST['recovery_code']);
    $confirm_code = trim($_POST['confirm_code']);
    $gender = $_POST['gender'] ?? null;
    $captcha_input = (int) ($_POST['captcha'] ?? -1);
    $accepted = isset($_POST['rules']);

    $ip = $_SERVER['REMOTE_ADDR'];
    $stmt = $pdo->prepare("SELECT blocked_until FROM forum_blocked_ips WHERE ip_address = ? ORDER BY blocked_until DESC LIMIT 1");
    $stmt->execute([$ip]);
    $blocked_until = $stmt->fetchColumn();

    if ($blocked_until && strtotime($blocked_until) > time()) {
        $error = "Rejestracja z tego adresu IP została zablokowana do " . $blocked_until . ".";
        sendToDiscord('UNKNOWN', 'failure', 'Zablokowane IP: ' . $ip);
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt3 = $pdo->prepare("SELECT COUNT(*) FROM forum_captcha_failures WHERE ip_address = ? AND failed_at > (NOW() - INTERVAL 10 MINUTE)");
    $stmt3->execute([$ip]);
    $captchaFails = $stmt3->fetchColumn();

    if ($captchaFails >= 10) {
        $error = "Za dużo błędnych odpowiedzi CAPTCHA. Spróbuj ponownie za 10 minut.";
        sendToDiscord('UNKNOWN', 'failure', 'Zablokowane IP za CAPTCHA: ' . $ip);
        return;
    }



    // Walidacja
    if (!$accepted) {
        $error = "Musisz zaakceptować regulamin.";
    } elseif (!isset($_SESSION['captcha_answer']) || $captcha_input !== (int) $_SESSION['captcha_answer']) {
        $error = "Niepoprawna odpowiedź na pytanie zabezpieczające.";
        $stmt4 = $pdo->prepare("INSERT INTO forum_captcha_failures (ip_address) VALUES (?)");
        $stmt4->execute([$ip]);
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Niepoprawny adres e-mail.";
    } elseif ($password !== $confirm_password) {
        $error = "Hasła się nie zgadzają.";
    } elseif ($recovery_code !== $confirm_code) {
        $error = "Kody odzyskiwania się nie zgadzają.";
    } elseif (!preg_match('/^\d{6}$/', $recovery_code)) {
        $error = "Kod odzyskiwania musi zawierać dokładnie 6 cyfr.";
    }

    $username = trim($_POST['username'] ?? '');
    //if (strlen($username) > 48 || !preg_match('/^[A-Za-z0-9]{3,48}$/', $username)) {
    //    $error = "Nazwa użytkownika może zawierać tylko litery i cyfry (max 48 znaków).";
    //    sendToDiscord($username, 'failure', $error); 
    //    return;
    //}

    if (
        strlen($username) > 48 ||
        strlen($username) < 3 ||
        preg_match('/[<>"\'`\\\/;%()&+=]/', $username) || 
        preg_match('/(select|insert|update|delete|drop|truncate|union|script|<\?php|\?>)/i', $username) ||
        !preg_match('/^[A-Za-z0-9_.-]+$/', $username) 
    ) {
        $error = "Nazwa użytkownika zawiera niedozwolone znaki lub frazy.";
        sendToDiscord($username, 'failure', $error); 
        return;
    }

    $blacklistPatterns = [
        '/https?:\/\//i',   // zawiera link (http/https)
        '/www\./i',         // zawiera www.
        '/\.ru|\.ua|\.cn/i',// domeny wysokiego ryzyka
        '/claim/i',         // popularne słowo w spamie
        '/free/i',          // często spamowe
        '/iphone/i',        // oszukańcze reklamy
        '/https?:\/\//i',               // link (http/https)
        '/www\./i',                     // zawiera www.
        '/\.ru|\.ua|\.cn|\.tk|\.xyz|\.top|\.pw/i', // domeny wysokiego ryzyka
        '/claim|prize|winner|lottery/i', // typowe słowa spamowe
        '/free|bonus|promo|cheap|discount/i', // reklamowe
        '/iphone|samsung|nokia|xiaomi/i', // scamowe reklamy z markami
        '/sex|porn|xxx|adult|escort|cams/i', // treści dla dorosłych
        '/viagra|cialis|levitra/i',          // spam farmaceutyczny
        '/loan|credit|money|earn|profit/i',  // spam finansowy
        '/casino|bet|poker|roulette|slots/i',// hazard
        '/[\p{S}\p{P}]{4,}/u',               // zbyt dużo symboli/punktacji (****, !!!!, $$$$)
        '/[0-9]{6,}/',                       // podejrzanie długa liczba w nazwie
       // '/^[^a-zA-Z0-9]+$/',                  // nazwa składająca się tylko z dziwnych znaków
        '/fuck|shit|bitch|asshole/i',         // wulgaryzmy
        '/[а-яА-ЯёЁ]/u',                     // zawiera cyrylicę (często spam rosyjski)
        '/(test|dummy|admin)/i',             // testowe lub zastrzeżone nazwy
    ];

    foreach ($blacklistPatterns as $pattern) {
        if (preg_match($pattern, $username)) {
            $error = "Niepoprawna nazwa użytkownika (zablokowana przez filtr antyspamowy).";
            sendToDiscord($username, 'failure', $error);
            break;
        }
    }

    if (preg_match('/\d{3,}/', $username)) {
        $error = "Nazwa użytkownika zawiera zbyt wiele cyfr.";
        sendToDiscord($username, 'failure', $error);
        return;
    }

    if (isset($_POST['email']) && preg_match('/@(mailbox\.in\.ua|yopmail\.com|dispostable\.com|trashmail\.|tempmail\.|guerrillamail\.)$/i', $_POST['email'])) {
        $error = "Adres e-mail nie jest akceptowany.";
        sendToDiscord($username, 'failure', $error);
        return;
    }

    if (!empty($_POST['honeytrap'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
        $error = "Bot wykryty – nieautoryzowana próba.";

        $blockTime = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $stmt = $pdo->prepare("INSERT INTO forum_blocked_ips (ip_address, blocked_until, reason) VALUES (?, ?, ?)");
        $stmt->execute([$ip, $blockTime, 'Wypełniony honeypot (bot)']);

        sendToDiscord($username, 'failure', $error);
        return;
    }


    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM forum_registration_logs WHERE ip_address = ? AND created_at >= NOW() - INTERVAL 1 DAY");
    $stmt2->execute([$ip]);
    $attempts = $stmt2->fetchColumn();

    if ($attempts >= 3) {
        $errors[] = "Zbyt wiele rejestracji z tego adresu IP w ciągu ostatnich 24 godzin.";
    }

    $stmt2 = $pdo->prepare("SELECT created_at FROM forum_registration_logs WHERE ip_address = ? ORDER BY created_at DESC LIMIT 1");
    $stmt2->execute([$ip]);
    $last = $stmt2->fetchColumn();

    if ($last && strtotime($last) > time() - 30) {
        $errors[] = "Odczekaj chwilę przed kolejną próbą rejestracji.";
    }

    if (!empty($error)) {
        sendToDiscord($username, 'failure', $error, $email, $gender);
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $pdo->prepare('INSERT INTO forum_users (username, password_hash, recovery_code, email, gender, account_type) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$username, $password_hash, $recovery_code, $email, $gender, 'user']);

            sendToDiscord($username, 'success', null, $email, $gender);
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_question']);
            header('Location: login.php');

            $ip = $_SERVER['REMOTE_ADDR'];
            $stmt2 = $pdo->prepare("INSERT INTO forum_registration_logs (ip_address) VALUES (?)");
            $stmt2->execute([$ip]);

            exit;
        } catch (PDOException $e) {
            $error = "Błąd rejestracji: " . $e->getMessage();
            sendToDiscord($username, 'failure', $error, $email, $gender);
        }
    }

    $a = rand(1, 10);
    $b = rand(1, 10);
    $_SESSION['captcha_question'] = "$a + $b";
    $_SESSION['captcha_answer'] = $a + $b;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Rejestracja</title>
    <link rel="stylesheet" href="assets/styles/style-login.css">
    <style>
        .honeytrap {
            opacity: 0;
            height: 0;
            width: 0;
            border: 0;
            margin: 0;
            padding: 0;
        }

    </style>
</head>
<body>
    <div class="login-container">
        <h1>Rejestracja</h1>
        <?php if (isset($error)): ?>
            <p class="error-message"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <form method="POST">
            <div class="input-group">
                <input type="text" name="username" placeholder="Nazwa użytkownika" pattern="[A-Za-z0-9_.-]{3,48}" maxlength="48">
            </div>
            <div class="input-group">
                <input type="email" name="email" placeholder="Adres e-mail" required>
            </div>
            <div class="input-group">
                <select name="gender" required>
                    <option value="">Wybierz płeć</option>
                    <option value="male">Mężczyzna</option>
                    <option value="female">Kobieta</option>
                </select>
            </div>
            <div class="input-group">
                <input type="password" name="password" placeholder="Hasło" required>
            </div>
            <div class="input-group">
                <input type="password" name="confirm_password" placeholder="Powtórz hasło" required>
            </div>
            <div class="input-group">
                <input type="text" name="recovery_code" placeholder="Kod odzyskiwania (6 cyfr)" pattern="\d{6}" required>
            </div>
            <div class="input-group">
                <input type="text" name="confirm_code" placeholder="Powtórz kod odzyskiwania" pattern="\d{6}" required>
            </div>
            <div class="input-group">
                <label><strong>Pytanie zabezpieczające:</strong> <?= htmlspecialchars($_SESSION['captcha_question'] ?? '') ?></label>
                <input type="number" name="captcha" placeholder="Wpisz wynik" required>
            </div>
            <div class="input-group checkbox-container">
                <label>
                    <input type="checkbox" name="rules" required>
                    Akceptuję <a href="https://udantego.pl/post.php?post_id=12" target="_blank">regulamin forum</a>
                </label>
            </div>

            <div class="honeytrap" aria-hidden="true">
                <input type="text" name="extra_field" autocomplete="off" tabindex="-1">
            </div>



            <button type="submit" class="login-button">Zarejestruj się</button>
        </form>

        <a href="login.php" class="register-link">Mam już konto</a>
        <a href="index.php" class="back-link">Powrót do strony głównej</a>
    </div>
    <script>
    document.addEventListener("DOMContentLoaded", function () {
        const usernameInput = document.getElementById("username");

        /*
        usernameInput.addEventListener("input", function () {
            this.value = this.value.replace(/[^A-Za-z0-9_.-]/g, '').substring(0, 48);
        });

        usernameInput.addEventListener("paste", function (e) {
            e.preventDefault();
            const paste = (e.clipboardData || window.clipboardData).getData('text');
            const sanitized = paste.replace(/[^A-Za-z0-9_.-]/g, '').substring(0, 48);
            document.execCommand("insertText", false, sanitized);
        });
        */

        usernameInput.addEventListener("input", function () {
            this.value = this.value
                .replace(/[<>"'`\\\/%;()&+=]/g, '') 
                .replace(/[^A-Za-z0-9_.-]/g, '') 
                .substring(0, 48); 
        });

        usernameInput.addEventListener("paste", function (e) {
            e.preventDefault();
            const paste = (e.clipboardData || window.clipboardData).getData('text');
            const sanitized = paste
                .replace(/[<>"'`\\\/%;()&+=]/g, '')
                .replace(/[^A-Za-z0-9_.-]/g, '')
                .substring(0, 48);
            document.execCommand("insertText", false, sanitized);
        });

    });

    if (!localStorage.getItem('device_uuid')) {
        const uuid = crypto.randomUUID();
        localStorage.setItem('device_uuid', uuid);
        document.cookie = "device_uuid=" + uuid + "; path=/; max-age=31536000";
    } else {
        document.cookie = "device_uuid=" + localStorage.getItem('device_uuid') + "; path=/; max-age=31536000";
    }
    </script>

</body>
</html>
