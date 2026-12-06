<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Witamy na forum</title>
    <link rel="stylesheet" href="assets/styles/style-welcome.css">
    <link rel="stylesheet" href="assets/styles/style.css">
</head>
<body>
    <div class="container">
    <div class="welcome-container">
        <div class="welcome-box">
            <h1>Witaj na naszym forum!</h1>
            <p>Dołącz do społeczności i bądź częścią rozmowy. Zarejestruj się, aby tworzyć tematy, odpowiadać na posty i korzystać z czatu.</p>
            
            <div class="welcome-buttons">
                <a href="register.php" class="btn">Zarejestruj się</a>
                <a href="login.php" class="btn">Zaloguj się</a>
                <a href="rules.php" class="link">Zobacz regulamin forum</a>
            </div>
        </div>
    </div>
    
    <?php include 'include/footer.php'; ?>
    </div>
</body>
</html>