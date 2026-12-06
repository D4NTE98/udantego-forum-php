<?php
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
session_start();

require_once 'include/db.php';
require_once 'func/groups.php';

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

$username = $_GET['username'] ?? $_SESSION['username'] ?? null;

if (!$username) {
    header("Location: index.php");
    echo "Nie podano użytkownika.";
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "Użytkownik nie został znaleziony.";
    exit;
}

$query_group = $pdo->prepare("
    SELECT style, visualName, name
    FROM forum_groups 
    WHERE name = :name
");
$query_group->execute(['name' => $user['account_type']]);
$group = $query_group->fetch(PDO::FETCH_ASSOC);

$postsStmt = $pdo->prepare("SELECT COUNT(*) FROM forum_posts WHERE author = :username");
$postsStmt->execute(['username' => $username]);
$postCount = $postsStmt->fetchColumn();

$subpostsStmt = $pdo->prepare("SELECT COUNT(*) FROM forum_subposts WHERE author = :username");
$subpostsStmt->execute(['username' => $username]);
$subpostCount = $subpostsStmt->fetchColumn();

$recentPostsStmt = $pdo->prepare("SELECT id, title, created_at FROM forum_posts WHERE author = :username ORDER BY created_at DESC LIMIT 5");
$recentPostsStmt->execute(['username' => $username]);
$recentPosts = $recentPostsStmt->fetchAll(PDO::FETCH_ASSOC);

$avatar = !empty($user['avatar']) ? $user['avatar'] : 'assets/img/default-avatar.jpg';
$background = !empty($user['background']) ? $user['background'] : 'assets/img/default-bg.jpg';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['follow'])) {
    $loggedInUser = $_SESSION['username'];
    if ($loggedInUser !== $username) {
        $followers = !empty($user['followers']) ? explode(',', $user['followers']) : [];

        if (!in_array($loggedInUser, $followers)) {
            $followers[] = $loggedInUser;
            $newFollowers = implode(',', $followers);
            $updateStmt = $pdo->prepare("UPDATE forum_users SET followers = :followers WHERE username = :username");
            $updateStmt->execute(['followers' => $newFollowers, 'username' => $username]);

            header("Location: profile.php?username=" . urlencode($username));
            exit;
        }
    }
}

$stmt = $pdo->prepare("
    SELECT u.username, u.avatar, u.background
    FROM forum_profile_views v
    JOIN forum_users u ON v.viewer_id = u.id
    WHERE v.viewed_id = (SELECT id FROM forum_users WHERE username = :username)
    ORDER BY v.viewed_at DESC
    LIMIT 20
");
$stmt->execute(['username' => $username]);
$profileVisitors = $stmt->fetchAll(PDO::FETCH_ASSOC);

//require_once 'func/notify.php';


$stmt = $pdo->prepare("SELECT * FROM forum_warnings WHERE warned_user = :username ORDER BY created_at DESC");
$stmt->execute(['username' => $user['username']]);
$warnings = $stmt->fetchAll();

$badgeQuery = $pdo->prepare("
    SELECT fb.name, fb.description, fb.icon
    FROM forum_user_badges fub
    JOIN forum_badges fb ON fub.badge_id = fb.id
    WHERE fub.user_id = :uid
");
$badgeQuery->execute(['uid' => $user['id']]);
$badges = $badgeQuery->fetchAll(PDO::FETCH_ASSOC);

$currentLevel = (int)($user['level'] ?? 1);
$currentExp = (int)($user['exp'] ?? 0);
$nextLevelExp = $currentLevel * 100;

$progressPercent = min(100, round(($currentExp / $nextLevelExp) * 100));

function getUserGroup(PDO $pdo, string $username): array {
    $stmt = $pdo->prepare("SELECT style, visualName, icon, icon_animation FROM forum_groups WHERE name = (SELECT account_type FROM forum_users WHERE username = :username)");
    $stmt->execute(['username' => $username]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['style' => '', 'visualName' => 'Użytkownik'];
}


?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/styles/style-profile.css">
    <title>uDantego.pl - Profil - <?= htmlspecialchars($user['username']) ?></title>
    <script>
        function toggleVisitorsModal() {
            const modal = document.getElementById("visitors-modal");
            if (!modal) return;
            modal.style.display = modal.style.display === "block" ? "none" : "block";
        }
    </script>

</head>
<body>
    <?php include 'include/header.php'; ?>

    <?php if (isset($_GET['steam'])):
        $msg = [
            'ok'           => 'Połączono konto Steam.',
            'refreshed'    => 'Odświeżono dane ze Steam.',
            'disconnected' => 'Odłączono konto Steam.',
            'error'        => 'Nie udało się połączyć ze Steam. Spróbuj ponownie.'
        ];
        $type = $_GET['steam'] === 'error' ? 'error' : 'success';
        if (isset($msg[$_GET['steam']])): ?>
            <div class="alert alert-<?= $type ?>"><?= $msg[$_GET['steam']] ?></div>
        <?php endif;
    endif; ?>



    <div class="profile-container">
        <div class="profile-header">
            <div class="background" style="background-image: url('<?php echo htmlspecialchars($background); ?>');"></div>

            <div class="avatar">
                <img src="<?php echo htmlspecialchars($avatar); ?>" alt="Avatar">
                <?php 
                switch ($user['status']) {
                    case 'online':
                        $statusClass = 'online';
                        break;
                    case 'away':
                        $statusClass = 'away';
                        break;
                    case 'coding':
                        $statusClass = 'coding';
                        break;
                    case 'offline':
                    default:
                        $statusClass = 'offline';
                        break;
                }
                ?>
                <span class="status-dot <?= $statusClass ?>"></span>
            </div>

            <div class="header-actions">
                <?php
                    $hasSteam = !empty($profileUser['steam_id']);
                ?>
                <?php if ($_SESSION['username'] === $user['username']): ?>
                    <?php if ($_SESSION['username'] === $user['username']): ?>
                    <a href="edit_profile.php" class="button">Edytuj profil</a>
                <?php else: ?>
                    <form method="POST" class="follow-form">
                        <button type="submit" name="follow" class="button">Obserwuj</button>
                    </form>
                <?php endif; ?>
                <a href="#" class="button" onclick="toggleVisitorsModal()">👀 Odwiedzający</a>
                <?php endif; ?>

                 <?php if ($_SESSION['username'] === $user['username'] && !$hasSteam): ?>
                    <a class="button button-steam" href="/auth/steam.php" title="Połącz konto ze Steam">
                    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" style="vertical-align:-2px;margin-right:6px">
                        <path fill="currentColor" d="M7.5 14.1 5 13.2A7.5 7.5 0 1 1 20 9.5a4.5 4.5 0 0 1-4.45 4.5h-.05l-2.94 1.78a3.1 3.1 0 1 1-5.06-1.68Zm1.34 3.38a1.9 1.9 0 1 0 0-3.8a1.9 1.9 0 0 0 0 3.8ZM15.55 6a3.5 3.5 0 1 0 0 7a3.5 3.5 0 0 0 0-7Zm0 1.3a2.2 2.2 0 1 1 0 4.4a2.2 2.2 0 0 1 0-4.4Z"/>
                    </svg>
                    Połącz ze Steam
                    </a>
                <?php endif; ?>

                <?php if ($_SESSION['username'] === $user['username'] && $hasSteam): ?>
                    <a class="button button-steam" href="/profile_sync_steam.php" title="Odśwież dane ze Steam">Odśwież Steam</a>
                    <a class="button button-steam-ghost" href="/auth/steam_disconnect.php" title="Odłącz Steam">Odłącz</a>
                <?php endif; ?>
            </div>

            <div class="user-info">
                <h1 class="username"><?php echo renderUsername($pdo, $user['username']); ?></h1>
            </div>

            <div class="info-strip">
                <div><strong>Postów:</strong> <?= $postCount ?></div>
                <div><strong>Rejestracja:</strong> <?= htmlspecialchars($user['registration_date'] ?? 'Brak') ?></div>
                <div><strong>Ostatnia wizyta:</strong> <?= htmlspecialchars($user['last_visit'] ?? 'Brak') ?></div>
                <div><strong>Reputacja:</strong> <?= $user['reputation'] ?></div>
            </div>

        </div>

        <div class="profile-main">
            <div class="profile-sidebar">
                <div class="profile-warnings">
                    <h3>Ostrzeżenia</h3>
                    <?php if (count($warnings)): ?>
                        <ul>
                            <?php foreach ($warnings as $w): ?>
                                <li><strong><?= $w['points'] ?> pkt</strong> - <?= htmlspecialchars($w['reason']) ?> (<?= date('d.m.Y H:i', strtotime($w['created_at'])) ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p style="font-size: 12px;">Brak ostrzeżeń.</p>
                    <?php endif; ?>
                </div>
                <br>
                <h2>O mnie</h2>
                <?php if (!empty($user['bio'])): ?>
                    <div class="user-bio">
                        <?php if ($user['username'] === 'D4NTE' || $user['username'] === 'PrezeSowa'): ?>
                            <p style="color: #ff4c4c; font-size: 16px; font-weight: bold;"><?= htmlspecialchars($user['bio']) ?></p>
                        <?php else: ?>
                            <p><?= nl2br(htmlspecialchars($user['bio'])) ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                </br>
                <h2>Informacje</h2>
                <ul>
                    <li><strong>Nick:</strong> <?php echo renderUsername($pdo, $user['username']); ?></li>
                    <li><strong>Grupa:</strong>  
                        <?php echo renderGroup($pdo, $group['name']); ?>
                    </li>
                        <?php
                        if (!empty($user['additional_groups'])):
                            $additionalGroups = array_map('trim', explode(',', $user['additional_groups']));
                        ?>
                        <div>
                            <li>
                            <strong>Dodatkowe grupy:</strong>
                            <?php foreach ($additionalGroups as $groupName): ?>
                                <?= renderGroup($pdo, $groupName) ?>
                            <?php endforeach; ?>
                            </li>
                        </div>
                        <?php endif; ?>
                    <li>
                        <strong>Status:</strong> 
                        <?php
                            switch ($user['status']) {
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
                    <li>
                        <strong>Związek:</strong>
                        <?php
                            switch ($user['relationship_status']) {
                                case 'wolny':
                                    echo 'Wolny(a)';
                                    break;

                                case 'w związku':
                                    echo 'W związku';

                                    if (!empty($user['relationship_with'])) {
                                        $stmt = $pdo->prepare("SELECT username FROM forum_users WHERE username = ?");
                                        $stmt->execute([$user['relationship_with']]);
                                        $partner = $stmt->fetch(PDO::FETCH_ASSOC);

                                        if ($partner) {
                                            $group = getUserGroup($pdo, $partner['username']);

                                            echo ' z <a href="profile.php?username=' . urlencode($partner['username']) . '" style="' . htmlspecialchars($group['style'] ?? '') . '"><strong style="' . htmlspecialchars($group['style'] ?? '') . '">' . htmlspecialchars($partner['username']) . '</strong></a>';
                                        } else {
                                            echo ' z <strong>' . htmlspecialchars($user['relationship_with']) . '</strong>';
                                        }
                                    }
                                    break;

                                case 'skomplikowane':
                                    echo 'To skomplikowane';
                                    break;

                                default:
                                    echo 'Nie ustawiono';
                            }
                        ?>
                    </li>
                    <li>
                        <strong>Płeć:</strong> 
                        <?php
                            switch ($user['gender']) {
                                case 'male':
                                    echo 'Męźczyzna';
                                    break;
                                case 'female':
                                    echo 'Kobieta';
                                    break;
                                default:
                                    echo 'Nie ustawiono';
                            }
                        ?>
                    </li>
                    <li><strong>Data rejestracji:</strong> <?php echo htmlspecialchars($user['registration_date']); ?></li>
                    <li><strong>Ostatnia wizyta:</strong> 
                        <?php 
                        if (!empty($user['last_visit'])) {
                            echo htmlspecialchars($user['last_visit']);
                        } else {
                            echo "Brak danych";
                        }
                        ?>
                    </li>
                    <?php if (!empty($user['location'])): ?>
                        <li><strong>Lokalizacja:</strong> <?= htmlspecialchars($user['location']) ?></li>
                    <?php endif; ?>

                    <li><strong>Punkty reputacji:</strong> <?php echo htmlspecialchars($user['reputation']); ?></li>
                    <li><strong>Napisane tematy:</strong> <?php echo htmlspecialchars($user['post_count']); ?></li>
                    <li><strong>Napisane posty:</strong> <?php echo htmlspecialchars($user['subpost_count']); ?></li>
                    <li>
                        <strong>Obserwujący:</strong>
                        <?php
                        if (!empty($user['followers'])):
                            $followersList = explode(',', $user['followers']);
                            ?>
                            <ul class="followers-list">
                                <?php foreach ($followersList as $follower): ?>
                                    <?php
                                    $stmt = $pdo->prepare("SELECT avatar, last_activity FROM forum_users WHERE username = :username");
                                    $stmt->execute(['username' => trim($follower)]);
                                    $followerData = $stmt->fetch(PDO::FETCH_ASSOC);
                                    
                                    $statusClass = (strtotime($followerData['last_activity']) > time() - 300) ? 'online' : 'offline';

                                    $followerAvatar = !empty($followerData['avatar']) ? htmlspecialchars($followerData['avatar']) : 'assets/img/default-avatar.jpg';
                                    ?>
                                    <li class="follower-item">
                                        <a href="profile.php?username=<?= urlencode($follower) ?>" class="follower-link">
                                            <img src="<?= $followerAvatar ?>" alt="Avatar" class="follower-avatar <?= $statusClass ?>">
                                            <?= htmlspecialchars($follower) ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p>Brak obserwujących.</p>
                        <?php endif; ?>
                    </li>
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM forum_profile_views WHERE viewed_id = :uid");
                        $stmt->execute(['uid' => $user['id']]);
                        $profile_views = $stmt->fetchColumn();
                    ?>

                    <li><strong>Wyświetlenia profilu:</strong> <?php echo $profile_views; ?></li>
                </ul>

                <?php if (!empty($profileUser['steam_id'])): ?>
                    <section class="steam-card">
                        <header class="steam-card__head">
                        <img class="steam-card__avatar" src="<?= htmlspecialchars($profileUser['steam_avatar'] ?: '/assets/img/default-avatar.jpg') ?>"
                            alt="Steam avatar">
                        <div class="steam-card__meta">
                            <a class="steam-card__name" href="<?= htmlspecialchars($profileUser['steam_profile'] ?: '#') ?>" target="_blank" rel="noopener">
                            <?= htmlspecialchars($profileUser['steam_nick'] ?: 'Profil Steam') ?>
                            </a>
                            <div class="steam-card__id">SteamID64: <?= (string)$profileUser['steam_id'] ?></div>
                            <?php if (!empty($profileUser['steam_last_sync'])): ?>
                            <div class="steam-card__sync">Sync: <?= date('Y-m-d H:i', strtotime($profileUser['steam_last_sync'])) ?></div>
                            <?php endif; ?>
                        </div>
                        </header>

                        <div class="steam-card__links">
                        <a class="button button-steam small" href="<?= htmlspecialchars($profileUser['steam_profile'] ?: '#') ?>" target="_blank">Profil Steam</a>
                        <?php if ($_SESSION['username'] === $user['username']): ?>
                            <a class="button button-steam-ghost small" href="/profile_sync_steam.php">Odśwież</a>
                        <?php endif; ?>
                        </div>
                    </section>
                    <?php elseif ($_SESSION['username'] === $user['username']): ?>
                    <section class="steam-card steam-card--empty">
                        <p>Połącz profil, aby pokazać nick i avatar ze Steam oraz „Skórki tygodnia”.</p>
                        <a class="button button-steam" href="/auth/steam.php">Połącz ze Steam</a>
                    </section>
                <?php endif; ?>
            </div>

            <div class="profile-right">
                <!--
                <div class="profile-achievements">
                    <h2>Odznaki</h2>
                    <div class="achievements-wrapper">
                        <button class="scroll-btn left" onclick="scrollBadges(-1)">❮</button>
                        
                        <div class="achievements-grid" id="achievements-scroll">
                        <?php if (!empty($badges)): ?>
                            <?php foreach ($badges as $badge): ?>
                                <div class="achievement">
                                    <img src="<?php echo htmlspecialchars($badge['icon']); ?>" alt="<?php echo htmlspecialchars($badge['name']); ?>">
                                    <span><?php echo htmlspecialchars($badge['name']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Brak odznak</p>
                        <?php endif; ?>
                        </div>

                        <button class="scroll-btn right" onclick="scrollBadges(1)">❯</button>
                    </div>
                </div>
                        -->

                <div class="profile-level">
                    <h3>Poziom użytkownika</h3>
                    <br>
                    <p class="exp-label"><strong>Poziom:</strong> <?= $currentLevel ?> &nbsp; | &nbsp; <?= $currentExp ?> / <?= $nextLevelExp ?> EXP</p>
                    <div class="level-progress-bar">
                        <div class="level-progress-fill" style="width: <?= $progressPercent ?>%;"></div>
                    </div>
                </div>

                <div class="profile-activity">
                    <h2>Ostatnia aktywność</h2>
                    <ul>
                        <?php if (!empty($recentPosts)): ?>
                            <?php foreach ($recentPosts as $post): ?>
                                <li>
                                    <a href="post.php?post_id=<?php echo htmlspecialchars($post['id']); ?>">
                                        <?php echo htmlspecialchars($post['title']); ?>
                                    </a>
                                    <span class="date">Dodano: <?php echo htmlspecialchars($post['created_at']); ?></span>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p>Brak aktywności.</p>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <?php include 'include/footer.php'; ?>

<div id="visitors-modal" class="modal" style="display:none;">
    <div class="modal-content">
        <h3>Odwiedzający profil</h3>
        <ul class="profile-visitors">
            <?php foreach ($profileVisitors as $visitor): ?>
                <li>
                    <img src="<?= htmlspecialchars($visitor['avatar'] ?? 'assets/img/default-avatar.png') ?>" width="24" height="24" class="avatar">
                    <a href="profile.php?user=<?= urlencode($visitor['username']) ?>"><?= htmlspecialchars($visitor['username']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
        <button onclick="toggleVisitorsModal()" class="button" style="margin-top: 10px;">Zamknij</button>
    </div>
</div>

<script>
function scrollBadges(direction) {
  const container = document.getElementById("achievements-scroll");
  const scrollAmount = 120;
  container.scrollBy({
    left: direction * scrollAmount,
    behavior: 'smooth'
  });
}
</script>

</body>
</html>