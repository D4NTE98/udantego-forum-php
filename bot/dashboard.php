<?php require 'auth.php'; ?>
<!DOCTYPE html>
<html lang="pl">
<head>
<meta charset="UTF-8">
<link rel="stylesheet" href="assets/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<title>uDantego.pl - Discord BOT Panel</title>
</head>
<body>
<nav>
    <div class="nav-left">
        <a href="dashboard.php"><i class="fa-solid fa-gauge"></i> Dashboard</a>
        <a href="users.php"><i class="fa-solid fa-users"></i> Użytkownicy</a>
        <a href="punishs.php"><i class="fa-solid fa-hammer"></i> Kary</a>
        <a href="server.php"><i class="fa-solid fa-server"></i> Serwer</a>
    </div>
    <div class="nav-right">
        <span class="user"><i class="fa-solid fa-user-shield"></i> D4NTE</span>
        <a href="logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Wyloguj</a>
    </div>
</nav>

<?php
$nodeVersion = "v20.11.0";
$ramUsage = "512 MB / 4 GB";
$cpuUsage = "12%";
$uptime = "0 dni 14h 22m";

$apiToken = 'uDantego.pl||API||SECURE||KEY';
$botApiUrl = 'http://discordbot.svpj.link:3000/bot';

function callBotApi($endpoint, $method = 'GET', $data = []) {
    global $apiToken, $botApiUrl;
    $ch = curl_init("$botApiUrl/$endpoint");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Bearer $apiToken", "Content-Type: application/json"]);
    if (!empty($data)) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $result = curl_exec($ch);
    curl_close($ch);
    return json_decode($result, true);
}

if(isset($_POST['action'])) {
    $action = $_POST['action'];
    $response = callBotApi($action, 'POST');
    $message = json_encode($response);
}

$info = callBotApi('info');
?>

<div class="container">
    <h2><i class="fa-solid fa-gauge"></i> uDantego.pl - Discord BOT Panel</h2>

    <div class="cards">
        <div class="card">
            <h3><i class="fa-brands fa-discord"></i> Zarządzanie botem</h3>
            <div class="buttons">
                <button class="btn start" name="action" value="start"><i class="fa-solid fa-play"></i> Start</button>
                <button class="btn stop" name="action" value="stop"><i class="fa-solid fa-stop"></i> Stop</button>
                <button class="btn restart" name="action" value="restart"><i class="fa-solid fa-rotate-right"></i> Restart</button>
            </div>
        </div>

        <div class="card">
            <h3><i class="fa-solid fa-server"></i> Informacje systemowe</h3>
            <ul>
                <li><strong>Node.js:</strong> <?php echo $nodeVersion; ?></li>
                <li><strong>RAM:</strong> <?php echo $ramUsage; ?></li>
                <li><strong>CPU:</strong> <?php echo $cpuUsage; ?></li>
                <li><strong>Uptime:</strong> <?php echo $uptime; ?></li>
            </ul>
        </div>
    </div>
</div>

<script>
document.querySelector(".start").addEventListener("click", () => {
    alert("Bot został uruchomiony!");
});
document.querySelector(".stop").addEventListener("click", () => {
    alert("Bot został zatrzymany!");
});
document.querySelector(".restart").addEventListener("click", () => {
    alert("Bot został zrestartowany!");
});
</script>
</body>
</html>