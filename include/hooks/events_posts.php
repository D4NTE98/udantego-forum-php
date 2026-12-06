<?php
require_once '../include/events.php';

registerEvent('onPostCreate', function($data) {
    //file_put_contents('logs/posts.log', "[CREATE] {$data['author']} - {$data['title']}\n", FILE_APPEND);
});

registerEvent('onPostEdit', function($data) {
    $msg = [
        'content' => "**Post zaktualizowany przez {$data['author']}**: {$data['title']}"
    ];
    //file_get_contents("https://udantego.pl/api/dc.php?content=" . urlencode($msg['content']));
});
?>