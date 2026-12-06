<?php
/*
    @project: d4tech-forum
    @autor: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: admin/admin.php
*/
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);

require '../include/db.php';
session_start();

// Wymaganie zalogowania się jako admin
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$page = $_GET['page'] ?? 'stats';

// Lista dozwolonych zakładek i odpowiadających im plików
$allowed = [
    'stats'         => 'admin_stats.php',
    'categories'    => 'admin_categories.php',
    'users'         => 'admin_users.php',
    'subcategories' => 'admin_subcategories.php',
    'posts'         => 'admin_posts.php',
    'subposts'      => 'admin_subposts.php',
    'groups'        => 'admin_groups.php',
    'badges'        => 'admin_badges.php',
    'logs'          => 'admin_logs.php',
    'accepting'     => 'admin_accepting.php'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - ACP</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <link rel="stylesheet" href="../assets/styles/style-admin_new.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <h2>Panel ACP</h2>
        <ul>
            <li class="<?= $page === 'stats' ? 'active' : '' ?>"><a href="?page=stats" data-tab="stats"><i class="fa-solid fa-chart-bar"></i> Statystyki</a></li>
            <li class="<?= $page === 'users' ? 'active' : '' ?>"><a href="?page=users" data-tab="users"><i class="fa-solid fa-users"></i> Użytkownicy</a></li>
            <li class="<?= $page === 'groups' ? 'active' : '' ?>"><a href="?page=groups" data-tab="groups"><i class="fa-solid fa-user-shield"></i> Grupy</a></li>
            <li class="<?= $page === 'categories' ? 'active' : '' ?>"><a href="?page=categories" data-tab="categories"><i class="fa-solid fa-folder"></i> Kategorie</a></li>
            <li class="<?= $page === 'subcategories' ? 'active' : '' ?>"><a href="?page=subcategories" data-tab="subcategories"><i class="fa-solid fa-folder-tree"></i> Działy</a></li>
            <li class="<?= $page === 'posts' ? 'active' : '' ?>"><a href="?page=posts" data-tab="posts"><i class="fa-solid fa-comments"></i> Tematy</a></li>
            <li class="<?= $page === 'subposts' ? 'active' : '' ?>"><a href="?page=subposts" data-tab="subposts"><i class="fa-solid fa-comment-dots"></i> Posty</a></li>
            <li class="<?= $page === 'badges' ? 'active' : '' ?>"><a href="?page=badges" data-tab="badges"><i class="fa-solid fa-sign"></i> Odznaki</a></li>
            <li class="<?= $page === 'logs' ? 'active' : '' ?>"><a href="?page=logs" data-tab="logs"><i class="fa-solid fa-message"></i> Dziennik</a></li>
            <li class="<?= $page === 'accepting' ? 'active' : '' ?>"><a href="?page=accepting" data-tab="accepting"><i class="fa-solid fa-check"></i> Zatwierdzanie</a></li>
        </ul>

        <div class="admin-userbox" id="adminUserbox">
            <img src="http://udantego.pl/assets/img/default-avatar.jpg" alt="Avatar" class="user-avatar" />
            <div class="user-info">
                <span class="user-name">Wczytywanie..</span>
                <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Wyloguj się</a>
            </div>
        </div>
    </aside>

    <main class="admin-main">
        <?php
        if (isset($allowed[$page])) {
            $filePath = __DIR__ . '/' . $allowed[$page];
            if (file_exists($filePath)) {
                try {
                    include_once $filePath;
                } catch (Throwable $e) {
                    echo "<div style='color:red;padding:10px;'><strong>Błąd w zakładce:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            } else {
                echo "<p style='color:red;'>Plik zakładki nie istnieje.</p>";
            }
        } else {
            echo "<p style='color:red;'>Nie znaleziono strony.</p>";
        }
        ?>
    </main>
</div>

</body>
</html>
