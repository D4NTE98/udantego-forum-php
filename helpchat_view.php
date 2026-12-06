<?php
session_start();
require 'include/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];

$stmt = $pdo->prepare("
    SELECT * FROM forum_helpchat 
    WHERE username = :username 
    ORDER BY created_at DESC
");
$stmt->execute(['username' => $username]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl Historia czatu pomocy</title>
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-helpchat.css">
    <style>
        body {
            background: #121212;
            color: #ddd;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
        }
        .question-box {
            background: #1e1e1e;
            border: 1px solid #333;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 6px;
        }
        .question-box h3 {
            margin: 0 0 10px;
            color: #ff4c4c;
        }
        .question-box .meta {
            font-size: 13px;
            color: #888;
            margin-bottom: 10px;
        }
        .response {
            background: #2c2c2c;
            padding: 10px;
            border-left: 4px solid #4caf50;
            margin-top: 10px;
            border-radius: 4px;
        }
        .status {
            font-size: 13px;
            padding: 3px 6px;
            border-radius: 4px;
            color: #fff;
            display: inline-block;
        }
        .status.open {
            background: #ffc107;
            color: #000;
        }
        .status.closed {
            background: #4caf50;
        }
        h2, h3 {
            text-align: center;
            color: #e74c3c;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <?php include 'include/header.php'; ?>
    <div class="container">
        <h2>Twoje pytania do czatu pomocy</h2>

        <?php if (empty($questions)): ?>
            <p>Nie zadałeś jeszcze żadnych pytań.</p>
        <?php else: ?>
            <?php foreach ($questions as $q): ?>
                <div class="question-box">
                    <h3>Pytanie:</h3>
                    <div class="meta">Zadano: <?= date('d.m.Y H:i', strtotime($q['created_at'])) ?></div>
                    <p><?= nl2br(htmlspecialchars($q['message'])) ?></p>

                    <div class="meta">Status: 
                        <span class="status <?= $q['status'] ?>">
                            <?= $q['status'] === 'closed' ? 'Zamknięte' : 'Oczekuje na odpowiedź' ?>
                        </span>
                    </div>

                    <?php if (!empty($q['response'])): ?>
                        <div class="response">
                            <strong>Odpowiedź moderatora:</strong><br>
                            <?= nl2br(htmlspecialchars($q['response'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php include 'include/footer.php'; ?>
</body>
</html>
