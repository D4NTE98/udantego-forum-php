<?php
function getOnlinePlayers($ip, $type) {
    // Symulacja pobierania liczby graczy online
    // W rzeczywistości tutaj powinno być połączenie z API serwera
    switch ($type) {
        case 'Minecraft':
            return rand(0, 100); // Losowa liczba graczy dla Minecraft
        case 'CS 1.6':
            return rand(0, 32); // Losowa liczba graczy dla CS 1.6
        case 'CS2':
            return rand(0, 64); // Losowa liczba graczy dla CS2
        default:
            return 0;
    }
}
?>