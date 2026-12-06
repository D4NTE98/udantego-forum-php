<?php
session_start();
require_once 'include/db.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare("SELECT ban_reason, ban_date, ban_until FROM forum_users WHERE username = :username AND isBanned = 1");
$stmt->execute(['username' => $username]);
$banInfo = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt2 = $pdo->prepare("SELECT isBanned FROM forum_users WHERE username = :username");
$stmt2->execute(['username' => $_SESSION['username']]);
$isBanned = (int)$stmt2->fetchColumn();

if ($isBanned !== 1) {
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Zbanowany - uDantego.pl</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            margin: 0;
            padding: 0;
            background: linear-gradient(to bottom, #1e1e1e, #121212);
            color: #f0f0f0;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .ban-container {
            background: #1f1f1f;
            border: 1px solid #444;
            padding: 40px;
            border-radius: 12px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.6);
            animation: fadeIn 0.7s ease-out;
        }

        .ban-icon {
            font-size: 60px;
            color: #e74c3c;
            margin-bottom: 20px;
            animation: pulse 1.5s infinite;
        }

        h1 {
            color: #e74c3c;
            margin-bottom: 15px;
            font-size: 28px;
        }

        .ban-info {
            background: #2a2a2a;
            border-radius: 8px;
            padding: 20px;
            text-align: left;
            font-size: 15px;
            line-height: 1.6;
            margin-top: 20px;
        }

        .ban-info strong {
            color: var(--accent, #ff4444);
        }

        .back-home {
            display: inline-block;
            margin-top: 25px;
            padding: 10px 18px;
            background-color: #e74c3c;
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }

        .back-home:hover {
            background-color: #c0392b;
        }

        @keyframes pulse {
            0% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
            100% { transform: scale(1); opacity: 1; }
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 600px) {
        .ban-container {
            padding: 25px 20px;
            max-width: 90%;
        }

        h1 {
            font-size: 22px;
        }

        .ban-icon {
            font-size: 48px;
        }

        .ban-info {
            font-size: 14px;
            padding: 15px;
        }

        .back-home {
            padding: 8px 14px;
            font-size: 14px;
        }
    }

    @media (max-width: 400px) {
        .ban-info {
            font-size: 13px;
        }

        .back-home {
            width: 100%;
            box-sizing: border-box;
        }
    }
    </style>
</head>
<body>

<div class="ban-container">
    <div class="ban-icon"><i class="fas fa-user-slash"></i></div>
    <h1>Dostęp zablokowany</h1>
    <p>Twoje konto <strong><?= htmlspecialchars($username) ?></strong> zostało zbanowane na forum.</p>

    <div class="ban-info">
        <p><strong>Powód bana:</strong> <?= htmlspecialchars($banInfo['ban_reason'] ?? 'Brak podanego powodu.') ?></p>
        <p><strong>Data bana:</strong> <?= isset($banInfo['ban_date']) ? date('d-m-Y H:i', strtotime($banInfo['ban_date'])) : 'Brak danych' ?></p>
        <p><strong>Ban aktywny do:</strong> <?= isset($banInfo['ban_until']) ? date('d-m-Y H:i', strtotime($banInfo['ban_until'])) : 'Dożywotni' ?></p>
    </div>

    <a class="back-home" href="index.php"><i class="fas fa-arrow-left"></i> Wróć do strony głównej</a>
</div>

</body>
</html>
