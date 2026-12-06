<?php
session_start();
require 'include/db.php';
include("include/header.php");
require_once 'include/check_ban.php';

$settingStmt = $pdo->query("SELECT setting_key, setting_value FROM forum_settings");
$settings = [];
while ($row = $settingStmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

if (!empty($settings['techpause']) && $settings['techpause'] == 1 && basename($_SERVER['PHP_SELF']) !== 'techpause.php' && ($_SESSION['account_type'] ?? '') !== 'creator') {
    header("Location: techpause.php");
    exit;
}

setlocale(LC_TIME, 'pl_PL.UTF-8');

$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

$firstDay = mktime(0, 0, 0, $month, 1, $year);
$daysInMonth = date('t', $firstDay);
$startDay = date('w', $firstDay); 
$monthName = strftime('%B', $firstDay);

$stmt = $pdo->prepare("SELECT * FROM forum_events WHERE MONTH(event_date) = :month AND YEAR(event_date) = :year ORDER BY event_date ASC");
$stmt->execute(['month' => $month, 'year' => $year]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

$eventMap = [];
foreach ($events as $e) {
    $d = date('j', strtotime($e['event_date']));
    $eventMap[$d][] = $e;
}

$formatter = new IntlDateFormatter('pl_PL', IntlDateFormatter::LONG, IntlDateFormatter::NONE);
$formatter->setPattern('LLLL yyyy');
$formattedDate = $formatter->format($firstDay);
?>

<link rel="stylesheet" href="assets/styles/style-calendar.css">

<div class="calendar-wrapper">
    <h2>Kalendarz wydarzeń - <?= $formattedDate ?></h2>

    <div class="calendar-nav">
        <a href="?month=<?= $month == 1 ? 12 : $month - 1 ?>&year=<?= $month == 1 ? $year - 1 : $year ?>">← Poprzedni</a>
        <a href="?month=<?= $month == 12 ? 1 : $month + 1 ?>&year=<?= $month == 12 ? $year + 1 : $year ?>">Następny →</a>
    </div>

    <?php if (!empty($events)): ?>
    <div class="upcoming-events">
        <h3>📅 Nadchodzące wydarzenia</h3>
        <ul>
            <?php foreach (array_slice($events, 0, 5) as $ev): ?>
                <li>
                    <strong><?= date('d.m.Y', strtotime($ev['event_date'])) ?>:</strong> 
                    <?= htmlspecialchars($ev['title']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <table class="calendar">
        <thead>
            <tr>
                <th>Pon.</th><th>Wt.</th><th>Śr.</th><th>Czw.</th><th>Pt.</th><th>Sob.</th><th>Nd.</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $day = 1;
            $cell = 1;

            echo "<tr>";
            for ($i = 1; $i <= ($startDay == 0 ? 6 : $startDay - 1); $i++) {
                echo "<td></td>";
                $cell++;
            }

            while ($day <= $daysInMonth) {
                $hasEvent = isset($eventMap[$day]);
                $todayClass = ($day == date('j') && $month == date('n') && $year == date('Y')) ? 'today' : '';
                $class = $hasEvent ? 'event-day' : '';
                
                echo "<td class='$class $todayClass' data-day='$day'>";
                echo "<strong>$day</strong>";

                if ($hasEvent) {
                    foreach ($eventMap[$day] as $ev) {
                        echo "<div class='event' data-title='" . htmlspecialchars($ev['title']) . "' data-desc='" . htmlspecialchars($ev['description']) . "'>";
                        echo "📌 " . htmlspecialchars($ev['title']);
                        echo "</div>";
                    }
                }

                echo "</td>";
                if ($cell % 7 == 0) echo "</tr><tr>";
                $day++;
                $cell++;
            }

            while ($cell % 7 != 1) {
                echo "<td></td>";
                $cell++;
            }

            echo "</tr>";
            ?>
        </tbody>
    </table>
</div>

<?php include("include/footer.php"); ?>

<!-- Modal szczegółów wydarzenia -->
<div id="eventModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h3 id="modalTitle"></h3>
        <p id="modalDesc"></p>
    </div>
</div>

<script>
document.querySelectorAll('.event').forEach(ev => {
    ev.addEventListener('click', (e) => {
        document.getElementById('modalTitle').innerText = ev.dataset.title;
        document.getElementById('modalDesc').innerText = ev.dataset.desc || "Brak dodatkowych informacji.";
        document.getElementById('eventModal').style.display = 'block';
    });
});

document.querySelector('.modal .close').addEventListener('click', () => {
    document.getElementById('eventModal').style.display = 'none';
});

window.addEventListener('click', (e) => {
    if (e.target.id === 'eventModal') {
        document.getElementById('eventModal').style.display = 'none';
    }
});
</script>
