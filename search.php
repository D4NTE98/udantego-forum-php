<?php
session_start();
include 'include/db.php';
include 'include/header.php';

//error_reporting(E_ALL);
//ini_set('display_errors', 1);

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
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style-search.css">
    <title>uDantego.pl - Wyszukiwarka</title>
</head>
<body>
    <?php
        $searchTerm = '';
        $posts = [];

        if (isset($_GET['search']) && trim($_GET['search']) !== '') {
            $searchTerm = trim($_GET['search']);
            
            $query_posts = "
                SELECT forum_posts.*, forum_users.username AS author 
                FROM forum_posts 
                JOIN forum_users ON forum_posts.user_id = forum_users.id 
                WHERE (forum_posts.title LIKE :search OR forum_posts.content LIKE :search)
                ORDER BY forum_posts.created_at DESC
            ";
            $stmt_posts = $pdo->prepare($query_posts);
            $stmt_posts->execute(['search' => "%$searchTerm%"]);
            $posts = $stmt_posts->fetchAll(PDO::FETCH_ASSOC);
        }
    ?>
    <div class="search-container">
        <h2>Wyszukiwanie postów i tematów</h2>
        <form method="get" action="">
            <input type="text" name="search" placeholder="Wpisz frazę do wyszukania" value="<?php echo htmlspecialchars($searchTerm); ?>" required>
            <button type="submit">Szukaj</button>
        </form>

        <?php if ($searchTerm !== ''): ?>
            <h3>Wyniki wyszukiwania dla: <em><?php echo htmlspecialchars($searchTerm); ?></em></h3>
            <?php if (count($posts) > 0): ?>
                <ul class="search-results">
                    <?php foreach ($posts as $post): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($post['title']); ?></strong> 
                            <span> - autor: <?php echo htmlspecialchars($post['author']); ?></span><br>
                            <small>Data utworzenia: <?php echo htmlspecialchars($post['created_at']); ?></small>
                            <p><?php echo nl2br(htmlspecialchars(substr($post['content'], 0, 200))); ?>...</p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>Brak wyników dla podanej frazy.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <?php include 'include/footer.php'; ?>
</body>