<?php
session_start();
require_once 'include/db.php';
require_once 'func/groups.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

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

$user_id = $_SESSION['user_id'];

// Pobierz dane użytkownika
$stmt = $pdo->prepare("SELECT wpln, account_type FROM forum_users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$saldo = $user['wpln'] ?? 0.00;
$currentGroup = $user['account_type'];

// Sprawdź i usuń wygasłe usługi
$expired = $pdo->prepare("SELECT * FROM forum_services WHERE user_id = ? AND expires_at <= NOW()");
$expired->execute([$user_id]);
if ($expired->rowCount() > 0) {
    // Usuń usługę
    $pdo->prepare("DELETE FROM forum_services WHERE user_id = ? AND expires_at <= NOW()")->execute([$user_id]);

    // Zmień grupę na domyślną (np. 'User')
    $pdo->prepare("UPDATE forum_users SET account_type = 'User' WHERE id = ?")->execute([$user_id]);
}

// Obsługa zakupu usługi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_service'])) {
    $service = $_POST['service'];
    $days = max(14, min(256, (int)$_POST['days'])); // ogranicz dni
    $pricePerDay = ($service === 'vip') ? 0.20 : 0.22;
    $cost = round($pricePerDay * $days, 2);
    $expires = date('Y-m-d H:i:s', time() + ($days * 86400));

    if ($saldo >= $cost) {
        // Odejmij środki
        $pdo->prepare("UPDATE forum_users SET wpln = wpln - ? WHERE id = ?")->execute([$cost, $user_id]);

        // Zapisz usługę
        $pdo->prepare("INSERT INTO forum_services (user_id, service_name, service_type, expires_at) 
                       VALUES (?, ?, ?, ?)")
            ->execute([$user_id, strtoupper($service), $service, $expires]);

        // Zaktualizuj rangę
        $pdo->prepare("UPDATE forum_users SET account_type = ? WHERE id = ?")
            ->execute([strtoupper($service), $user_id]);

        $message = "Usługa <strong>" . strtoupper($service) . "</strong> została aktywowana na $days dni!";
        $saldo -= $cost;
    } else {
        $error = "Nie masz wystarczającej ilości wPLN.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_server'])) {
    $serviceKey = $_POST['server_service'];
    $nick = $_POST['nick'];
    $password = $_POST['password'] ?? '';
    $steamid = $_POST['steamid'];

    $serverServices = [
        'vip_onlydd2' => 8.00,
        'svip_onlydd2' => 14.00,
        'vip_codmod' => 8.00,
        'svip_codmod' => 14.00
    ];

    if (isset($serverServices[$serviceKey])) {
        $cost = $serverServices[$serviceKey];
        $serviceName = '';
        switch ($serviceKey) {
            case 'vip_onlydd2': $serviceName = 'VIP ONLY DD2'; break;
            case 'svip_onlydd2': $serviceName = 'SVIP ONLY DD2'; break;
            case 'vip_codmod': $serviceName = 'VIP COD MOD'; break;
            case 'svip_codmod': $serviceName = 'SVIP COD MOD'; break;
        }

        if ($saldo >= $cost) {
            $pdo->prepare("UPDATE forum_users SET wpln = wpln - ? WHERE id = ?")->execute([$cost, $user_id]);

            $expires = date('Y-m-d H:i:s', time() + (30 * 86400));
            $serviceNameWithData = $serviceName . " (nick: $nick, steamid: $steamid)";
            $pdo->prepare("INSERT INTO forum_services (user_id, service_name, service_type, expires_at) 
                           VALUES (?, ?, ?, ?)")
                ->execute([$user_id, $serviceNameWithData, $serviceKey, $expires]);

            $message = "Usługa serwerowa <strong>$serviceName</strong> została aktywowana na 30 dni!";
            $saldo -= $cost;
        } else {
            $error = "Nie masz wystarczającej ilości wPLN.";
        }
    } else {
        $error = "Wybrano nieprawidłową usługę.";
    }
}
?>


<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl – Sklep</title>
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-shop.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="shop-container">
    <h2>🛒 Sklep uDantego.pl</h2>

    <div class="shop-balance">
        Twoje saldo: <strong><?= number_format($saldo, 2) ?> wPLN</strong>
        <a href="#buy-wpln" class="btn-topup">Doładuj saldo</a>
    </div>

    <?php if (isset($message)): ?>
        <div class="shop-success"><?= $message ?></div>
    <?php elseif (isset($error)): ?>
        <div class="shop-error"><?= $error ?></div>
    <?php endif; ?>

    <div class="shop-tabs">
        <button class="tab-button active" data-tab="services">Forumowe</button>
        <button class="tab-button" data-tab="topup">Kup wPLN</button>
        <button class="tab-button" data-tab="future">Serwery gier</button>
    </div>

   <div class="tab-content active" id="services">
        <div class="service-info-box">
            <h3>Jak działają rangi?</h3>
            <p>Po zakupie rangi VIP/Premium otrzymujesz:</p>
            <ul>
                <li>Specjalną rangę na forum</li>
                <li>Dostęp do prywatnych sekcji forum</li>
                <li>Możliwość zmiany nicku co miesiąc</li>
            </ul>
            <div class="service-notes">
                <p>🔹 Rangi przedłużają się automatycznie po kolejnym zakupie</p>
                <p>🔹 W przypadku problemów z usługą prosimy o kontakt z <?php echo renderUsername($pdo, 'D4NTE'); ?></p>
                <p>🔹 <a href="#" class="terms-link">Regulamin usług Premium</a></p>
            </div>
        </div>

        <form method="POST" class="service-form">
            <label for="service">Wybierz usługę:</label>
            <select name="service" id="service">
                <option value="vip">VIP – 0.20 wPLN / dzień</option>
                <option value="premium">Premium – 0.22 wPLN / dzień</option>
            </select>

            <label for="days">Wybierz liczbę dni (14–256):</label>
            <div class="range-container">
                <input type="range" min="14" max="256" value="30" name="days" id="days" oninput="updatePrice()">
                <div class="range-labels">
                    <span>14</span>
                    <span id="daysValue">30</span>
                    <span>256</span>
                </div>
            </div>
            
            <div class="price-display">
                <div>Koszt całkowity:</div>
                <div class="price-value"><span id="price">6.00</span> wPLN</div>
            </div>

            <button type="submit" name="buy_service" class="buy-button">
                <span class="icon">🛒</span>
                Kup usługę
            </button>
        </form>
    </div>

    <div class="tab-content" id="topup">
        <p>Doładuj swoje saldo za pomocą BLIK, przelewu lub SMS.</p>
        <p><strong>Płatność odbywa się poprzez stronę MicroSMS.pl</strong></p>

    </div>

    <div class="tab-content" id="future">
        <form method="POST" class="server-form">
            <label for="server_service">Wybierz usługę:</label>
            <select name="server_service" id="server_service">
                <option value="vip_onlydd2">VIP ONLY DD2 (CS 1.6) - 8 wPLN / 30 dni</option>
                <option value="svip_onlydd2">SVIP ONLY DD2 (CS 1.6) - 14 wPLN / 30 dni</option>
                <option value="vip_codmod">VIP COD MOD (CS 1.6) - 8 wPLN / 30 dni</option>
                <option value="svip_codmod">SVIP COD MOD (CS 1.6) - 14 wPLN / 30 dni</option>
            </select>

            <label for="nick">Nick na serwerze:</label>
            <input type="text" name="nick" id="nick" required>
            
            <label for="password">Hasło (jeśli masz):</label>
            <input type="text" name="password" id="password">
            
            <label for="steamid">SteamID:</label>
            <input type="text" name="steamid" id="steamid" required>
            
            <button type="submit" name="buy_server">Kup za wPLN</button>
        </form>
    </div>
</div>

<?php include 'include/footer.php'; ?>
<script src="assets/scripts/script-shop.js"></script>
</body>
</html>