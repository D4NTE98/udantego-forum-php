<?php
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
session_start();
require_once 'include/db.php';
require_once 'func/parser.php';

$post_id = isset($_GET['post_id']) ? intval($_GET['post_id']) : null;
if (!$post_id) {
    die("Nie podano ID posta.");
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

$query = "SELECT p.*, u.username, u.avatar, u.reputation, u.account_type 
          FROM forum_posts p 
          JOIN forum_users u ON p.user_id = u.id 
          WHERE p.id = :post_id";
$stmt = $pdo->prepare($query);
$stmt->execute(['post_id' => $post_id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post) {
    die("Post nie został znaleziony.");
}

$query_subposts = "SELECT forum_subposts.*, forum_users.username, forum_users.avatar 
                   FROM forum_subposts 
                   JOIN forum_users ON forum_subposts.user_id = forum_users.id 
                   WHERE forum_subposts.post_id = :post_id 
                   ORDER BY forum_subposts.created_at ASC";
$stmt_subposts = $pdo->prepare($query_subposts);
$stmt_subposts->execute(['post_id' => $post_id]);
$subposts = $stmt_subposts->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subpost'])) {
    $content = trim($_POST['subpost_content']);

    if (!empty($content) && isset($_SESSION['user_id'])) {

        $stmt = $pdo->prepare("SELECT is_accepted FROM forum_users WHERE username = :username");
        $stmt->execute(['username' => $_SESSION['username']]);
        $isAccepted = (int)$stmt->fetchColumn();

        if ($isAccepted === 0) {
            echo "<div class='error-message'>Nie możesz korzystać z tej funkcji, dopóki Twoje konto nie zostanie zaakceptowane przez administrację.</div>";
            exit;
        }

        $addSubpostQuery = "INSERT INTO forum_subposts (post_id, user_id, content, created_at) VALUES (:post_id, :user_id, :content, NOW())";
        $addSubpostStmt = $pdo->prepare($addSubpostQuery);
        $addSubpostStmt->execute([
            'post_id' => $post_id,
            'user_id' => $_SESSION['user_id'],
            'content' => $content,
        ]);
        header("Location: post.php?post_id=$post_id");
        exit;
    }
}

if (isset($_SESSION['user_id'])) {
    $checkView = $pdo->prepare("SELECT COUNT(*) FROM forum_post_views WHERE post_id = :post_id AND user_id = :user_id");
    $checkView->execute(['post_id' => $post_id, 'user_id' => $_SESSION['user_id']]);
    $alreadyViewed = $checkView->fetchColumn();

    if (!$alreadyViewed) {
        $insertView = $pdo->prepare("INSERT INTO forum_post_views (post_id, user_id) VALUES (:post_id, :user_id)");
        $insertView->execute(['post_id' => $post_id, 'user_id' => $_SESSION['user_id']]);
    }
}

$viewersStmt = $pdo->prepare("SELECT u.username, v.viewed_at 
    FROM forum_post_views v 
    JOIN forum_users u ON v.user_id = u.id 
    WHERE v.post_id = :post_id 
    ORDER BY v.viewed_at DESC");
$viewersStmt->execute(['post_id' => $post_id]);
$viewers = $viewersStmt->fetchAll(PDO::FETCH_ASSOC);

$userPermissionLevel = 0;

if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT g.permission_level FROM forum_users u 
                           JOIN forum_groups g ON u.account_type = g.name 
                           WHERE u.id = :user_id LIMIT 1");
    $stmt->execute(['user_id' => $_SESSION['user_id']]);
    $userPermissionLevel = (int) $stmt->fetchColumn();
}

// Pobierz listę działów i poddziałów - tak samo jak w poprzednim move_post.php
$subcategories = $pdo->query("
    SELECT id, name, parent_id 
    FROM forum_subcategories 
    ORDER BY parent_id ASC, name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$categories = [];
foreach ($subcategories as $row) {
    if ((int)$row['parent_id'] === 0) {
        $categories[$row['id']] = [
            'name' => $row['name'],
            'subs' => []
        ];
    } else {
        if (isset($categories[$row['parent_id']])) {
            $categories[$row['parent_id']]['subs'][] = [
                'id' => $row['id'],
                'name' => $row['name']
            ];
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style-posts.css">
    <link rel="stylesheet" href="assets/styles/style-subposts.css">
    <script src="https://cdn.tiny.cloud/1/omd0c0h56zsrfmo9t2up4661rsr4admynlsg0unwm8inm5sy/tinymce/8/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>

    <title>uDantego.pl - Temat - <?php echo htmlspecialchars($post['title']); ?></title>
    <script>
        document.querySelectorAll('.reputation-form').forEach(form => {
            form.addEventListener('submit', async e => {
                e.preventDefault();
                const formData = new FormData(form);
                const response = await fetch('/reputation.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                showToast(result.message, result.status);
            });
        });

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = 'toast ' + (type === 'error' ? 'toast-error' : 'toast-success');
            toast.textContent = message;
            document.body.appendChild(toast);
            setTimeout(() => toast.remove(), 4000);
        }
    </script>
</head>
<body>
<?php include 'include/header.php'; ?>

<div class="post-header-bar">
    <h1 class="post-page-title"><?= htmlspecialchars($post['title']) ?></h1>
    <button id="showViewersBtn" class="viewers-btn">👁️ Kto przeglądał</button>
</div>

<div class="post-container">
    <aside class="post-sidebar">
        <?php
        $groupStmt = $pdo->prepare("SELECT style, visualName FROM forum_groups WHERE name = :name");
        $groupStmt->execute(['name' => $post['account_type']]);
        $group = $groupStmt->fetch(PDO::FETCH_ASSOC);

        $postAuthorId = $post['user_id'];
        $userStmt = $pdo->prepare("SELECT u.username, u.avatar, u.reputation, u.gender, u.status, u.location, u.discord, u.steam, u.instagram, u.tiktok, u.created_at, 
                                    (SELECT COUNT(*) FROM forum_posts WHERE user_id = u.id) AS total_posts,
                                    (SELECT COUNT(*) FROM forum_subposts WHERE user_id = u.id) AS total_replies,
                                    g.style, g.visualName 
                                FROM forum_users u 
                                LEFT JOIN forum_groups g ON u.account_type = g.name 
                                WHERE u.id = :user_id");
        $userStmt->execute(['user_id' => $postAuthorId]);
        $postUser = $userStmt->fetch(PDO::FETCH_ASSOC);

        ?>
        
         <div class="user-info">
            <img src="<?= htmlspecialchars($postUser['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar" class="avatar">

            <h3 class="username">
                <a href="profile.php?username=<?= urlencode($postUser['username']) ?>" style="<?= htmlspecialchars($postUser['style']) ?>">
                    <?= htmlspecialchars($postUser['username']) ?>
                </a>
            </h3>

            <p class="user-group" style="<?= htmlspecialchars($postUser['style']) ?>">
                <?= htmlspecialchars($postUser['visualName'] ?? 'Użytkownik') ?>
            </p>

            <ul class="user-details">
                <li><strong>Reputacja:</strong> <?= (int)$postUser['reputation'] ?></li>
                <li><strong>Tematy:</strong> <?= $postUser['total_posts'] ?></li>
                <li><strong>Odpowiedzi:</strong> <?= $postUser['total_replies'] ?></li>
                <li><strong>Dołączył:</strong> <?= date('d.m.Y', strtotime($postUser['created_at'])) ?></li>
                <li>
                    <strong>Status:</strong> 
                        <?php
                            switch ($postUser['status']) {
                                case 'online':
                                    echo 'Dostępny(a)';
                                    break;
                                case 'offline':
                                    echo 'Niedostępny(a)';
                                    break;
                                case 'away':
                                    echo 'Zaraz wracam';
                                    break;
                                case 'coding':
                                    echo 'Pracuje nad forum';
                                    break;
                                default:
                                    echo 'Nie ustawiono';
                            }
                        ?>
                    </li>
                <li><strong>Płeć:</strong> <?= $postUser['gender'] === 'male' ? 'Mężczyzna' : ($postUser['gender'] === 'female' ? 'Kobieta' : 'Nieokreślono') ?></li>
                <li><strong>Lokalizacja:</strong> <?= htmlspecialchars($postUser['location'] ?: 'Nieokreślono') ?></li>
            </ul>

            <div class="user-socials">
                <?php if (!empty($postUser['discord'])): ?>
                    <a href="https://discord.com/users/<?= htmlspecialchars($postUser['discord']) ?>" target="_blank" title="Discord">
                        <i class="fab fa-discord"></i>
                    </a>
                <?php endif; ?>
                <?php if (!empty($postUser['steam'])): ?>
                    <a href="<?= htmlspecialchars($postUser['steam']) ?>" target="_blank" title="Steam">
                        <i class="fab fa-steam"></i>
                    </a>
                <?php endif; ?>
                <?php if (!empty($postUser['instagram'])): ?>
                    <a href="<?= htmlspecialchars($postUser['instagram']) ?>" target="_blank" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                <?php endif; ?>
                <?php if (!empty($postUser['tiktok'])): ?>
                    <a href="<?= htmlspecialchars($postUser['tiktok']) ?>" target="_blank" title="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </aside>


    <main class="post-content" id="postContent">
        <h1 class="post-title">
            <?php echo htmlspecialchars($post['title']); ?>
        </h1>

        <div class="post-body">
            <?= $post['content'] ?>
        </div>

        <div class="post-meta">
            <small>
                Dodano: <?= date("d.m.Y H:i", strtotime($post['created_at'])) ?>
                <?php if (!empty($post['updated_at'])): ?>
                    — <em>Edytowano: <?= date("d.m.Y H:i", strtotime($post['updated_at'])) ?></em>
                <?php endif; ?>
            </small>

            <?php if ($userPermissionLevel >= 60): ?>
            <div class="admin-buttons">
                <?php if ($post['closed'] == 1): ?>
                    <a href="func/open_topic.php?post_id=<?= $post['id'] ?>" class="btn btn-green">Otwórz</a>
                <?php else: ?>
                    <a href="func/close_topic.php?post_id=<?= $post['id'] ?>" class="btn btn-red">Zamknij</a>
                <?php endif; ?>

                <!--<a href="func/move.php?post_id=<?= $post['id'] ?>" class="btn btn-blue">Przenieś</a>-->
                <button id="openMoveModal" class="btn btn-blue" style="margin-top:20px;">Przenieś temat</button>
                <a href="func/hide_post.php?post_id=<?= $post['id'] ?>" class="btn btn-orange">Ukryj</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($post['attachments'])): ?>
            <div class="post-attachments">
                <h3>Załączniki:</h3>
                <ul>
                    <?php foreach (json_decode($post['attachments'], true) as $file): ?>
                        <?php 
                            $ext = pathinfo($file, PATHINFO_EXTENSION);
                            $isImage = in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
                        ?>
                        <li>
                            <?php if ($isImage): ?>
                                <a href="uploads/<?= htmlspecialchars($file) ?>" target="_blank">
                                    <img src="uploads/<?= htmlspecialchars($file) ?>" alt="Załącznik" style="max-height: 120px; border-radius: 5px; margin: 5px;">
                                </a>
                            <?php else: ?>
                                <a href="uploads/<?= htmlspecialchars($file) ?>" target="_blank"><?= htmlspecialchars($file) ?></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($_SESSION['user_id'] == $post['user_id'] || $userPermissionLevel >= 60): ?>
            <a href="edit_post.php?post_id=<?= $post_id ?>" class="edit-button">Edytuj temat</a>
        <?php endif; ?>

        <?php if (isset($_SESSION['username']) && $_SESSION['username'] !== $post['author']): ?>
            <form method="post" action="reputation.php">
                <input type="hidden" name="to_username" value="<?= htmlspecialchars($post['author']) ?>">
                <input type="hidden" name="post_id" value="<?= (int)$post_id ?>">
                <input type="hidden" name="post_type" value="post">
                <button type="submit">👍 Daj reputację</button>
                <div id="toast" style="display:none;"></div>
            </form>
        <?php endif; ?>

        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="report.php?type=post&id=<?= $post['id'] ?>" class="btn btn-orange" style="margin-top:10px;">Zgłoś temat</a>
        <?php endif; ?>
    </main>
</div>

<div class="subposts-container">
    <?php foreach ($subposts as $subpost): ?>
        <div class="subpost-wrapper">
           <div class="subpost-sidebar">
                <?php if (isset($subpost['status']) && $subpost['status'] === 'hidden'): ?>
                    <img src="assets/img/anonim.jpg" 
                        class="subpost-avatar" 
                        alt="Ukryty avatar" 
                        style="border-radius: 50%; width: 60px; height: 60px;">
                    <h4 class="subpost-username" style="color: gray; font-style: italic;">
                        Odpowiedź ukryta
                    </h4>
                    <p class="subpost-group" style="color: gray; font-style: italic;">
                        uDantego.pl
                    </p>
                <?php else: ?>
                    <?php
                        $stmt = $pdo->prepare("SELECT * FROM forum_users WHERE username = :username LIMIT 1");
                        $stmt->execute(['username' => $subpost['username']]);
                        $subUser = $stmt->fetch(PDO::FETCH_ASSOC);

                        $groupStmt = $pdo->prepare("SELECT style, visualName FROM forum_groups WHERE name = :group");
                        $groupStmt->execute(['group' => $subUser['account_type']]);
                        $group = $groupStmt->fetch(PDO::FETCH_ASSOC);
                    ?>
                    <img src="<?= htmlspecialchars($subUser['avatar'] ?? 'assets/img/default-avatar.jpg') ?>" 
                        class="subpost-avatar" 
                        alt="Avatar" 
                        style="border-radius: 50%; width: 60px; height: 60px;">
                    <h4 class="subpost-username" style="<?= htmlspecialchars($group['style'] ?? '') ?>">
                        <a href="profile.php?username=<?= urlencode($subUser['username']) ?>" 
                        style="<?= htmlspecialchars($group['style'] ?? '') ?>">
                            <?= htmlspecialchars($subUser['username']) ?>
                        </a>
                    </h4>
                    <p class="subpost-group" style="<?= htmlspecialchars($group['style'] ?? 'color: gray;') ?>">
                        <?= htmlspecialchars($group['visualName'] ?? 'Użytkownik') ?>
                    </p>

                    <ul class="user-details">
                        <li><strong>Reputacja:</strong> <?= (int)$subUser['reputation'] ?></li>
                        <li><strong>Tematy:</strong> <?= $subUser['total_posts'] ?></li>
                        <li><strong>Odpowiedzi:</strong> <?= $subUser['total_replies'] ?></li>
                        <li><strong>Dołączył:</strong> <?= date('d.m.Y', strtotime($subUser['created_at'])) ?></li>
                        <li><strong>Status:</strong>
                            <?php
                                switch ($subUser['status']) {
                                    case 'online': echo 'Dostępny(a)'; break;
                                    case 'offline': echo 'Niedostępny(a)'; break;
                                    case 'away': echo 'Zaraz wracam'; break;
                                    case 'coding': echo 'Pracuje nad forum'; break;
                                    default: echo 'Nie ustawiono';
                                }
                            ?>
                        </li>
                        <li><strong>Płeć:</strong>
                            <?= $subUser['gender'] === 'male' ? 'Mężczyzna' : ($subUser['gender'] === 'female' ? 'Kobieta' : 'Nieokreślono') ?>
                        </li>
                        <li><strong>Lokalizacja:</strong> <?= htmlspecialchars($subUser['location'] ?: 'Nieokreślono') ?></li>
                    </ul>

                    <?php if (!empty($subUser['discord']) || !empty($subUser['steam']) || !empty($subUser['instagram']) || !empty($subUser['tiktok'])): ?>
                        <div class="user-socials">
                            <?php if (!empty($subUser['discord'])): ?>
                                <a href="https://discord.com/users/<?= htmlspecialchars($subUser['discord']) ?>" target="_blank" title="Discord">
                                    <i class="fab fa-discord"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($subUser['steam'])): ?>
                                <a href="<?= htmlspecialchars($subUser['steam']) ?>" target="_blank" title="Steam">
                                    <i class="fab fa-steam"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($subUser['instagram'])): ?>
                                <a href="<?= htmlspecialchars($subUser['instagram']) ?>" target="_blank" title="Instagram">
                                    <i class="fab fa-instagram"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($subUser['tiktok'])): ?>
                                <a href="<?= htmlspecialchars($subUser['tiktok']) ?>" target="_blank" title="TikTok">
                                    <i class="fab fa-tiktok"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="subpost-content">
                <div class="subpost-body">
                    <?php if (isset($subpost['status']) && $subpost['status'] === 'hidden'): ?>
                        <em style="color: gray; font-style: italic;">Ta odpowiedź została ukryta przez moderatora.</em>
                    <?php else: ?>
                        <?= $subpost['content'] ?>
                    <?php endif; ?>
                </div>
                <div class="subpost-meta">
                    <span class="subpost-timestamp"><?= htmlspecialchars($subpost['created_at']) ?></span>

                    <?php if (!empty($subpost['updated_at'])): ?>
                        — <em>Edytowano: <?= date("d.m.Y H:i", strtotime($subpost['updated_at'])) ?></em>
                    <?php endif; ?>

                    <?php if (empty($subpost['hidden'])): ?>
                        <?php if ($_SESSION['user_id'] == $subpost['user_id'] || $userPermissionLevel >= 60): ?>
                            <a href="edit_subpost.php?subpost_id=<?= $subpost['id'] ?>" class="subpost-edit-btn">Edytuj odpowiedź</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($userPermissionLevel >= 60 && empty($subpost['hidden'])): ?>
                    <div class="admin-buttons">
                        <a href="func/hide_subpost.php?subpost_id=<?= $subpost['id'] ?>" class="btn btn-orange">Ukryj</a>
                    </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['username']) && $_SESSION['username'] !== $subpost['username'] && empty($subpost['hidden'])): ?>
                        <form method="post" action="reputation.php">
                            <input type="hidden" name="to_username" value="<?= htmlspecialchars($subpost['username']) ?>">
                            <input type="hidden" name="post_id" value="<?= (int)$subpost['id'] ?>">
                            <input type="hidden" name="post_type" value="subpost">
                            <button type="submit" class="subpost-rep-btn">👍 Daj reputację</button>
                        </form>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="report.php?type=subpost&id=<?= $subpost['id'] ?>" class="btn btn-orange" style="margin-left: 10px;">Zgłoś odpowiedź</a>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="add-subpost-container">
    <?php if (!isset($_SESSION['user_id'])): ?>
        <p class="info-message">Zaloguj się, aby dodać odpowiedź.</p>

    <?php else: ?>
        <?php
            $userPermissionLevel = 0;

            if (isset($_SESSION['user_id'])) {
                $permStmt = $pdo->prepare("
                    SELECT g.permission_level
                    FROM forum_users u
                    JOIN forum_groups g ON u.account_type = g.name
                    WHERE u.id = :uid
                ");
                $permStmt->execute(['uid' => $_SESSION['user_id']]);
                $userPermissionLevel = (int)($permStmt->fetchColumn() ?? 0);
            }
        ?>

        <?php if ($post['closed'] == 1 && $userPermissionLevel < 60): ?>
            <p class="info-message">Ten temat jest zamknięty – tylko uprawnieni użytkownicy mogą odpowiadać.</p>>

        <?php else: ?>
            <form method="post" class="add-subpost-reply">
                <h2>Dodaj odpowiedź</h2>
                <textarea id="subpost_content" name="subpost_content"></textarea>
                <button type="submit" name="add_subpost">Dodaj odpowiedź</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div id="viewersModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h3>Użytkownicy, którzy przeglądali ten temat</h3>
    <ul class="viewers-list">
        <?php foreach ($viewers as $viewer): ?>
            <li>
                <strong><?= htmlspecialchars($viewer['username']) ?></strong> —
                <span><?= htmlspecialchars($viewer['viewed_at']) ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
  </div>
</div>

<!-- Modal -->
<div id="moveModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%;
    background:rgba(0,0,0,0.5); align-items:center; justify-content:center;">

  <div style="background:#212121; padding:20px; border-radius:12px; max-width:400px; width:90%; color: #fff;">
    <h2>Przenieś temat</h2>
    <form id="moveForm">
      <label for="subcategorySelect">Wybierz nowy dział/poddział:</label>
      <select id="subcategorySelect" name="subcategory_id" required style="width:100%; padding:8px; margin-top:8px; border-radius:6px; border:1px solid #ccc; background-color: #121212;">
        <?php foreach ($categories as $cat_id => $cat): ?>
          <optgroup label="<?= htmlspecialchars($cat['name']) ?>">
            <option value="<?= $cat_id ?>"><?= htmlspecialchars($cat['name']) ?> (Dział główny)</option>
            <?php foreach ($cat['subs'] as $sub): ?>
              <option value="<?= $sub['id'] ?>">↳ <?= htmlspecialchars($sub['name']) ?></option>
            <?php endforeach; ?>
          </optgroup>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="post_id" value="<?= $post_id ?>">
      <div style="margin-top:15px; text-align:right;">
        <button type="button" id="closeMoveModal" style="margin-right:10px;">Anuluj</button>
        <button type="submit" style="background:#ff4c4c; color:#fff; border:none; padding:8px 15px; border-radius:6px; cursor:pointer;">Przenieś</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('showViewersBtn').addEventListener('click', function () {
    document.getElementById('viewersModal').style.display = 'flex';
});

document.querySelector('.modal .close').addEventListener('click', function () {
    document.getElementById('viewersModal').style.display = 'none';
});

window.addEventListener('click', function (e) {
    if (e.target === document.getElementById('viewersModal')) {
        document.getElementById('viewersModal').style.display = 'none';
    }
});

const openBtn = document.getElementById('openMoveModal');
const modal = document.getElementById('moveModal');
const closeBtn = document.getElementById('closeMoveModal');
const form = document.getElementById('moveForm');

openBtn.addEventListener('click', () => {
  modal.style.display = 'flex';
});

closeBtn.addEventListener('click', () => {
  modal.style.display = 'none';
});

form.addEventListener('submit', e => {
  e.preventDefault();
  const formData = new FormData(form);

  fetch('func/move_post.php', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if(data.success) {
      alert('Temat został przeniesiony.');
      modal.style.display = 'none';
      location.reload();
    } else {
      alert('Błąd: ' + data.message);
    }
  })
  .catch(() => alert('Wystąpił błąd sieci.'));
});
</script>


<br>
<?php include 'include/footer.php'; ?>
<script>
function adjustSidebarHeight() {
  const sidebar = document.getElementById('postSidebar');
  const content = document.getElementById('postContent');

  if (sidebar && content) {
    sidebar.style.height = content.offsetHeight + 'px';
  }
}

window.addEventListener('load', adjustSidebarHeight);

window.addEventListener('resize', adjustSidebarHeight);
</script>

<script>
tinymce.init({
    selector: '#subpost_content',
    height: 400,
    menubar: false,
    plugins: 'lists link image media emoticons codesample code',
    toolbar: 'undo redo | bold italic underline h1 h2 h3 forecolor fontsize backcolor | alignleft aligncenter alignright | bullist numlist | link image media emoticons | code',
    skin: 'oxide-dark',
    content_css: 'assets/styles/style-editor.css',
    branding: false,
    placeholder: 'Wprowadź treść posta...',
    images_upload_url: 'func/upload_image.php',
    automatic_uploads: true,
    file_picker_types: 'image',
    images_upload_handler: function (blobInfo, success, failure) {
        const formData = new FormData();
        formData.append('file', blobInfo.blob(), blobInfo.filename());

        fetch('func/upload_image.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(json => success(json.location))
        .catch(() => failure('Upload failed'));
    }
});
</script>

</body>
</html>