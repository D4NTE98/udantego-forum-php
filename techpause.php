<?php
require_once 'include/db.php';
require_once 'func/groups.php'; 
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>uDantego.pl - Przerwa techniczna</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --accent: #e74c3c;        
            --accent-hover: #c0392b;
            --accent-glow: rgba(255, 76, 76, 0.4);
        }

        body {
            background: url('https://udantego.pl/assets/img/panel.png') no-repeat center center;
            background-size: cover; 
            color: #fff;
            font-family: 'Poppins', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            text-align: center;
        }

        .container {
            background: rgba(11, 11, 11, 0.45);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.5), 0 0 20px #111111c9;
            max-width: 650px;
            width: 100%;
        }

        h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--accent);
            text-shadow: 0 0 15px var(--accent-glow);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { text-shadow: 0 0 10px var(--accent-glow); }
            50% { text-shadow: 0 0 25px var(--accent-glow); }
            100% { text-shadow: 0 0 10px var(--accent-glow); }
        }

        p {
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }

        .countdown {
            font-size: 1.3rem;
            margin-top: 15px;
            margin-bottom: 25px;
            color: #fff;
            text-shadow: 0 0 10px var(--accent-glow);
        }

        .contacts {
            margin-top: 20px;
        }

        .contacts a {
            display: inline-block;
            margin: 0 10px;
            font-size: 1.8rem;
            color: #fff;
            transition: color 0.3s ease, transform 0.2s;
        }

        .contacts a:hover {
            color: var(--accent);
            transform: scale(1.2);
        }

        .tech-admin {
            margin-top: 25px;
            font-size: 1rem;
            color: #aaa;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛠 Przerwa techniczna</h1>
        <p>Forum <strong>uDantego.pl</strong> jest chwilowo niedostępne z powodu konserwacji.</p>
        <p>Spróbuj ponownie później. Dziękujemy za cierpliwość!</p>

        <div class="countdown" id="countdown">Ładowanie...</div>

        <div class="contacts">
            <a href="https://discord.gg/DQPq7Hq9Cx" title="Discord" target="_blank"><i class="fab fa-discord"></i></a>
            <a href="#" title="TeamSpeak 3"><i class="fas fa-headset"></i></a>
            <a href="https://steamcommunity.com/groups/uDantego" title="Grupa Steam" target="_blank"><i class="fab fa-steam"></i></a>
        </div>

        <div class="tech-admin">
            <p>Osoba odpowiedzialna za sprawy techniczne:</p>
            <strong><?php echo renderUsername($pdo, "D4NTE"); ?></strong>
        </div>
    </div>

    <script>
        const endDate = new Date("Aug 10, 2026 18:00:00").getTime();

        const countdownElement = document.getElementById("countdown");

        function updateCountdown() {
            const now = new Date().getTime();
            const distance = endDate - now;

            if (distance <= 0) {
                countdownElement.innerHTML = "Forum jest ponownie online!";
                return;
            }

            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            countdownElement.innerHTML = `Powrót za: ${days}d ${hours}g ${minutes}m ${seconds}s`;
        }

        setInterval(updateCountdown, 1000);
        updateCountdown();
    </script>
</body>
</html>
