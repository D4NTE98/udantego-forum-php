<?php require 'auth.php'; require 'config.php'; ?>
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

<div class="container">
    <h2><i class="fa-solid fa-server"></i> Informacje o serwerze</h2>
    <div class="cards">

        <!-- Ogólne info -->
        <div class="card">
            <h3><i class="fa-solid fa-circle-info"></i> Ogólne informacje</h3>
            <?php
            $info = $conn->query("SELECT * FROM udantego_dc_info LIMIT 1")->fetch_assoc();
            ?>
            <ul>
                <li><b>Nazwa:</b> <?= $info['server_name'] ?></li>
                <li><b>Założyciel:</b> <?= $info['owner_name'] ?></li>
                <li><b>Liczba rang:</b> <?= $info['roles_count'] ?></li>
                <li><b>Użytkowników:</b> <?= $info['human_count'] ?></li>
                <li><b>Botów:</b> <?= $info['bot_count'] ?></li>
                <li><b>Kanałów tekstowych:</b> <?= $info['text_channels'] ?></li>
                <li><b>Kanałów głosowych:</b> <?= $info['voice_channels'] ?></li>
                <li><b>Kategorii:</b> <?= $info['categories'] ?></li>
            </ul>
        </div>

        <!-- Role -->
        <div class="card">
            <h3><i class="fa-solid fa-user-tag"></i> Role</h3>
            <ul>
                <?php
                $roles = $conn->query("SELECT * FROM udantego_dc_roles ORDER BY position DESC");
                while($r = $roles->fetch_assoc()) {
                    echo "<li><span style='color:{$r['color']}'>●</span> {$r['name']} (ID: {$r['id']})</li>";
                }
                ?>
            </ul>
        </div>

        <!-- Użytkownicy w rolach -->
        <div class="card">
            <h3><i class="fa-solid fa-users-gear"></i> Przypisania ról</h3>
            <ul>
                <?php
                $roleUsers = $conn->query("SELECT ru.role_id, r.name AS role_name, GROUP_CONCAT(u.username SEPARATOR ', ') AS users
                                           FROM udantego_dc_role_users ru
                                           JOIN udantego_dc_roles r ON r.id = ru.role_id
                                           JOIN udantego_dc_users u ON u.id = ru.user_id
                                           GROUP BY ru.role_id");
                while($ru = $roleUsers->fetch_assoc()) {
                    echo "<li><b>{$ru['role_name']}:</b> {$ru['users']}</li>";
                }
                ?>
            </ul>
        </div>

        <!-- Logi wiadomości -->
        <div class="card">
            <h3><i class="fa-solid fa-message"></i> Logi wiadomości</h3>
            <ul>
                <?php
                $messages = $conn->query("SELECT m.*, u.username FROM udantego_dc_messages m 
                                          LEFT JOIN udantego_dc_users u ON u.id = m.user_id 
                                          ORDER BY m.timestamp DESC LIMIT 10");
                while($msg = $messages->fetch_assoc()) {
                    echo "<li><b>{$msg['username']}:</b> {$msg['content']} <small>({$msg['timestamp']})</small></li>";
                }
                ?>
            </ul>
        </div>

    </div>
</div>
</body>
</html>
