<?php
session_start();
require_once 'include/db.php';

if (!isset($_GET['subpost_id']) || !is_numeric($_GET['subpost_id'])) {
    die("Brak ID subposta.");
}

require_once 'include/check_ban.php';

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (!empty($settings['techpause']) && $settings['techpause'] == 1 && basename($_SERVER['PHP_SELF']) !== 'techpause.php' && $_SESSION['account_type'] !== 'admin') {
    header("Location: techpause.php");
    exit;
}

$subpost_id = (int)$_GET['subpost_id'];

// Pobieramy dane subposta
$stmt = $pdo->prepare("SELECT * FROM forum_subposts WHERE id = :id");
$stmt->execute(['id' => $subpost_id]);
$subpost = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subpost) {
    die("Odpowiedź nie istnieje.");
}

// Sprawdzenie uprawnień
$stmt = $pdo->prepare("
    SELECT g.permission_level, u.username
    FROM forum_users u
    JOIN forum_groups g ON u.account_type = g.name
    WHERE u.id = :uid
");
$stmt->execute(['uid' => $_SESSION['user_id']]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SESSION['user_id'] != $subpost['user_id'] && (int)$userData['permission_level'] < 60) {
    die("Brak uprawnień do edycji tej odpowiedzi.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content']);

    if (!empty($content)) {
        $update = $pdo->prepare("UPDATE forum_subposts SET content = :content, updated_at = NOW() WHERE id = :id");
        $update->execute([
            'content' => $content,
            'id' => $subpost_id
        ]);
        header("Location: post.php?post_id=" . $subpost['post_id']);
        exit;
    } else {
        $error = "Treść odpowiedzi nie może być pusta.";
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Edytuj odpowiedź - uDantego.pl</title>
    <link rel="stylesheet" href="assets/styles/style-edit_post.css">
    <script src="https://cdn.tiny.cloud/1/omd0c0h56zsrfmo9t2up4661rsr4admynlsg0unwm8inm5sy/tinymce/8/tinymce.min.js"></script>
</head>
<body>
<h1>Edytuj odpowiedź</h1>
<?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
<form method="post">
    <textarea id="content" name="content"><?= htmlspecialchars($subpost['content']) ?></textarea>
    <br>
    <button type="submit">Zapisz zmiany</button>
</form>

<script>
tinymce.init({
    selector: '#content',
    height: 400,
    menubar: false,
    skin: 'oxide-dark',
    content_css: 'assets/styles/style-editor.css',
    plugins: 'lists link image media emoticons codesample code',
    toolbar: 'undo redo | bold italic underline h1 h2 h3 forecolor fontsize backcolor | alignleft aligncenter alignright | bullist numlist | link image media emoticons | code',
});
</script>
</body>
</html>
