<?php
function getVisitorCount($file = 'ile.txt') {
    if (!file_exists($file)) {
        file_put_contents($file, '0');
    }

    $count = (int)file_get_contents($file);
    $count++;
    file_put_contents($file, (string)$count);

    return $count;
}

$visits = getVisitorCount();

include_once 'db.php';
include_once './func/groups.php';
?>

<footer class="footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- O nas -->
            <div class="footer-col">
                <h4><i class="fas fa-info-circle"></i> O nas</h4>
                <p>
                    <strong>uDantego.pl</strong> to sieć serwerów istniejąca od 2024 roku, założona przez <?= renderUsername($pdo, 'D4NTE') ?> & <?= renderUsername($pdo, 'PrezeSowa') ?>.
                    Oferujemy serwery CS 1.6, CS2, Minecraft, Discord i TeamSpeak.
                    <br>
                    <br>
                    <strong>Ważne:</strong>
                    <br>
                    Sieć by nie powróciła do działania w połowie 2025 gdyby nie osoby które wspierały mnie - <?= renderUsername($pdo, 'D4NTE') ?>, po stracie współzałożycielki sieci - <?= renderUsername($pdo, 'PrezeSowa') ?> <strong>[*]</strong>
                    <br>
                    <strong>Z podziękowaniami dla: </strong> <?= renderUsername($pdo, 'brvtal') ?> oraz <?= renderUsername($pdo, 'Shabaddy') ?>. 
                </p>
                <br>
                <p><strong>Odwiedziny strony:</strong> <?= number_format($visits, 0, ',', ' ') ?></p>
            </div>

            <!-- Linki -->
            <div class="footer-col">
                <h4><i class="fas fa-link"></i> Linki</h4>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Strona główna</a></li>
                    <li><a href="https://discord.gg/mMXmtHAsP7"><i class="fab fa-discord"></i> Discord</a></li>
                    <li><a href="#"><i class="fas fa-headset"></i> TeamSpeak3</a></li>
                    <li><a href="#"><i class="fas fa-gavel"></i> Regulaminy</a></li>
                </ul>
            </div>

            <!-- Społeczność -->
            <div class="footer-col">
                <h4><i class="fas fa-users"></i> Społeczność</h4>
                <div class="footer-socials">
                    <a href="https://discord.gg/mMXmtHAsP7" target="_blank"><i class="fab fa-discord"></i></a>
                    <a href="https://steamcommunity.com/groups/uDantego" target="_blank"><i class="fab fa-steam"></i></a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y'); ?> uDantego.pl | Silnik forum został napisany przez <strong>D4NTE</strong> | <a href="https://d4tech.pl" target="_blank">D4TECH.pl</a></p>
        </div>
    </div>

    <!--<button class="scroll-to-top" onclick="scrollToTop()" title="Wróć na górę"><i class="fas fa-angle-up"></i></button>-->
</footer>


<script>
    window.addEventListener('scroll', function () {
        const scrollBtn = document.querySelector('.scroll-to-top');
        if (window.scrollY > 300) {
            scrollBtn.style.display = 'flex';
        } else {
            scrollBtn.style.display = 'none';
        }
    });

    function scrollToTop() {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
</script>