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
include("config.php");

$users = $conn->query("SELECT id FROM udantego_dc_users")->fetch_all(MYSQLI_ASSOC);


if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'];
    $type = $_POST['type'];
    $reason = $_POST['reason'];
    $duration = $_POST['duration'] ?? null;

    $stmt = $conn->prepare("INSERT INTO udantego_dc_punish_queue (user_id, type, reason, duration) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $type, $reason, $duration);
    $stmt->execute();

    echo "<div class='success'>✅ Kara dodana do kolejki!</div>";
}
?>

<div class="container">
    <div class="punish-box">
        <h2>💀 Nadaj karę użytkownikowi</h2>
        <form method="POST">
            <label>Wybierz użytkownika:</label>
            <select name="user_id" required>
                <?php foreach($users as $u): ?>
                    <option value="<?= $u['id'] ?>"><?= $u['id'] ?></option>
                <?php endforeach; ?>
            </select>

            <label>Typ kary:</label>
            <select name="type" required>
                <option value="warn">Ostrzeżenie</option>
                <option value="mute">Mute</option>
                <option value="ban">Ban</option>
            </select>

            <label>Powód:</label>
            <input type="text" name="reason" required>

            <label>Czas trwania (ms, jeśli dotyczy):</label>
            <input type="text" name="duration">

            <button type="submit">Nadaj karę</button>
        </form>
    </div>
</div>

</body>
</html>