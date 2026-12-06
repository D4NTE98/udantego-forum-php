<?php
require '../include/db.php';
session_start();

// Wymaganie zalogowania się jako admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantegp.pl [ACP] - Witaj!</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>
    <?php include 'admin.php'; ?>
    <main class="admin-content">
        <section class="stats">
            <h2>uDantego.pl [ACP]</h2>
            <h3>Witamy w systemie administracyjnym, oprogramowanie wspierane przez <a href="https://d4tech.pl" style="color:rgb(236, 235, 235);">D4TECH.pl</a></h3>
        </section>
    </main>
    <?php include '../include/footer.php'; ?>
</body>
</html>
