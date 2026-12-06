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

<?php
$sql = "SELECT * FROM udantego_dc_users";
$result = $conn->query($sql);
?>

<div class="container">
    <h2><i class="fa-solid fa-users"></i> Lista użytkowników</h2>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>NICK</th>
                    <th>PORTFEL</th>
                    <th>PRACE</th>
                    <th>PRZESTĘPSTWA</th>
                    <th>XP</th>
                    <th>POZIOM</th>
                    <th>BANK</th>
                    <th>REJESTRACJA</th>
                    <th>WIADOMOŚCI</th>
                    <th>BAN?</th>
                    <th>WYCISZENIE?</th>
                    <th>WARNÓW</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo $row['username']; ?></td>
                    <td><?php echo number_format($row['wallet']); ?></td>
                    <td><?php echo $row['worked']; ?></td>
                    <td><?php echo $row['crimes']; ?></td>
                    <td><?php echo $row['xp']; ?></td>
                    <td><?php echo $row['level']; ?></td>
                    <td><?php echo number_format($row['bank_balance']); ?></td>
                    <td><?php echo $row['joinDate']; ?></td>
                    <td><?php echo $row['messageCount']; ?></td>
                    <td><?php echo $row['ban_isBanned'] ? "✅" : "❌"; ?></td>
                    <td><?php echo $row['mute_isMuted'] ? "✅" : "❌"; ?></td>
                    <td><?php echo $row['warn_count']; ?></td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>