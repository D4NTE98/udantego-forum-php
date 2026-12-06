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
    <title>uDantegp.pl [ACP] - Dziennik zdarzeń</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
</head>
<body>
    <main class="admin-content">
        <section class="stats">
            <h2>Dziennik zdarzeń</h2>
        </section>
    </main>
</body>
</html>
