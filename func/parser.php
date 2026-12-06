<?php
function parseContent($text) {
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $text = preg_replace_callback('#&lt;iframe(.*?)&lt;/iframe&gt;#is', function($matches) {
        return '<iframe' . html_entity_decode($matches[1], ENT_QUOTES) . '</iframe>';
    }, $text);

    $bbcode = [
        '/\[b\](.*?)\[\/b\]/is'       => '<strong>$1</strong>',
        '/\[i\](.*?)\[\/i\]/is'       => '<em>$1</em>',
        '/\[u\](.*?)\[\/u\]/is'       => '<span style="text-decoration:underline;">$1</span>',
        '/\[center\](.*?)\[\/center\]/is' => '<div style="text-align:center;">$1</div>',
        '/\[code\](.*?)\[\/code\]/is' => '<pre class="bbcode-code">$1</pre>',
        '/\[url=(.*?)\](.*?)\[\/url\]/is' => '<a href="$1" target="_blank" rel="noopener noreferrer">$2</a>',
        '/\[img\](.*?)\[\/img\]/is'   => '<img src="$1" alt="Obrazek" style="max-width:100%;">',
        '/\[youtube\](.*?)\[\/youtube\]/is' => '<iframe width="560" height="315" src="https://www.youtube.com/embed/$1" frameborder="0" allowfullscreen></iframe>',
    ];

    foreach ($bbcode as $pattern => $replace) {
        $text = preg_replace($pattern, $replace, $text);
    }

    // Nowa linia na <br>
    return nl2br($text);
}

function parseContent2($text) {
    // Escape HTML
    $text = htmlspecialchars($text);

    // BBCode
    $text = preg_replace('/\[b\](.*?)\[\/b\]/is', '<strong>$1</strong>', $text);
    $text = preg_replace('/\[i\](.*?)\[\/i\]/is', '<em>$1</em>', $text);
    $text = preg_replace('/\[u\](.*?)\[\/u\]/is', '<u>$1</u>', $text);
    $text = preg_replace('/\[code\](.*?)\[\/code\]/is', '<div class="bbcode-code">$1</div>', $text);
    $text = preg_replace('/\[center\](.*?)\[\/center\]/is', '<div style="text-align:center;">$1</div>', $text);
    $text = preg_replace('/\[url=(.*?)\](.*?)\[\/url\]/is', '<a href="$1" target="_blank" rel="noopener noreferrer">$2</a>', $text);
    $text = preg_replace('/\[img\](.*?)\[\/img\]/is', '<img src="$1" alt="Obrazek" style="max-width:100%;">', $text);
    $text = preg_replace('/\[youtube\](.*?)\[\/youtube\]/is', '<iframe width="100%" height="315" src="https://www.youtube.com/embed/$1" frameborder="0" allowfullscreen></iframe>', $text);

    // Linki do YouTube
    $text = preg_replace_callback('/https?:\/\/(www\.)?youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/i', function ($matches) {
        return '<iframe width="100%" height="315" src="https://www.youtube.com/embed/' . $matches[2] . '" frameborder="0" allowfullscreen></iframe>';
    }, $text);

    $text = preg_replace_callback('/https?:\/\/youtu\.be\/([a-zA-Z0-9_-]+)/i', function ($matches) {
        return '<iframe width="100%" height="315" src="https://www.youtube.com/embed/' . $matches[1] . '" frameborder="0" allowfullscreen></iframe>';
    }, $text);

    // Oznaczenia @Nick
    $text = preg_replace_callback('/@([a-zA-Z0-9_]+)/', function ($matches) {
        $username = htmlspecialchars($matches[1]);
        return '<a href="profile.php?username=' . urlencode($username) . '" class="mention">@' . $username . '</a>';
    }, $text);

    // Nowe linie
    return nl2br($text);
}

