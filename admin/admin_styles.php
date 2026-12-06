<?php
session_start();
require_once '../include/db.php';

// Sprawdzenie, czy użytkownik ma dostęp do panelu admina
if (!isset($_SESSION['username'])) {
    header('Location: ../index.php');
    exit;
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

// Sprawdzenie uprawnień
$query = $pdo->prepare("SELECT account_type FROM forum_users WHERE username = :username");
$query->execute(['username' => $_SESSION['username']]);
$user = $query->fetch(PDO::FETCH_ASSOC);

if (!in_array($user['account_type'], ['owner', 'creator'])) {
    header('Location: admin_index.php');
    exit;
}

// Pobieranie listy plików CSS
$cssDir = '../assets/styles/';
$cssFiles = array_filter(scandir($cssDir), function($file) {
    return pathinfo($file, PATHINFO_EXTENSION) === 'css';
});

// Odczyt zawartości wybranego pliku CSS
$selectedFile = isset($_GET['file']) ? basename($_GET['file']) : '';
$cssContent = '';

if ($selectedFile && in_array($selectedFile, $cssFiles)) {
    $cssContent = file_get_contents($cssDir . $selectedFile);
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zarządzanie stylami</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <link rel="stylesheet" href="../assets/styles/style-code.css">
    <script src="https://cdn.jsdelivr.net/npm/ace-builds/src-min-noconflict/ace.js"></script>
</head>
<body>


    <div class="admin-content">
        <h2>Zarządzanie stylami CSS</h2>

        <form method="GET" class="style-selector">
            <label for="file">Wybierz plik CSS:</label>
            <select name="file" id="file" onchange="this.form.submit()">
                <option value="">-- Wybierz plik --</option>
                <?php foreach ($cssFiles as $file): ?>
                    <option value="<?php echo htmlspecialchars($file); ?>" 
                        <?php echo ($selectedFile === $file) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($file); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>

        <?php if ($selectedFile): ?>
            <h3>Podgląd i edycja: <?php echo htmlspecialchars($selectedFile); ?></h3>
            <form method="POST" action="func/admin_update_styles.php">
                <input type="hidden" name="file" value="<?php echo htmlspecialchars($selectedFile); ?>">
                <div id="editor"><?php echo htmlspecialchars($cssContent); ?></div>
                <textarea name="content" id="css-content" style="display: none;"></textarea>
                <button type="submit">Zapisz zmiany</button>
            </form>
        <?php endif; ?>
    </div>

    <script>
        var editor = ace.edit("editor");
        editor.setTheme("ace/theme/twilight");
        editor.session.setMode("ace/mode/css");

        document.querySelector("form").addEventListener("submit", function() {
            document.getElementById("css-content").value = editor.getValue();
        });
    </script>
</body>
</html>
