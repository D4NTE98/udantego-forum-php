<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uDantego.pl | Sieć serwerów gier</title>
    <meta name="description" content="Jedyna w Polsce sieć serwerów gier z własnym silnikiem forum, w pełni autorskie oprogramowanie strony jak i serwerów gier, zapraszamy." />
    <meta name="theme-color" content="#0b0f14" />
    <meta property="og:title" content="uDantego.pl - Sieć serwerów gier" />
    <meta property="og:description" content="Jedyna w Polsce sieć serwerów gier z własnym silnikiem forum, w pełni autorskie oprogramowanie strony jak i serwerów gier, zapraszamy." />
    <meta property="og:type" content="website" />
    <meta property="og:image" content="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 630'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' x2='1' y1='0' y2='1'%3E%3Cstop stop-color='%2300d5ff'/%3E%3Cstop offset='1' stop-color='%237c4dff'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect fill='%230b0f14' width='1200' height='630'/%3E%3Ccircle cx='220' cy='150' r='360' fill='url(%23g)' opacity='0.25'/%3E%3Ctext x='56' y='560' font-family='Inter,Segoe UI,Arial' font-size='46' fill='%23ffffff' opacity='0.88'%3EuDantego.pl - Sieć serwerów gier%3C/text%3E%3C/svg%3E" />
    <link rel="stylesheet" href="assets/styles/style.css">
    <link rel="stylesheet" href="assets/styles/style-notifications.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="https://udantego.pl/assets/img/logo.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function toggleMenu() {
            document.querySelector(".nav-links").classList.toggle("active");
        }

        document.addEventListener("DOMContentLoaded", function () {
            const notifIcon = document.querySelector(".notif-icon");
            const notifMenu = document.querySelector(".notif-menu");

            notifIcon.addEventListener("click", function (e) {
                e.preventDefault();
                notifMenu.style.display = notifMenu.style.display === "block" ? "none" : "block";
            });

            document.addEventListener("click", function (e) {
                if (!notifIcon.contains(e.target) && !notifMenu.contains(e.target)) {
                    notifMenu.style.display = "none";
                }
            });
        });

        document.addEventListener("DOMContentLoaded", () => {
            const titleBase = " 🎯 uDantego.pl - Sieć serwerów gier ";
            let titleIndex = 0;

            setInterval(() => {
                document.title = titleBase.slice(titleIndex) + titleBase.slice(0, titleIndex);
                titleIndex = (titleIndex + 1) % titleBase.length;
            }, 200);
        });
    </script>

    <?php
    $settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
    $settings = [];
    while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    require_once 'func/groups.php';
    $isLoggedIn = isset($_SESSION['username']);
    ?>

    <?php if (!empty($settings['christmas']) && $settings['christmas'] == 1): ?>
    <link rel="stylesheet" href="assets/styles/snow.css">
    <script src="assets/scripts/snow.js" defer></script>
    <?php endif; ?>

    <?php if (!empty($settings['newyear']) && $settings['newyear'] == 1): ?>
    <link rel="stylesheet" href="assets/styles/newyear.css">
    <script src="assets/scripts/newyear.js" defer></script>
    <?php endif; ?>

    <?php if (!empty($settings['valentine']) && $settings['valentine'] == 1): ?>
    <link rel="stylesheet" href="assets/styles/valentine.css">
    <script src="assets/scripts/valentine.js" defer></script>
    <?php endif; ?>

    <?php if (!empty($settings['easter'])): ?>
    <link rel="stylesheet" href="assets/styles/easter.css">
    <script src="assets/scripts/easter.js" defer></script>
    <?php endif; ?>

    <?php if (!empty($settings['birthday'])): ?>
    <link rel="stylesheet" href="assets/styles/birthday.css">
    <script src="assets/scripts/birthday.js" defer></script>
    <?php endif; ?>

    <?php if (!empty($settings['halloween'])): ?>
    <link rel="stylesheet" href="assets/styles/halloween.css">
    <script src="assets/scripts/halloween.js" defer></script>
    <?php endif; ?>

</head>
<body>

<header class="modern-header">
  <div class="header-inner">
    <div class="nav-toggle" id="nav-toggle">
      <i class="fas fa-bars"></i>
    </div>

    <div class="nav-left" id="nav-left">
      <div class="dropdown">
        <a href="#" class="nav-link dropdown-toggle"><i class="fas fa-comments"></i> Forum <i class="fas fa-caret-down"></i></a>
        <div class="dropdown-menu">
          <a href="index.php"><i class="fas fa-home"></i> Strona główna</a>
          <a href="staff.php"><i class="fas fa-user-shield"></i> Administracja</a>
          <a href="badges.php"><i class="fas fa-medal"></i> Lista odznak</a>
          <a href="titles.php"><i class="fas fa-crown"></i> Lista tytułów</a>
          <?php if (isset($_SESSION['username'])): ?>
           <a href="ch_recovery.php"><i class="fas fa-key"></i> Zmień kod odzyskiwania</a>
           <a href="shop.php"><i class="fas fa-store"></i> Sklep</a>
          <?php else: ?>
          <a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Zaloguj</a>
          <a href="register.php" class="nav-link"><i class="fas fa-user-plus"></i> Rejestracja</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="dropdown">
        <a href="#" class="nav-link dropdown-toggle"><i class="fas fa-users"></i> Użytkownicy <i class="fas fa-caret-down"></i></a>
        <div class="dropdown-menu">
          <a href="users.php"><i class="fas fa-list"></i> Lista użytkowników</a>
          <a href="bans.php"><i class="fas fa-ban"></i> Lista banów</a>
          <a href="calendar.php"><i class="fas fa-calendar-alt"></i> Wydarzenia</a>
        </div>
      </div>

      <a href="search.php" class="nav-link"><i class="fas fa-search"></i> Szukaj</a>
    </div>

    <div class="logo-center">
      <img src="assets/img/logo.png" alt="Logo" />
    </div>

    <div class="nav-right">
  <?php if (isset($_SESSION['user_id'])): ?>
    <div class="user-dropdown">
      <a href="#" class="user-toggle">
        <i class="fas fa-user-circle fa-beat" style="color: var(--accent);"></i>
          Witaj, <?= htmlspecialchars($_SESSION['username']) ?>
          <i class="fas fa-caret-down" style="margin-left: 5px; font-size: 12px; color: #ccc;"></i>
      </a>
      <div class="user-menu">
        <a href="profile.php">Profil</a>
        <a href="edit_profile.php">Edytuj profil</a>
    
        <?php
          $stmt = $pdo->prepare("SELECT account_type FROM forum_users WHERE username = :username");
          $stmt->execute(['username' => $_SESSION['username']]);
          $acc = $stmt->fetchColumn();
        ?>

        <?php if (in_array($acc, ['mod', 'admin', 'owner', 'creator'])): ?>
          <a href="mcp.php">MCP</a>
        <?php endif; ?>

        <?php if (in_array($acc, ['admin', 'owner', 'creator'])): ?>
          <a href="admin/index.php">ACP</a>
        <?php endif; ?>
        
        <a href="logout.php">Wyloguj się</a>
      </div>
    </div>

    <?php
    if (isset($_SESSION['username'])):
        $stmt = $pdo->prepare("SELECT * FROM forum_notifications WHERE username = :username ORDER BY created_at DESC LIMIT 10");
        $stmt->execute(['username' => $_SESSION['username']]);
        $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $unread = array_filter($notifications, fn($n) => $n['is_read'] == 0);
    ?>

    <div class="notifications-dropdown">
      <a href="notifications.php"><?= count($unread) ?></a>
      <div class="notif-menu">
        <?php foreach (array_slice($notifications, 0, 5) as $notif): ?>
          <div class="notif-item">
            <?= htmlspecialchars($notif['message']) ?>
            <div class="notif-time"><?= date('d.m.Y H:i', strtotime($notif['created_at'])) ?></div>
          </div>
        <?php endforeach; ?>
        <div class="notif-footer">
          <a href="notifications.php">Zobacz wszystkie</a>
        </div>
      </div>
    </div>

    <?php 
    if (isset($_SESSION['username'])):
        $currentUser = $_SESSION['username'];

        $stmt = $pdo->prepare("
            SELECT * FROM forum_pms 
            WHERE receiver = :user 
            ORDER BY created_at DESC
            LIMIT 5
        ");
        $stmt->execute(['user' => $currentUser]);
        $latestMessages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $pdo->prepare("
            SELECT COUNT(*) FROM forum_pms 
            WHERE receiver = :user AND is_read = 0
        ");

        $countStmt->execute(['user' => $currentUser]);
        $newMessagesCount = $countStmt->fetchColumn();
    ?>
    <div class="convers-dropdown">
        <a href="pm.php" title="Prywatne wiadomości">
            <?php if ($newMessagesCount > 0): ?>
                <span class="badge"><?= $newMessagesCount ?></span>
            <?php endif; ?>
        </a>
        <div class="convers-menu">
            <?php if (count($latestMessages) > 0): ?>
                <?php foreach ($latestMessages as $msg): ?>
                    <div class="convers-item">
                        <strong><?= htmlspecialchars($msg['sender']) ?>:</strong>
                        <?= htmlspecialchars(mb_strimwidth($msg['message'], 0, 50, '...')) ?>
                        <div class="convers-time"><?= date('d.m.Y H:i', strtotime($msg['created_at'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="convers-item">Brak nowych wiadomości.</div>
            <?php endif; ?>
            <div class="convers-footer">
                <a href="pm.php">Zobacz wszystkie</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>
  <?php else: ?>
    <a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Zaloguj</a>
    <a href="register.php" class="nav-link"><i class="fas fa-user-plus"></i> Rejestracja</a>
  <?php endif; ?>
</div>
</header>

<!--
<header class="ips-header">
  <div class="topbar">
    <div class="container">
      <div class="top-left">
        <a href="#"><i class="fab fa-discord"></i></a>
        <a href="#"><i class="fab fa-steam"></i></a>
        <a href="#"><i class="fab fa-tiktok"></i></a>
      </div>
      <div class="top-right">
        <?php if ($isLoggedIn): ?>
          <span>Witaj, <b><?= htmlspecialchars($user['username']) ?></b></span>
          <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Wyloguj</a>
        <?php else: ?>
          <a href="login.php"><i class="fas fa-sign-in-alt"></i> Zaloguj</a>
          <a href="register.php"><i class="fas fa-user-plus"></i> Rejestracja</a>
        <?php endif; ?>
      </div>
    </div>
  </div>


  <div class="mainbar container">

    <div class="logo">
      <a href="index.php"><img src="assets/logo.png" alt="Forum"></a>
    </div>


    <nav class="main-nav" id="main-nav">
      <div class="dropdown">
        <a href="#" class="nav-link"><i class="fas fa-comments"></i> Forum <i class="fas fa-caret-down"></i></a>
        <div class="mega-menu">
          <a href="index.php"><i class="fas fa-home"></i> Strona główna</a>
          <a href="staff.php"><i class="fas fa-user-shield"></i> Administracja</a>
          <a href="badges.php"><i class="fas fa-medal"></i> Odznaki</a>
          <a href="titles.php"><i class="fas fa-crown"></i> Tytuły</a>
        </div>
      </div>
      <div class="dropdown">
        <a href="#" class="nav-link"><i class="fas fa-users"></i> Użytkownicy <i class="fas fa-caret-down"></i></a>
        <div class="mega-menu">
          <a href="users.php"><i class="fas fa-list"></i> Lista</a>
          <a href="bans.php"><i class="fas fa-ban"></i> Bany</a>
          <a href="calendar.php"><i class="fas fa-calendar-alt"></i> Wydarzenia</a>
        </div>
      </div>
      <div class="dropdown">
        <a href="#" class="nav-link"><i class="fas fa-server"></i> Serwery <i class="fas fa-caret-down"></i></a>
        <div class="mega-menu">
          <a href="#"><i class="fas fa-gamepad"></i> Minecraft</a>
          <a href="#"><i class="fas fa-headset"></i> TeamSpeak</a>
        </div>
      </div>
    </nav>


    <div class="userbox">
      <?php if ($isLoggedIn): ?>

        <div class="icon-dropdown">
          <a href="#"><i class="fa-solid fa-bell"></i>
            <?php if (count($unread) > 0): ?><span class="badge"><?= count($unread) ?></span><?php endif; ?>
          </a>
          <div class="dropdown-content">
            <?php if (count($unread) > 0): ?>
              <?php foreach ($unread as $notif): ?>
                <div class="notif-item"><?= htmlspecialchars($notif['content']) ?></div>
              <?php endforeach; ?>
              <a href="notifications.php" class="dropdown-footer">Zobacz wszystkie</a>
            <?php else: ?>
              <div class="notif-item">Brak powiadomień</div>
            <?php endif; ?>
          </div>
        </div>

        <div class="icon-dropdown">
          <a href="messages.php"><i class="fa-solid fa-envelope"></i>
            <?php if ($newMessagesCount > 0): ?><span class="badge"><?= $newMessagesCount ?></span><?php endif; ?>
          </a>
        </div>

        <a href="create_post.php" class="add-post"><i class="fa-solid fa-plus"></i></a>

        <div class="icon-dropdown profile-dropdown">
          <a href="#"><img src="<?= $user['avatar'] ?? 'assets/default-avatar.png' ?>" class="avatar"> <?= htmlspecialchars($user['username']) ?> <i class="fas fa-caret-down"></i></a>
          <div class="dropdown-content">
            <a href="profile.php?id=<?= $user['id'] ?>"><i class="fa-solid fa-id-badge"></i> Profil</a>
            <a href="settings.php"><i class="fa-solid fa-gear"></i> Ustawienia</a>
            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Wyloguj</a>
          </div>
        </div>
      <?php endif; ?>

      <div class="search-toggle" id="search-toggle"><i class="fas fa-search"></i></div>
    </div>

   
    <div class="nav-toggle" id="nav-toggle"><i class="fa-solid fa-bars"></i></div>
  </div>
  <div class="search-overlay" id="search-overlay">
    <form action="search.php" method="get">
      <input type="text" name="q" placeholder="Wpisz szukaną frazę...">
      <button type="submit"><i class="fas fa-search"></i></button>
    </form>
  </div>

</header>

<script>
document.getElementById('nav-toggle').addEventListener('click', () => {
  document.getElementById('main-nav').classList.toggle('show');
});
document.getElementById('search-toggle').addEventListener('click', () => {
  document.getElementById('search-overlay').classList.toggle('active');
});
</script>
-->


<?php if (!empty($settings['christmas']) && $settings['christmas'] == 1): ?>
    <div class="christmas-lights-container">
        <?php for ($i = 0; $i < 40; $i++): ?>
            <div class="light-bulb" style="left: <?= $i * 2.5 ?>%; animation-delay: <?= rand(0, 2000) / 1000 ?>s;"></div>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php if (!empty($settings['newyear']) && $settings['newyear'] == 1): ?>
    <div class="newyear-banner">🎉 Szczęśliwego Nowego Roku! 🎆</div>
    <canvas id="fireworks-canvas"></canvas>
<?php endif; ?>

<?php if (!empty($settings['valentine']) && $settings['valentine'] == 1): ?>
    <div class="valentine-banner">💖 Szczęśliwych Walentynek! 🌹</div>
    <canvas id="valentine-canvas"></canvas>
<?php endif; ?>

<?php if (!empty($settings['easter'])): ?>
    <div class="easter-banner">🐣 Wesołych Świąt Wielkanocnych!</div>
    <canvas id="easter-canvas"></canvas>
<?php endif; ?>

<?php if (!empty($settings['birthday'])): ?>
    <div class="birthday-banner">🎉 Świętujemy urodziny forum uDantego.pl! 🎂</div>
    <canvas id="birthday-canvas"></canvas>
<?php endif; ?>

<?php if (!empty($settings['halloween'])): ?>
    <div class="halloween-banner">🎃 Strasznie fajny czas – Halloween na forum uDantego! 👻</div>
    <div id="halloween-overlay">
        <img src="assets/img/ghost.png" class="halloween-item ghost" />
        <img src="assets/img/pumpkin.png" class="halloween-item pumpkin" />
        <img src="assets/img/spider.png" class="halloween-item spider" />
    </div>
<?php endif; ?>


<?php
$stmt = $pdo->prepare("SELECT is_accepted FROM forum_users WHERE username = :username");
$stmt->execute(['username' => $_SESSION['username']]);
$isAccepted = (int)$stmt->fetchColumn();

$botId = 6;

try {
    $stmt = $pdo->prepare("
        UPDATE forum_users 
        SET last_activity = NOW(), 
            last_visit = NOW() 
        WHERE id = :id
    ");
    $stmt->execute(['id' => $botId]);
} catch (Exception $e) {
    error_log("Błąd aktualizacji statusu bota: " . $e->getMessage());
}
?>


<?php if (isset($_SESSION['username'])): ?>
  <?php if ($isAccepted === 0): ?>
      <div class="warning-banner">
          Twoje konto czeka na zatwierdzenie przez administrację. Nie masz jeszcze dostępu do pełnej funkcjonalności forum.
      </div>
  <?php endif; ?>
<?php endif; ?>

<?php
$stmt = $pdo->query("SELECT * FROM forum_announcements ORDER BY created_at DESC LIMIT 5");
$announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php if ($announcements): ?>
<div class="slider-announcements-wrapper">
  <div class="slider-arrow left" onclick="prevAnnouncement()">&#10094;</div>

  <div class="slider-announcements">
    <?php foreach ($announcements as $index => $a): ?>
      <div class="announcement <?= $index === 0 ? 'active' : '' ?> type-<?= $a['type'] ?>">
        <?php if (!empty($a['image'])): ?>
          <div class="announcement-bg"
               style="background-image:url('<?= htmlspecialchars($a['image']) ?>');"></div>
        <?php endif; ?>

        <div class="announcement-date"><?= date('d.m.Y H:i', strtotime($a['created_at'])) ?></div>
        <div class="announcement-author">
          <?= $a['icon'] ? "<i class='{$a['icon']}'></i>" : '' ?>
          <?= htmlspecialchars($a['author']) ?>
          <span class="announcement-type type-<?= $a['type'] ?>">
            <?= strtoupper($a['type']) ?>
          </span>
        </div>
        <div class="announcement-text"><?= htmlspecialchars($a['content']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="slider-arrow right" onclick="nextAnnouncement()">&#10095;</div>
</div>
<?php endif; ?>
        

<script>
  document.addEventListener('DOMContentLoaded', () => {
  const announcements = document.querySelectorAll('.announcement');
  const dotsContainer = document.getElementById('announcementDots');
  let index = 0;

  function showAnnouncement(i) {
    announcements.forEach((a, idx) => {
      a.classList.toggle('active', idx === i);
      dotsContainer.children[idx].classList.toggle('active', idx === i);
    });
  }

  function createDots() {
    announcements.forEach((_, i) => {
      const dot = document.createElement('span');
      if (i === 0) dot.classList.add('active');
      dot.addEventListener('click', () => {
        index = i;
        showAnnouncement(index);
      });
      dotsContainer.appendChild(dot);
    });
  }

  function nextAnnouncement() {
    index = (index + 1) % announcements.length;
    showAnnouncement(index);
  }

  function prevAnnouncement() {
    index = (index - 1 + announcements.length) % announcements.length;
    showAnnouncement(index);
  }

  // Dots
  createDots();

  // Buttons
  document.getElementById('nextAnnouncement').addEventListener('click', nextAnnouncement);
  document.getElementById('prevAnnouncement').addEventListener('click', prevAnnouncement);

  // Auto
  setInterval(nextAnnouncement, 7000);
});
</script>

<script>
  document.getElementById('nav-toggle').addEventListener('click', function () {
    const nav = document.getElementById('nav-left');
    nav.classList.toggle('show');
  });
</script>

<script>
  document.addEventListener("DOMContentLoaded", function () {
    const dropdownToggles = document.querySelectorAll(".nav-left .dropdown-toggle");

    dropdownToggles.forEach(toggle => {
      toggle.addEventListener("click", function (e) {
        e.preventDefault(); 
        const menu = this.nextElementSibling;
        if (menu) {
          menu.style.display = (menu.style.display === "block") ? "none" : "block";
        }
      });
    });

    document.addEventListener("click", function (e) {
      dropdownToggles.forEach(toggle => {
        const menu = toggle.nextElementSibling;
        if (menu && !toggle.contains(e.target) && !menu.contains(e.target)) {
          menu.style.display = "none";
        }
      });
    });
  });
</script>

<script src="assets/scripts/ripple.js"></script>