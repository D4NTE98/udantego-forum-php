<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../include/db.php';

if (!isset($_SESSION['username'])) {
    http_response_code(401);
    header('Location: ../login.php');
    exit;
}

$username = $_SESSION['username'];

$input = json_decode(file_get_contents('php://input'), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($input['question'])) {
        $question = trim($input['question']);
        if ($question === '') {
            echo json_encode(['error' => 'Pytanie nie może być puste']);
            exit;
        }
        $stmt = $pdo->prepare("INSERT INTO forum_helpchat (username, question) VALUES (:username, :question)");
        $stmt->bindValue(':username', $username, PDO::PARAM_STR);
        $stmt->bindValue(':question', $question, PDO::PARAM_STR);
        $stmt->execute();
        echo json_encode(['success' => true]);
        exit;
    }

    if (isset($input['reply'], $input['id']) && $username === 'admin') {
        $id = (int)$input['id'];
        $reply = trim($input['reply']);
        $answered_by = 'admin';

        $stmt = $pdo->prepare("UPDATE forum_helpchat SET answer = :answer, answered_by = :answered_by WHERE id = :id");
        $stmt->bindValue(':answer', $reply, PDO::PARAM_STR);
        $stmt->bindValue(':answered_by', $answered_by, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['success' => true]);
        exit;
    }

    if (isset($input['botReply'], $input['id']) && $username === 'admin') {
        $id = (int)$input['id'];

        $stmt = $pdo->prepare("SELECT question FROM forum_helpchat WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $q = strtolower($row['question']);
            $answer = "Przepraszam, nie znam odpowiedzi.";

            if (strpos($q, 'avatar') !== false) {
                $answer = "Aby zmienić avatar, przejdź do ustawień profilu.";
            } elseif (strpos($q, 'reputacj') !== false) {
                $answer = "Reputację zdobywasz za pomocne posty.";
            } elseif (strpos($q, 'regulamin') !== false) {
                $answer = "Regulamin znajdziesz tutaj: /regulamin.php";
            }

            $answered_by = 'bot';
            $stmt2 = $pdo->prepare("UPDATE forum_helpchat SET answer = :answer, answered_by = :answered_by WHERE id = :id");
            $stmt2->bindValue(':answer', $answer, PDO::PARAM_STR);
            $stmt2->bindValue(':answered_by', $answered_by, PDO::PARAM_STR);
            $stmt2->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt2->execute();

            echo json_encode(['success' => true]);
            exit;
        }
        echo json_encode(['error' => 'Nie znaleziono pytania']);
        exit;
    }

    echo json_encode(['error' => 'Nieznane zapytanie']);
    exit;
}

$stmt = $pdo->query("SELECT * FROM forum_helpchat ORDER BY created_at DESC LIMIT 20");
$chat = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_reverse($chat));
exit;
