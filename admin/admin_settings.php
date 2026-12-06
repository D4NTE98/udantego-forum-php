<?php
session_start();
require_once 'include/db.php';

if ($_SESSION['account_type'] !== 'admin') {
    die('Brak dostępu.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $christmas = isset($_POST['christmas']) ? 1 : 0;
    $techpause = isset($_POST['techpause']) ? 1 : 0;

    $stmt = $pdo->prepare("UPDATE forum_settings SET setting_value = :value WHERE setting_key = :key");
    $stmt->execute(['value' => $christmas, 'key' => 'christmas']);
    $stmt->execute(['value' => $techpause, 'key' => 'techpause']);
    echo "<p>Ustawienia zapisane!</p>";
}

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
?>

<div class="admin-panel" style="padding: 20px;">
    <h2>Ustawienia forum</h2>
    <form method="POST">
        <label>
            <input type="checkbox" name="christmas" <?= (!empty($settings['christmas']) && $settings['christmas'] == 1) ? 'checked' : '' ?>>
            Włącz efekt świąteczny (płatki śniegu)
        </label><br><br>
        <label>
            <input type="checkbox" name="techpause" <?= (!empty($settings['techpause']) && $settings['techpause'] == 1) ? 'checked' : '' ?>>
            Tryb przerwy technicznej (techpause.php)
        </label><br><br>
        <button type="submit">Zapisz ustawienia</button>
    </form>
</div>


