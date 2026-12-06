<?php
require_once '../include/db.php';
require_once 'notify.php';

header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Musisz być zalogowany, aby wysłać zapytanie.']);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$type = $data['type'] ?? '';
$message = trim($data['message'] ?? '');

if ($message === '' || !in_array($type, ['bot', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Nieprawidłowe dane.']);
    exit;
}

$username = $_SESSION['username'];

if ($type === 'admin') {
    $stmt = $pdo->prepare("INSERT INTO forum_helpchat (username, message, status, created_at) VALUES (:username, :message, 'open', NOW())");
    $stmt->execute(['username' => $username, 'message' => $message]);

    echo json_encode(['success' => true, 'message' => 'Pytanie zostało przesłane do administracji.']);

    createNotification('admin', 'helpchat', "$username wysłał pytanie do panelu pomocy.");
} else {
    // Bot (symulacja AI lub lokalna odpowiedź)
    //$response = "To wygląda na ciekawe pytanie! Skontaktuj się z administracją jeśli potrzebujesz dokładnej odpowiedzi.";

    //echo json_encode(['success' => true, 'message' => '<b>Dantuś [BOT]:</b><br>' . htmlspecialchars($response)]);

    $faq = [
        'jak zmienić hasło' => 'Aby zmienić hasło, przejdź do swojego profilu i wybierz "Edytuj profil", a następnie wpisz nowe hasło.',
        'jak ustawić avatar' => 'Wejdź w "Edytuj profil" i załaduj plik w sekcji "Avatar". Maksymalny rozmiar to 1 MB.',
        'czy mogę pisać wiadomości prywatne' => 'Tak, po zatwierdzeniu konta możesz korzystać z systemu wiadomości prywatnych.',
        'czym są odznaki' => 'Odznaki to nagrody za aktywność – np. za liczbę postów lub reputację.',
        'co to jest reputacja' => 'Reputacja odzwierciedla wkład użytkownika w forum. Możesz ją zdobywać za pomocne odpowiedzi.',
        'jak dodać temat' => 'Wejdź do wybranej kategorii i kliknij "Dodaj temat".',
        'dlaczego nie mogę pisać' => 'Możliwe, że Twoje konto nie zostało jeszcze zatwierdzone przez administrację.',
        'jak działa oznaczanie' => 'Użyj @Nick, aby oznaczyć użytkownika w wiadomości lub poście.',
        'czy można logować się przez discord' => 'Jeśli ta funkcja jest aktywna, będzie dostępna na stronie logowania.',
        'czy forum ma ciemny motyw' => 'Tak, całe forum działa w ciemnym motywie z czerwonymi akcentami.'
    ];

    $matched = null;
    $lower = mb_strtolower($message);

    foreach ($faq as $key => $answer) {
        if (str_contains($lower, $key)) {
            $matched = $answer;
            break;
        }
    }

    if ($matched) {
        $response = $matched;
    } else {
        $response = "Nie znam jeszcze odpowiedzi na to pytanie. Skontaktuj się z administracją lub zadaj pytanie inaczej.";
    }

    echo json_encode([
        'success' => true,
        'message' => '<b>Dantuś [BOT]:</b><br>' . htmlspecialchars($response)
    ]);
}
