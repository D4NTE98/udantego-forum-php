<?php
/*
    @project: d4tech-forum
    @author: Maciej "D4NTE" W.
    @perms: Nie zezwalam na wykorzystywanie mojego kodu bez mojej zgody.
    @file: category.php
*/
session_start();
require_once 'include/db.php';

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

$subcategory_id = isset($_GET['sub']) ? (int)$_GET['sub'] : 0;

$stmt = $pdo->prepare("SELECT * FROM forum_subcategories WHERE id = :subcategory_id");
$stmt->execute(['subcategory_id' => $subcategory_id]);
$subcategory = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$subcategory) {
    die('Dział nie istnieje');
}

$stmt = $pdo->prepare("SELECT * FROM forum_subcategories WHERE parent_id = :parent_id");
$stmt->execute(['parent_id' => $subcategory_id]);
$childSubcategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT p.*, u.username AS author,
           (SELECT COUNT(*) FROM forum_subposts WHERE post_id = p.id) AS reply_count,
           (SELECT fg.style FROM forum_groups fg WHERE fg.name = u.account_type) AS author_style
    FROM forum_posts p
    JOIN forum_users u ON p.user_id = u.id
    WHERE p.subcategory_id = :subcategory_id
    ORDER BY p.created_at DESC
");
$stmt->execute(['subcategory_id' => $subcategory_id]);
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$can_create_post = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Tematy w dziale <?= htmlspecialchars($subcategory['name']) ?></title>
    <link rel="stylesheet" href="assets/styles/style.css">
</head>
<body>
<?php include 'include/header.php'; ?>
<div class="content-posts">
    <h2><?= htmlspecialchars($subcategory['name']) ?></h2>
    <p><?= htmlspecialchars($subcategory['description']) ?></p>

    <?php if (!empty($childSubcategories)): ?>
        <div class="subcategory-children-list">
            <h3>Poddziały:</h3>
            <ul>
                <?php foreach ($childSubcategories as $child): ?>
                    <li>
                        <a href="category.php?sub=<?= $child['id']; ?>">
                            <?php if (!empty($child['icon'])): ?>
                                <i class="<?= htmlspecialchars($child['icon']); ?>"></i>
                            <?php endif; ?>
                            <?= htmlspecialchars($child['name']) ?>
                        </a> — <?= htmlspecialchars($child['description']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="posts-list">
        <?php if (count($posts) > 0): ?>
            <?php foreach ($posts as $post): ?>
                <?php
                    $tagStmt = $pdo->prepare("
                        SELECT t.name, t.color
                        FROM forum_tags t
                        JOIN forum_thread_tags tt ON t.id = tt.tag_id
                        WHERE tt.thread_id = ?
                    ");
                    $tagStmt->execute([$post['id']]);
                    $tags = $tagStmt->fetchAll();
                ?>
                <div class="post-tile">
                    <div class="post-title">
                        <a href="post.php?post_id=<?= $post['id']; ?>">
                            <?= htmlspecialchars($post['title']) ?>
                        </a>
                        <?php if (!empty($tags)): ?>
                            <div class="thread-tags">
                                <?php foreach ($tags as $tag): ?>
                                    <span class="tag" style="background: <?= htmlspecialchars($tag['color']) ?>">
                                        <?= htmlspecialchars($tag['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="post-meta">
                        <span class="post-author" style="<?= $post['author_style'] ?? 'color:gray;' ?>">
                            <?= htmlspecialchars($post['author']) ?>
                        </span>
                        <span class="post-date"><?= htmlspecialchars($post['created_at']) ?></span>
                        <span class="post-replies"><?= (int)$post['reply_count'] ?> odp.</span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Brak tematów w tym dziale.</p>
        <?php endif; ?>
    </div>

    <?php if ($can_create_post): ?>
        <div class="create-post">
            <a href="create_post.php?sub=<?= $subcategory_id; ?>" class="button">➕ Stwórz nowy temat</a>
        </div>
    <?php endif; ?>
</div>
<?php include 'include/footer.php'; ?>

</body>
</html>
