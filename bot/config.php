<?php
$host = "";
$user = "";
$pass = "";
$db   = "";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Błąd połączenia z bazą: " . $conn->connect_error);
}

session_start();
?>