<?php


if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_login.php');
    exit;
}

$totalUsers = $pdo->query('SELECT COUNT(*) FROM forum_users')->fetchColumn();
$totalPosts = $pdo->query('SELECT COUNT(*) FROM forum_posts')->fetchColumn();
$totalCategories = $pdo->query('SELECT COUNT(*) FROM forum_categories')->fetchColumn();
$totalSubcategories = $pdo->query('SELECT COUNT(*) FROM forum_subcategories')->fetchColumn();
$totalTopics = $pdo->query('SELECT COUNT(*) FROM forum_subposts')->fetchColumn();

$activeUsers = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM forum_posts WHERE created_at >= NOW() - INTERVAL 1 DAY")->fetchColumn();

$postsLastWeek = $pdo->query("SELECT COUNT(*) FROM forum_posts WHERE created_at >= NOW() - INTERVAL 7 DAY")->fetchColumn();

$mostActiveUser = $pdo->query("
    SELECT username, COUNT(*) as post_count 
    FROM forum_posts 
    JOIN forum_users ON forum_posts.user_id = forum_users.id 
    GROUP BY user_id 
    ORDER BY post_count DESC 
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);

$avgPostsPerUser = $totalUsers > 0 ? round($totalPosts / $totalUsers, 2) : 0;

$stmt = $pdo->query('SELECT username, email, account_type, created_at FROM forum_users ORDER BY created_at DESC');
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Posty z ostatnich 7 dni (data, liczba)
$postsPerDay = $pdo->query("
    SELECT DATE(created_at) as day, COUNT(*) as count
    FROM forum_posts
    WHERE created_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY day
    ORDER BY day ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Aktywność użytkowników (top 5)
$topUsers = $pdo->query("
    SELECT u.username, COUNT(*) as posts
    FROM forum_posts p
    JOIN forum_users u ON p.user_id = u.id
    GROUP BY u.username
    ORDER BY posts DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Top reputacja
$topReputation = $pdo->query("
    SELECT username, reputation 
    FROM forum_users 
    ORDER BY reputation DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Najczęściej odwiedzane tematy
$popularTopics = $pdo->query("
    SELECT title, views 
    FROM forum_posts 
    ORDER BY views DESC 
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statystyki Forum</title>
    <link rel="stylesheet" href="../assets/styles/style-admin.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body>
   
    <main class="admin-content">
        <section class="stats">
            <h2>
                <i class="fa-solid fa-chart-column fa-bounce"></i> Statystyki
            </h2>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-user"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Użytkownicy</span>
                        <span class="stat-value"><?= number_format($totalUsers) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-comments"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Posty</span>
                        <span class="stat-value"><?= number_format($totalPosts) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-comment-dots"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Tematy</span>
                        <span class="stat-value"><?= number_format($totalTopics) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-folder"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Kategorie</span>
                        <span class="stat-value"><?= number_format($totalCategories) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-folder-tree"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Podkategorie</span>
                        <span class="stat-value"><?= number_format($totalSubcategories) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-user-clock"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Aktywni (24h)</span>
                        <span class="stat-value"><?= number_format($activeUsers) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-week"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Posty (7 dni)</span>
                        <span class="stat-value"><?= number_format($postsLastWeek) ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-crown"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Najaktywniejszy</span>
                        <span class="stat-value"><?= $mostActiveUser
                            ? htmlspecialchars($mostActiveUser['username']) . ' (' . number_format($mostActiveUser['post_count']) . ')'
                            : 'Brak danych'
                        ?></span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="stat-info">
                        <span class="stat-title">Śr. postów / user</span>
                        <span class="stat-value"><?= number_format($avgPostsPerUser, 2) ?></span>
                    </div>
                </div>
            </div>

            <h3>📊 Wykresy aktywności</h3>
            <div class="chart-grid">
                <div class="chart-box">
                    <canvas id="postsChart"></canvas>
                </div>
                <div class="chart-box">
                    <canvas id="activityChart"></canvas>
                </div>
                <div class="chart-box">
                    <canvas id="reputationChart"></canvas>
                </div>
                <div class="chart-box">
                    <canvas id="topicsChart"></canvas>
                </div>
            </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    const postsCtx = document.getElementById('postsChart');
    new Chart(postsCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_column($postsPerDay, 'day')) ?>,
            datasets: [{
                label: 'Posty dziennie',
                data: <?= json_encode(array_column($postsPerDay, 'count')) ?>,
                backgroundColor: 'rgba(255, 76, 76, 0.2)',
                borderColor: '#ff4c4c',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });

    const activityCtx = document.getElementById('activityChart');
    new Chart(activityCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($topUsers, 'username')) ?>,
            datasets: [{
                label: 'Posty',
                data: <?= json_encode(array_column($topUsers, 'posts')) ?>,
                backgroundColor: '#4caf50'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });

    const repCtx = document.getElementById('reputationChart');
    new Chart(repCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($topReputation, 'username')) ?>,
            datasets: [{
                label: 'Reputacja',
                data: <?= json_encode(array_column($topReputation, 'reputation')) ?>,
                backgroundColor: '#ff9800'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });

    const topTopicsCtx = document.getElementById('topicsChart');
    new Chart(topTopicsCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($popularTopics, 'title')) ?>,
            datasets: [{
                label: 'Wyświetlenia',
                data: <?= json_encode(array_column($popularTopics, 'views')) ?>,
                backgroundColor: '#2196f3'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });
    </script>
</body>
</html>
