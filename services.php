<?php
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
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
$stmt = $pdo->prepare("SELECT wpln FROM forum_users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$saldo = $user['wpln'] ?? 0;

// Obsługa formularza zakupu
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['service_type'])) {
    $type = $_POST['service_type'];
    $days = max(14, min(256, (int)$_POST['days']));
    $now = new DateTime();
    $expires = clone $now;
    $expires->modify("+$days days");

    if ($type === 'vip' || $type === 'premium') {
        $pricePerDay = $type === 'vip' ? 0.20 : 0.22;
        $serviceName = strtoupper($type);
        $total = $pricePerDay * $days;

        if ($saldo >= $total) {
            $pdo->prepare("UPDATE forum_users SET wpln = wpln - ? WHERE id = ?")->execute([$total, $user_id]);

            $pdo->prepare("INSERT INTO forum_services (user_id, service_name, type, price, days, started_at, expires_at)
                VALUES (?, ?, 'forum', ?, ?, NOW(), ?)")
                ->execute([$user_id, $serviceName, $total, $days, $expires->format('Y-m-d H:i:s')]);

            header("Location: services.php?success=1");
            exit;
        }
    }

    if ($type === 'svip') {
        $steamid = trim($_POST['steamid'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $price = 7.00;
        $days = 30;

        if ($saldo >= $price && $steamid && $password) {
            $pdo->prepare("UPDATE forum_users SET wpln = wpln - ? WHERE id = ?")->execute([$price, $user_id]);

            $pdo->prepare("INSERT INTO forum_services (user_id, service_name, type, price, days, started_at, expires_at, steamid, server_password)
                VALUES (?, 'SVIP ONLY DD2', 'server', ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), ?, ?)")
                ->execute([$user_id, $price, $days, $steamid, $password]);

            header("Location: services.php?success=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Kupno usług – uDantego.pl</title>
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-services.css">
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="services-container">
    <h2>🛒 Kupno usług na forum</h2>

    <div class="saldo-box">
        <strong>Twoje saldo:</strong> <?= number_format($saldo, 2) ?> wPLN
        <a href="shop.php" class="btn-topup">💰 Doładuj konto</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-box">Usługa została pomyślnie zakupiona.</div>
    <?php endif; ?>

    <form method="POST" class="service-form" id="forumServiceForm">
        <h3>Wybierz usługę forumową</h3>

        <label for="service_type">Usługa:</label>
        <select name="service_type" id="service_type" required>
            <option value="vip">VIP – 0.20 wPLN / dzień</option>
            <option value="premium">Premium – 0.22 wPLN / dzień</option>
        </select>

        <label for="days">Wybierz liczbę dni: <span id="dayCount">14</span> dni</label>
        <input type="range" name="days" id="days" min="14" max="256" value="14" step="1">
        <div class="price-display">Cena: <span id="priceDisplay">0.00</span> wPLN</div>

        <button type="submit">Zakup usługę</button>
    </form>

    <hr>

    <form method="POST" class="service-form">
        <h3>SVIP – ONLY DD2 [CS 1.6]</h3>

        <input type="hidden" name="service_type" value="svip">

        <label for="steamid">Twój SteamID:</label>
        <input type="text" name="steamid" required placeholder="STEAM_0:X:XXXXXXX">

        <label for="password">Hasło SVIP:</label>
        <input type="text" name="password" required placeholder="hasło do SVIP">

        <p class="note">
            Aby aktywować SVIP w grze CS 1.6, wpisz w konsoli:<br>
            <code>setinfo _pw "twojehasło"</code>
        </p>

        <p><strong>Okres:</strong> 30 dni – <strong>Cena:</strong> 7.00 wPLN</p>

        <button type="submit">Zakup SVIP</button>
    </form>
</div>

<script>
const serviceType = document.getElementById('service_type');
const days = document.getElementById('days');
const dayCount = document.getElementById('dayCount');
const priceDisplay = document.getElementById('priceDisplay');

function updatePrice() {
    const type = serviceType.value;
    const dayVal = parseInt(days.value);
    const rate = type === 'vip' ? 0.20 : 0.22;
    dayCount.innerText = dayVal;
    priceDisplay.innerText = (dayVal * rate).toFixed(2);
}

days.addEventListener('input', updatePrice);
serviceType.addEventListener('change', updatePrice);
window.addEventListener('DOMContentLoaded', updatePrice);
</script>

<?php include 'include/footer.php'; ?>
</body>
</html>
