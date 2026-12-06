<?php
//error_reporting(E_ALL);
//ini_set('display_errors', 1);
require 'include/db.php';
ini_set('session.gc_maxlifetime', 60 * 60 * 24);
$czas_trwania = 60 * 60 * 24 * 7; // 7 dni
session_set_cookie_params($czas_trwania);
session_start();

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

require_once 'func/groups.php';

$query = $pdo->query('
    SELECT 
        c.id AS category_id, c.name AS category_name, c.description AS category_description, c.icon AS category_icon,
        s.id AS subcategory_id, s.name AS subcategory_name, s.description AS subcategory_description, 
        s.icon AS subcategory_icon, s.parent_id, s.locked_icon, s.image
    FROM forum_categories c
    LEFT JOIN forum_subcategories s ON c.id = s.category_id
    ORDER BY c.order, s.parent_id, s.id
');

$categories = [];

while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
    $catId = $row['category_id'];
    $subId = $row['subcategory_id'];

    if (!isset($categories[$catId])) {
        $categories[$catId] = [
            'name' => $row['category_name'],
            'description' => $row['category_description'],
            'icon' => $row['category_icon'],
            'subcategories' => [],
        ];
    }

    if ($subId !== null) {
        $subcategory = [
            'id' => $subId,
            'name' => $row['subcategory_name'],
            'description' => $row['subcategory_description'],
            'icon' => $row['subcategory_icon'],
            'locked_icon' => $row['locked_icon'],
            'image' => $row['image'],
            'parent_id' => $row['parent_id']
        ];
        $categories[$catId]['subcategories'][] = $subcategory;
    }
}

foreach ($categories as &$category) {
    $grouped = [];

    foreach ($category['subcategories'] as $subcat) {
        if ($subcat['parent_id']) {
            $grouped[$subcat['parent_id']]['children'][] = $subcat;
        } else {
            $grouped[$subcat['id']]['info'] = $subcat;
        }
    }

    $category['subcategories'] = $grouped;
}
unset($category);

$staffQuery = $pdo->prepare("
    SELECT 
        u.username, 
        u.avatar, 
        u.steam, 
        u.instagram, 
        u.tiktok, 
        u.discord, 
        u.account_type,
        g.name AS group_name, 
        g.visualName, 
        g.style, 
        g.icon, 
        g.icon_animation
    FROM forum_users u
    INNER JOIN forum_groups g ON u.account_type = g.name
    WHERE g.category = 'Administracyjne'
    ORDER BY g.permission_level DESC
");
$staffQuery->execute();
$staff = $staffQuery->fetchAll(PDO::FETCH_ASSOC);


$query3 = $pdo->query("
    SELECT u.username, COUNT(c.id) AS message_count
    FROM forum_chat c
    JOIN forum_users u ON c.username = u.username
    GROUP BY c.username
    ORDER BY message_count DESC
    LIMIT 3
");
$topSpammers = $query3->fetchAll(PDO::FETCH_ASSOC);

$query = $pdo->query("
    SELECT * FROM forum_groups
    ORDER BY category, permission_level DESC
");
$groups = $query->fetchAll(PDO::FETCH_ASSOC);

$groupCategories = [
    'Administracyjne' => [],
    'Serwerowe' => [],
    'Forumowe' => [],
    'Premium' => [],
    'Podstawowe' => []
];

foreach ($groups as $group) {
    $groupCategories[$group['category']][] = $group;
}

$queryPosts = "SELECT COUNT(*) FROM forum_posts";
$stmtPosts = $pdo->prepare($queryPosts);
$stmtPosts->execute();
$totalPosts = $stmtPosts->fetchColumn();

$queryThreads = "SELECT COUNT(*) FROM forum_subposts";
$stmtThreads = $pdo->prepare($queryThreads);
$stmtThreads->execute();
$totalThreads = $stmtThreads->fetchColumn();

$queryUsers = "SELECT COUNT(*) FROM forum_users";
$stmtUsers = $pdo->prepare($queryUsers);
$stmtUsers->execute();
$totalUsers = $stmtUsers->fetchColumn();

$onlineStmt = $pdo->prepare("
    SELECT username FROM forum_users 
    WHERE last_activity >= NOW() - INTERVAL 1 MINUTE
    ORDER BY username ASC
");
$onlineStmt->execute();
$onlineUsers = $onlineStmt->fetchAll(PDO::FETCH_ASSOC);

$recentStmt = $pdo->prepare("
    SELECT username FROM forum_users 
    WHERE last_activity >= NOW() - INTERVAL 24 HOUR
    ORDER BY last_activity DESC
");
$recentStmt->execute();
$recentlyOnlineUsers = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

if (isset($_SESSION['username'])) {
    $stmt = $pdo->prepare("UPDATE forum_users SET last_activity = NOW() WHERE username = :username");
    $stmt->execute(['username' => $_SESSION['username']]);
}

$query = $pdo->query("SELECT * FROM forum_servers");
$servers = $query->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT id, title, created_at 
    FROM forum_posts 
    WHERE status = 'active'
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recentPosts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT 
        u.username,
        u.avatar,
        (
            SELECT COUNT(*) FROM forum_posts WHERE user_id = u.id
        ) AS topics,
        (
            SELECT COUNT(*) FROM forum_subposts WHERE user_id = u.id
        ) AS replies
    FROM forum_users u
    ORDER BY (topics + replies) DESC
    LIMIT 5
");
$stmt->execute();
$topUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$topReputationStmt = $pdo->query("
    SELECT id, username, avatar, reputation 
    FROM forum_users 
    ORDER BY reputation DESC 
    LIMIT 10
");
$topReputationUsers = $topReputationStmt->fetchAll(PDO::FETCH_ASSOC);

$statsQuery = $pdo->query("
    SELECT 
        subcategory_id,
        COUNT(DISTINCT p.id) AS total_posts,
        COUNT(sp.id) AS total_subposts
    FROM forum_posts p
    LEFT JOIN forum_subposts sp ON sp.post_id = p.id
    GROUP BY subcategory_id
");

$subcategoryStats = [];
foreach ($statsQuery as $row) {
    $subcategoryStats[$row['subcategory_id']] = [
        'total_posts' => $row['total_posts'],
        'total_subposts' => $row['total_subposts']
    ];
}

function getSubcategoryStatsRecursive($subcategory, $subcategoryStats) {
    $totalPosts = $subcategoryStats[$subcategory['info']['id']]['total_posts'] ?? 0;
    $totalSubposts = $subcategoryStats[$subcategory['info']['id']]['total_subposts'] ?? 0;

    if (!empty($subcategory['children'])) {
        foreach ($subcategory['children'] as $child) {
            $totalPosts += $subcategoryStats[$child['id']]['total_posts'] ?? 0;
            $totalSubposts += $subcategoryStats[$child['id']]['total_subposts'] ?? 0;
        }
    }

    return [$totalPosts, $totalSubposts];
}

function getUserGroup(PDO $pdo, string $username): array {
    $stmt = $pdo->prepare("SELECT style, visualName, icon, icon_animation FROM forum_groups WHERE name = (SELECT account_type FROM forum_users WHERE username = :username)");
    $stmt->execute(['username' => $username]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['style' => '', 'visualName' => 'Użytkownik'];
}

$today = new DateTime();
$endDate = (clone $today)->modify('+7 days');

$pdo->query("SET lc_time_names = 'pl_PL'");

$stmt5 = $pdo->prepare("
    SELECT id, username, birthday, avatar 
    FROM forum_users
    WHERE birthday IS NOT NULL
");
$stmt5->execute();
$users = $stmt5->fetchAll(PDO::FETCH_ASSOC);

$upcomingBirthdays = [];

foreach ($users as $user) {
    $birthDate = new DateTime($user['birthday']);
    $currentYear = (int)$today->format('Y');

    $birthdayThisYear = DateTime::createFromFormat('Y-m-d', $currentYear . '-' . $birthDate->format('m-d'));

    if ($birthdayThisYear < $today) {
        $birthdayThisYear->modify('+1 year');
    }

    if ($birthdayThisYear >= $today && $birthdayThisYear <= $endDate) {
        $age = $birthdayThisYear->format('Y') - $birthDate->format('Y');
        $upcomingBirthdays[] = [
            'username' => $user['username'],
            'avatar' => $user['avatar'] ?: 'assets/img/default-avatar.jpg',
            'birthday' => $birthdayThisYear,
            'age' => $age,
        ];
    }
}

usort($upcomingBirthdays, function($a, $b) {
    return $a['birthday'] <=> $b['birthday'];
});

/* statusy */
$stmt6 = $pdo->query("
    SELECT username, status_text, avatar 
    FROM forum_users 
    WHERE status_text IS NOT NULL AND status_text != '' 
    ORDER BY id DESC 
    LIMIT 5
");
$statuses = $stmt6->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl - Sieć serwerów gier</title>
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-groups.css">
    <link rel="stylesheet" href="assets/styles/style-sidebars.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const chatboxMessages = document.getElementById('chatbox-messages');
            const messages = chatboxMessages.querySelectorAll('.chatbox-message');

            if (messages.length > 3) {
                chatboxMessages.classList.add('scrollable');
            } else {
                chatboxMessages.classList.remove('scrollable');
            }
        });

        function scrollToBottom() {
            const chatboxMessages = document.getElementById('chatbox-messages');
            chatboxMessages.scrollTop = chatboxMessages.scrollHeight;
        }

    
        $(document).ready(function () {
            $('#chatbox-form').on('submit', function (e) {
                e.preventDefault();
                var message = $('#message').val();

                if (message.trim() !== '') {
                    $.ajax({
                        url: 'func/send_message.php',
                        type: 'POST',
                        data: { message: message },
                        success: function (response) {
                            $('#message').val('');
                            $('#chatbox-messages').load('fetch_messages.php', function () {
                                scrollToBottom(); 
                            });
                        },
                        error: function (xhr, status, error) {
                            if (xhr.status === 403) {
                                alert('Musisz być zalogowany, aby wysłać wiadomość.');
                            } else {
                                alert('Błąd podczas wysyłania wiadomości.');
                                console.log(JSON.stringify(error));
                            }
                        }
                    });
                }
            });
        });

        document.addEventListener("DOMContentLoaded", function () {
            const chatbox = document.getElementById("chatbox-messages");
            const form = document.getElementById("chatbox-form");
            const messageInput = document.getElementById("message");

            let autoScroll = true;

            function scrollToBottom() {
                chatbox.scrollTop = chatbox.scrollHeight;
            }

            function loadChatMessages() {
                fetch('fetch_messages.php')
                    .then(res => res.text())
                    .then(html => {
                        chatbox.innerHTML = html;
                        if (autoScroll) scrollToBottom();
                    });
            }

            chatbox.addEventListener("scroll", function () {
                autoScroll = chatbox.scrollTop + chatbox.clientHeight >= chatbox.scrollHeight - 50;
            });

            loadChatMessages();
            setInterval(loadChatMessages, 3000);
        });

        document.addEventListener('DOMContentLoaded', () => {
            const emojiButton = document.getElementById('emoji-button');
            const emojiContainer = document.getElementById('emoji-container');
            const messageInput = document.getElementById('message');

            const emojis = [
                "😀","😃","😄","😁","😆","😅","😂","🤣","😊","😇","🙂","🙃","😉","😌","😍","🥰","😘","😗","😙","😚","😋","😜","😝","😛","🤑","🤗","🤔","🤨",
                "😐","😑","😶","🙄","😏","😣","😥","😮","🤐","😯","😪","😫","😴","😌","😛","😜","😝",
                "🦄","🐱","🐶","🐵","🐸","🐼","🐧","🐔","🐢","🐍","🐳","🐬","🐠","🐞","🐝","🐛","🦋","🌸","🌼","🌻","🍎","🍏","🍊","🍋","🍌","🍉","🍇","🍓","🍒","🍑",
                "🍍","🥥","🥝","🍅","🍆","🥑","🥒","🥕","🌽","🥔","🍠","🍞","🥐","🧀","🍗","🍖","🍤","🍣","🍕","🌭","🍔","🍟","🥗","🥫","🥓","🍦","🍰","🎂","🍩",
                "🍪","☕","🍵","🍺","🍻","🍷","🥂","🥃","🥤","🍾","⚽","🏀","🏈","⚾","🎾","🏐","🏉","🎱","🏓","🏸","🥅","🏒","🏑","🏏","⛳","🏹","🎣","🥊","🥋","🎽",
                "🎿","⛷️","🏂","🏋️","🚴","🚵","🤸","🤾","🤹","🎯","🎳","🎮","🕹️","🎰","🚗","🚕","🚙","🚌","🚎","🏎️","🚓","🚑","🚒","🚐","🛻","🚚","🚛","🚜",
                "🛵","🏍️","🛺","🚲","🛴","🚏","🛣️","🛤️","🛢️","⛽","🚨","🚥","🚦","🛑","🚧","⚓","⛵","🚤","🛳️","⛴️","🛥️","🚢","✈️","🛩️","🛫","🛬","💺","🚁",
                "🚟","🚠","🚡","🚀","🛸","🛎️","🧳","⌛","⏳","⌚","⏰","🕰️","🕛","🕧","🕐","🕜","🕑","🕝","🕒","🕞","🕓","🕟","🕔","🕠","🕕","🕡","🕖","🕢","🕗","🕣",
                "🕘","🕤","🕙","🕥","🕚","🕦","🌞","🌝","🌛","🌜","🌚","⭐","🌟","🌠","☀️","⛅","☁️","🌧️","⛈️","🌩️","🌨️","❄️","☃️","🌬️","💨","🌪️","🌫️","🌈"
            ];

            emojiContainer.innerHTML = '';
            emojis.forEach(emoji => {
                const span = document.createElement('span');
                span.textContent = emoji;
                span.title = emoji;
                span.addEventListener('click', () => {

                insertAtCursor(messageInput, emoji);
                emojiContainer.style.display = 'none';
                messageInput.focus();
                });
                emojiContainer.appendChild(span);
            });

            emojiButton.addEventListener('click', () => {
                emojiContainer.style.display = emojiContainer.style.display === 'none' ? 'block' : 'none';
            });

            document.addEventListener('click', (e) => {
                if (!emojiContainer.contains(e.target) && e.target !== emojiButton) {
                emojiContainer.style.display = 'none';
                }
            });

            function insertAtCursor(input, textToInsert) {
                const start = input.selectionStart;
                const end = input.selectionEnd;
                const text = input.value;
                input.value = text.slice(0, start) + textToInsert + text.slice(end);
                input.selectionStart = input.selectionEnd = start + textToInsert.length;
            }
        });

        setInterval(() => {
            fetch('/ajax/update_activity.php', { method: 'POST' });
        }, 300000); 

(function(){
  const sections = [...document.querySelectorAll('.bg-section')];
  if (!sections.length) return;

  // Lazy-load tła
  const setBg = s => {
    if (s.dataset.loaded) return;
    const small = matchMedia('(max-width: 1280px)').matches;
    const url = small && s.dataset.bgSm ? s.dataset.bgSm : s.dataset.bg;
    s.style.backgroundImage = `url("${url}")`;
    if (!s.querySelector('i')) s.appendChild(document.createElement('i')); // overlay
    s.dataset.loaded = "1";
  };

  // Załaduj pierwszą + sąsiadów
  setBg(sections[0]);
  if (sections[1]) setBg(sections[1]);

  let active = 0;
  const n = sections.length;

  const clamp = (v,min,max)=>Math.max(min,Math.min(max,v));
  const speed = s => parseFloat(s.dataset.speed || 0.2);

  function setActive(idx){
    if (idx === active) return;
    const prev = sections[active];
    const next = sections[idx];
    if (prev){ prev.classList.remove('is-active'); prev.classList.add('was-active'); }
    if (next){ next.classList.add('is-active'); next.classList.remove('was-active'); }
    // prefetch sąsiednie
    if (sections[idx-1]) setBg(sections[idx-1]);
    if (sections[idx])   setBg(sections[idx]);
    if (sections[idx+1]) setBg(sections[idx+1]);
    active = idx;
  }

  // Główna pętla scrolla — wyliczamy indeks z pozycji strony
  let ticking = false;
  function onScroll(){
    if (!ticking){
      requestAnimationFrame(() => {
        const vh = window.innerHeight || 1;
        const y  = window.scrollY || 0;
        const idx = clamp(Math.round(y / vh), 0, n-1);
        setActive(idx);

        // Parallax: lekko przesuwaj każdą sekcję względem jej „slotu” (i*vh)
        sections.forEach((s,i)=>{
          const local = y - i*vh;
          const offset = local * speed(s);
          s.style.setProperty('--y', `${-offset}px`);
        });

        ticking = false;
      });
      ticking = true;
    }
  }

  // Start
  sections[0].classList.add('is-active');
  window.addEventListener('scroll', onScroll, { passive:true });
  window.addEventListener('resize', onScroll);
  onScroll();
})();

    </script>
</head>
<body>
    <div class="bg-stack" aria-hidden="true" bis_skin_checked="1">
        <div class="bg-slice" style="--bg:url('/assets/img/cs2/bg2.png')" bis_skin_checked="1"></div>
        <div class="bg-slice" style="--bg:url('/assets/img/cs2/bg3.png')" bis_skin_checked="1"></div>
        <div class="bg-slice" style="--bg:url('/assets/img/cs2/bg4.png')" bis_skin_checked="1"></div>
        <div class="bg-slice" style="--bg:url('/assets/img/cs2/bg5.png')" bis_skin_checked="1"></div>
    </div>

    <?php include 'include/header.php'; ?>

    <div class="full-width-section">
        <div class="our-servers">
            <h3>Serwery uDantego.pl</h3>
            <div class="server-card-list">
                <?php foreach ($servers as $server): 
                $players = $server['online_players'];
                $max_players = $server['max_players'];
                $fill_width = ($players / $max_players) * 100;
                $status = $players > 0 ? 'online' : 'offline';
                $type = strtolower($server['server_type'] ?? 'dd2');
                $backgroundImage = "assets/img/{$type}.png";

                $ownerNicknames = array_map('trim', explode(',', $server['owners']));
                $styledOwners = [];

                foreach ($ownerNicknames as $nick) {
                    $stmt = $pdo->prepare("
                        SELECT u.username, g.icon, g.icon_animation, g.style 
                        FROM forum_users u 
                        LEFT JOIN forum_groups g ON u.account_type = g.name 
                        WHERE u.username = :username
                    ");
                    $stmt->execute(['username' => $nick]);
                    $result = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($result) {
                        //$styledOwners[] = '<a href="profile.php?username=' . urlencode($result['username']) . '" style="' . htmlspecialchars($result['style']) . '">' . htmlspecialchars($result['username']) . '</a>';
                        $iconHtml = !empty($result['icon']) 
                            ? '<i class="' . htmlspecialchars($result['icon'] . ' ' . $result['icon_animation']) . '"></i> ' 
                            : '';

                        $styledOwners[] = '<a href="profile.php?username=' . urlencode($result['username']) . '" style="' . htmlspecialchars($result['style']) . '">' . $iconHtml . htmlspecialchars($result['username']) . '</a>';

                    } else {
                        $styledOwners[] = '<span style="color:gray;">' . htmlspecialchars($nick) . '</span>';
                    }
                }

                ?>
                <div class="server-card" style="background:
            linear-gradient(to right, rgba(30, 30, 30, 0.98), rgba(41, 41, 41, 0.85)),
            url('<?= $backgroundImage ?>');
            background-size: cover;
            background-position: center;"
                    title="Typ: <?= $server['type'] ?> | Mapa: <?= $server['map'] ?> | Lokalizacja: <?= $server['location'] ?>">

                    <div class="server-card-header">
                    <div class="server-name"><?= htmlspecialchars($server['name']) ?></div>
                    <div class="server-ip"><?= htmlspecialchars($server['ip']) ?></div>
                    </div>
                    <div class="server-card-body">
                        <div class="server-owners">
                            <?= implode(', ', $styledOwners) ?>
                        </div>
                        <div class="server-status <?= $status ?>">
                            <span class="status-indicator <?= $status ?>"></span>
                            <?= $status === 'online' ? 'Online' : 'Offline' ?>
                        </div>
                    </div>
                    <div class="server-load">
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" style="width: <?= $fill_width ?>%"></div>
                        </div>
                        <div class="players-count"><?= $players ?>/<?= $max_players ?></div>
                    </div>
                    <div class="server-icons">
                        <?php if (!empty($server['steam'])): ?>
                            <a href="<?= htmlspecialchars($server['steam']) ?>" target="_blank" class="icon-link" title="Połącz przez Steam">
                            <i class="fab fa-steam-symbol"></i>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($server['discord'])): ?>
                            <a href="<?= htmlspecialchars($server['discord']) ?>" target="_blank" class="icon-link" title="Wejdź na Discord">
                            <i class="fab fa-discord"></i>
                            </a>
                        <?php endif; ?>

                        <?php if (!empty($server['shop'])): ?>
                            <a href="<?= htmlspecialchars($server['shop']) ?>" target="_blank" class="icon-link" title="Sklep serwera">
                            <i class="fas fa-shop"></i>
                            </a>
                        <?php endif; ?>
                        <div class="server-map">
                            <i class="fas fa-map-marker-alt"></i>
                            <?= htmlspecialchars($server['map']) ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="container">
    <div class="main-content">
        <div class="left-column">
            <div class="chatbox-section">
                <h3 style="display: flex; justify-content: space-between; align-items: center;">
                    Czatuj z innymi
                    <a href="chatbox_archive.php" style="font-size: 14px; color: #ff4c4c; text-decoration: none;">Przejdź do archiwum</a>
                </h3>
                <div class="chatbox-messages" id="chatbox-messages">
                    <?php include 'fetch_messages.php'; ?>
                </div>
                <form id="chatbox-form" class="chatbox-form">
                    <input type="text" id="message" name="message" placeholder="Napisz wiadomość..." required>
                    <button type="submit" id="send-button">Wyślij</button>
                    <div class="emoji-picker">
                        <button type="button" id="emoji-button">😀</button>
                        <div id="emoji-container" style="display:none; position:absolute; background:#222; border:1px solid #555; border-radius:8px; padding:10px; max-width:250px; max-height:150px; overflow-y:auto; z-index:1000;">
                        </div>
                    </div>

                </form>
            </div>

            <div class="top-spammers">
                <h3><i class="fas fa-fire-alt"></i> Top 3 Spamerów Chatboxa</h3>
                <div class="spammer-podium">
                    <?php
                    $podium = [
                        ['data' => $topSpammers[1] ?? null, 'medal' => 'silver', 'place' => 2],
                        ['data' => $topSpammers[0] ?? null, 'medal' => 'gold',   'place' => 1],
                        ['data' => $topSpammers[2] ?? null, 'medal' => 'bronze', 'place' => 3],
                    ];

                    foreach ($podium as $entry):
                        $spammer = $entry['data'];
                        if (!$spammer) continue;
                    ?>
                    <div class="spammer-card podium place-<?= $entry['place'] ?>">
                        <div class="medal-wrapper">
                            <img src="assets/img/<?= $entry['medal'] ?>.png" alt="Medal" class="medal">
                            <span class="place-label"><?= $entry['place'] ?> miejsce</span>
                        </div>
                        <div class="spammer-name"><?= renderUsername($pdo, $spammer['username']) ?></div>
                        <div class="spammer-count"><?= htmlspecialchars($spammer['message_count']) ?> wiadomości</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
       
            <?php foreach ($categories as $category_id => $category): ?>
                <div class="category">
                    <h2>
                        <?php if (!empty($category['icon'])): ?>
                            <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </h2>
                    <p><?php echo htmlspecialchars($category['description']); ?></p>

                    <div class="subcategories">
                    <?php if (!empty($category['subcategories'])): ?>
                        <?php foreach ($category['subcategories'] as $data): ?>
                            <?php if (isset($data['info'])): ?>
                                <?php
                                    $sub = $data['info'];
                                    list($postCount, $subpostCount) = getSubcategoryStatsRecursive($data, $subcategoryStats);
                                ?>
                                <div class="subcategory">
                                    <div class="subcategory-content">                              
                                        <h3>
                                            <?php if (!empty($sub['image'])): ?>
                                            <div class="subcategory-banner">
                                                <img src="<?= htmlspecialchars($sub['image']); ?>" alt="<?= htmlspecialchars($sub['name']); ?>">
                                            </div>
                                        <?php endif; ?>
                                            <a href="category.php?sub=<?= $sub['id']; ?>">
                                                <?php if (!empty($sub['icon'])): ?>
                                                    <i class="<?= htmlspecialchars($sub['icon']); ?>"></i>
                                                <?php endif; ?>
                                                <?= htmlspecialchars($sub['name']); ?>
                                            </a>
                                        </h3>
                                        <p><?= htmlspecialchars($sub['description']); ?></p>
                                        <?php if ($sub['id'] == 3): ?>
                                            <small style="color: #999999ff;">Właścicielami serwera są: <?= renderUsername($pdo, 'D4NTE') ?>, <?= renderUsername($pdo, 'brvtal') ?>, <?= renderUsername($pdo, 'Shabaddy') ?> </small>
                                        <?php endif; ?>
                                        <?php if (!empty($data['children'])): ?>
                                            <ul class="sub-subcategory-list">
                                                <?php foreach ($data['children'] as $child): ?>
                                                    <li> 
                                                        <a href="category.php?sub=<?= $child['id']; ?>">
                                                            <?php if (!empty($child['icon'])): ?>
                                                                <i class="<?= htmlspecialchars($child['icon']); ?>"> </i>
                                                            <?php endif; ?>
                                                            <?= htmlspecialchars($child['name']); ?>
                                                            <?php if (!empty($child['locked_icon'])): ?>
                                                                <span class="locked-icon <?= $child['locked_icon'] == 1 ? 'locked-open' : ($child['locked_icon'] == 2 ? 'locked-closed' : '') ?>">
                                                                    <i class="fas fa-lock"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </a>
                                                    
                                                        <?php if (!empty($child['description'])): ?>
                                                            <small style="color: #a0a0a0ff;"><?= htmlspecialchars($child['description']); ?></small>
                                                        <?php endif; ?>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>

                                    </div>

                                    <div class="subcategory-stats">
                                        <div class="mini-stat">
                                            <div class="mini-count"><?= $postCount ?></div>
                                            <div class="mini-label">tematy</div>
                                        </div>
                                        <div class="mini-stat">
                                            <div class="mini-count"><?= $subpostCount ?></div>
                                            <div class="mini-label">odp.</div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Brak działów do wyświetlenia.</p>
                    <?php endif; ?>
                    </div>


                </div>
            <?php endforeach; ?>
        </div>

        <div class="right-column">
            <div class="sidebar-module staff-list">
                <h3>Personel Administracji</h3>
                <div class="staff-carousel">
                    <div class="staff-slide-track">
                        <?php foreach ($staff as $index => $admin): ?>
                            <div class="staff-slide <?= $index === 0 ? 'active' : '' ?>">
                                <div class="staff-avatar-container">
                                    <img class="staff-avatar" src="<?= htmlspecialchars($admin['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar <?= htmlspecialchars($admin['username']) ?>">
                                </div>
                                <div class="staff-info">
                                    <div class="staff-username">
                                        <?= renderUsername($pdo, $admin['username']) ?>
                                    </div>
                                    <div class="staff-rank">
                                        <?= renderGroup($pdo, $admin['account_type']) ?>
                                    </div>
                                    <div class="staff-links">
                                        <?php if (!empty($admin['steam'])): ?>
                                            <a href="<?= htmlspecialchars($admin['steam']) ?>" target="_blank"><i class="fab fa-steam"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($admin['discord'])): ?>
                                            <a href="https://discord.com/users/<?= htmlspecialchars($admin['discord']) ?>" target="_blank"><i class="fab fa-discord"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($admin['instagram'])): ?>
                                            <a href="<?= htmlspecialchars($admin['instagram']) ?>" target="_blank"><i class="fab fa-instagram"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($admin['tiktok'])): ?>
                                            <a href="<?= htmlspecialchars($admin['tiktok']) ?>" target="_blank"><i class="fab fa-tiktok"></i></a>
                                        <?php endif; ?>
                                        <a href="messages.php?to=<?= urlencode($admin['username']) ?>" title="Wyślij wiadomość"><i class="fas fa-envelope"></i></a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="staff-dots">
                    <?php foreach ($staff as $i => $admin): ?>
                        <span class="dot <?= $i === 0 ? 'active' : '' ?>" onclick="showStaffSlide(<?= $i ?>)"></span>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sidebar-module">
                <h3>Ostatnie Posty</h3>
                <ul>
                    <?php foreach ($recentPosts as $post): ?>
                        <li>
                            <a href="post.php?post_id=<?= $post['id'] ?>">
                                <?= htmlspecialchars($post['title']) ?>
                            </a>
                            <small><?= date('d.m.Y', strtotime($post['created_at'])) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!--
            <div class="sidebar-module quick-links">
                <h3>Szybkie linki</h3>
                <ul>
                    <li><a href="#">Jak zacząć na forum?</a></li>
                    <li><a href="#">Regulamin forum</a></li>
                    <li><a href="#">Najczęściej zadawane pytania</a></li>
                    <li><a href="#">Poradnik dla nowych użytkowników</a></li>
                    <li><a href="#">Konkursy i wydarzenia</a></li>
                </ul>
            </div>
            -->

            <div class="sidebar-module top-users">
                <h3>Najaktywniejsi użytkownicy</h3>
                <ul class="top-users-list">
                    <?php foreach ($topUsers as $user): ?>
                        <li class="top-user-item">
                            <img 
                                src="<?= !empty($user['avatar']) ? htmlspecialchars($user['avatar']) : 'assets/img/default-avatar.jpg' ?>" 
                                alt="Avatar" 
                                class="avatar" 
                                width="24" 
                                height="24">

                            <div>
                                <?php $group = getUserGroup($pdo, $user['username']); ?>
                                <a href="profile.php?username=<?= urlencode($user['username']) ?>" style="<?= htmlspecialchars($group['style'] ?? '') ?>">
                                    <?php if (!empty($group['icon'])): ?>
                                        <i class="<?= htmlspecialchars($group['icon'] . ' ' . $group['icon_animation']) ?>"></i>
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($user['username']) ?></strong>
                                </a>
                                Tematy: <?= $user['topics'] ?> / Odpowiedzi: <?= $user['replies'] ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="sidebar-module top-reputation">
                <h3>Top 10 Reputacji</h3>
                <ul class="top-reputation-list">
                    <?php foreach ($topReputationUsers as $user): ?>
                        <li>
                            <img src="<?= htmlspecialchars($user['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" class="avatar" width="24" height="24" alt="Avatar">
                            <?php
                            $group = getUserGroup($pdo, $user['username']);
                            ?>
                            <a href="profile.php?username=<?= urlencode($user['username']) ?>" style="<?= htmlspecialchars($group['style'] ?? '') ?>">
                                <?php if (!empty($group['icon'])): ?>
                                    <i class="<?= htmlspecialchars($group['icon'] . ' ' . $group['icon_animation']) ?>"></i>
                                <?php endif; ?>
                                <?= htmlspecialchars($user['username']) ?>
                            </a>


                            <span class="rep-badge">+<?= $user['reputation'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="sidebar-module birthdays">
                <h3>Urodziny w najbliższych 7 dniach</h3>
                <?php if (count($upcomingBirthdays) === 0): ?>
                    <p>Brak urodzin w najbliższym czasie</p>
                <?php else: ?>
                    <ul class="birthday-list">
                        <?php foreach ($upcomingBirthdays as $bdayUser): ?>
                            <li>
                                <img src="<?= htmlspecialchars($bdayUser['avatar']) ?>" alt="Avatar" class="avatar" width="32" height="32" />
                                <strong><?= htmlspecialchars($bdayUser['username']) ?></strong> — <?= $bdayUser['age'] ?> lat
                                <span class="birthday-date">(<?= $bdayUser['birthday']->format('d.m') ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="sidebar-module user-statuses">
                <h3><i class="fas fa-comment-alt"></i> Ostatnie statusy użytkowników</h3>

                <?php if (empty($statuses)): ?>
                    <p>Brak statusów do wyświetlenia.</p>
                <?php else: ?>
                    <ul class="status-list">
                        <?php foreach ($statuses as $s): ?>
                            <li>
                                <img src="<?= htmlspecialchars($s['avatar'] ?: 'assets/img/default-avatar.jpg') ?>" alt="Avatar" class="avatar" width="32" height="32">
                                <a href="profile.php?username=<?= urlencode($s['username']) ?>"><?= htmlspecialchars($s['username']) ?></a>:
                                <span class="status-text"><?= htmlspecialchars($s['status_text']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

        </div> 

        <!--
        <div class="sidebar-module top-level">
            <h3>Top 10 Poziomów</h3>
            
        </div>
                    -->
    </div>

    <div class="full-width-section">
        <div class="group-legend">
            <h3><i class="fas fa-users-cog"></i> Legenda grup</h3>
            <div class="group-categories">
                <?php foreach ($groupCategories as $category => $groups): ?>
                    <?php if (!empty($groups)): ?>
                        <div class="group-category">
                            <h4><?= htmlspecialchars($category); ?></h4>
                            <div class="group-list">
                                <?php foreach ($groups as $group): ?>
                                    <?php
                                        $icon = $group['icon'] ? '<i class="' . htmlspecialchars($group['icon']) . ' ' . htmlspecialchars($group['icon_animation']) . '"></i>' : '';
                                        $effectClass = htmlspecialchars($group['group_effect_class'] ?? '');
                                        $badgeClass = 'group-badge group-' . strtolower($group['name']) . ' ' . $effectClass;
                                    ?>
                                    <div class="<?= $badgeClass ?>" style="<?= htmlspecialchars($group['style']) ?>">
                                        <a href="groups.php?group=<?= urlencode($group['name']) ?>">
                                            <?= renderGroup($pdo, $group['name']) ?>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="forum-stats">
            <h3><i class="fas fa-chart-bar"></i> Statystyki forum</h3>
            <div class="stats-container">
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-comments"></i></div>
                    <h4>Napisane posty</h4>
                    <p><?= $totalThreads ?></p>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-comment-dots"></i></div>
                    <h4>Stworzone tematy</h4>
                    <p><?= $totalPosts ?></p>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <h4>Zarejestrowani użytkownicy</h4>
                    <p><?= $totalUsers ?></p>
                </div>
            </div>
        </div>

        <div class="user-activity-block">
            <h3><i class="fas fa-user-circle"></i> Aktualni użytkownicy online</h3>
            <div class="user-list">
                <?php if (!empty($onlineUsers)): ?>
                    <?= implode(', ', array_map(fn($u) => renderUsername($pdo, $u['username']), $onlineUsers)) ?>
                <?php else: ?>
                    <span class="no-users">Brak użytkowników online.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="user-activity-block">
            <h3><i class="fas fa-clock"></i> Użytkownicy online w ciągu 24h</h3>
            <div class="user-list">
                <?php if (!empty($recentlyOnlineUsers)): ?>
                    <?= implode(', ', array_map(fn($u) => renderUsername($pdo, $u['username']), $recentlyOnlineUsers)) ?>
                <?php else: ?>
                    <span class="no-users">Brak użytkowników online w ciągu ostatnich 24 godzin.</span>
                <?php endif; ?>
            </div>
        </div>


    </div>
    </div>
    <?php include 'include/footer.php'; ?>

    <link rel="stylesheet" href="assets/styles/style-helpchat.css">

<button class="helpchat-button" onclick="toggleHelpModal()">🛟 Pomoc</button>

<div class="helpchat-modal" id="helpchat-modal">
    <h4>Zapytaj o pomoc</h4>
    <form id="helpchat-form">
        <label for="help-type">Do kogo kierujesz pytanie?</label>
        <select id="help-type" name="type" required>
            <option value="bot">Bot</option>
            <option value="admin">Administracja</option>
        </select>

        <label for="help-message">Treść pytania:</label>
        <textarea id="help-message" name="message" rows="4" placeholder="Opisz swój problem..." required></textarea>

        <button type="submit">Wyślij</button>
    </form>
    <div id="helpchat-response" style="margin-top: 10px;"></div>
    <a href="helpchat_view.php" class="helpchat-history-link">Zobacz swoją historię pytań</a>

</div>

<script>
function toggleHelpModal() {
    const modal = document.getElementById('helpchat-modal');
    modal.style.display = modal.style.display === 'block' ? 'none' : 'block';
}

document.getElementById('helpchat-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const type = document.getElementById('help-type').value;
    const message = document.getElementById('help-message').value;
    const responseBox = document.getElementById('helpchat-response');

    responseBox.innerHTML = 'Wysyłanie...';

    const res = await fetch('func/helpchat_submit.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type, message })
    });

    const data = await res.json();
    responseBox.innerHTML = data.message;

    if (data.success) {
        document.getElementById('helpchat-form').reset();
    }
});
</script>

    
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('message');
    let suggestionBox;

    input.addEventListener('input', async function () {
        const cursor = this.selectionStart;
        const textBeforeCursor = this.value.substring(0, cursor);
        const match = textBeforeCursor.match(/@(\w{2,20})$/);

        if (match) {
            const partial = match[1];

            const response = await fetch('func/suggest_users.php?q=' + encodeURIComponent(partial));
            const suggestions = await response.json();

            showSuggestions(suggestions, cursor);
        } else {
            hideSuggestions();
        }
    });

    function showSuggestions(users, cursorPos) {
        hideSuggestions();

        if (users.length === 0) return;

        suggestionBox = document.createElement('div');
        suggestionBox.className = 'mention-suggestions';

        users.forEach(user => {
            const div = document.createElement('div');
            div.textContent = user;
            div.addEventListener('click', () => {
                const cursor = input.selectionStart;
                const text = input.value;
                const newText = text.replace(/@(\w{2,20})$/, '@' + user + ' ');
                input.value = newText;
                input.focus();
                hideSuggestions();
            });
            suggestionBox.appendChild(div);
        });

        input.parentElement.appendChild(suggestionBox);
    }

    function hideSuggestions() {
        if (suggestionBox) {
            suggestionBox.remove();
            suggestionBox = null;
        }
    }
});

let currentSlide = 0;
let slides = document.querySelectorAll('.staff-slide');
let dots = document.querySelectorAll('.staff-dots .dot');
let autoSlideInterval = null;

function showStaffSlide(index) {
    slides.forEach((slide, i) => {
        slide.classList.remove('active');
        dots[i].classList.remove('active');
    });

    slides[index].classList.add('active');
    dots[index].classList.add('active');
    currentSlide = index;
}

function nextSlide() {
    let next = (currentSlide + 1) % slides.length;
    showStaffSlide(next);
}

function startAutoSlide() {
    autoSlideInterval = setInterval(nextSlide, 5000); // 5 sekund
}

function stopAutoSlide() {
    clearInterval(autoSlideInterval);
}

dots.forEach((dot, i) => {
    dot.addEventListener('click', () => {
        stopAutoSlide();
        showStaffSlide(i);
        startAutoSlide(); 
    });
});

document.addEventListener("DOMContentLoaded", function () {
    showStaffSlide(0);
    startAutoSlide();
});

</script>
</body>
</html>
