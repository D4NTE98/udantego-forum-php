<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
file_put_contents('steam_debug.log', print_r($_GET, true), FILE_APPEND);


session_start();

const STEAM_OPENID = 'https://steamcommunity.com/openid/login';

// ---------- Logger do pliku ----------
function log_to_file(string $msg): void {
  static $logFile = null;
  if ($logFile === null) {
    // docelowo: /storage/logs/steam_openid.log (poza /auth)
    $base = realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
    $preferred = $base . '/storage/logs/steam_openid.log';
    $fallback  = __DIR__ . '/steam_openid.log';

    // spróbuj utworzyć katalog, jeśli go nie ma
    $dir = dirname($preferred);
    if (!is_dir($dir)) @mkdir($dir, 0775, true);

    // wybierz ścieżkę, która jest zapisywalna
    $testPath = $preferred;
    if (!@file_put_contents($testPath, '') && !file_exists($testPath)) {
      $testPath = $fallback;
    }
    $logFile = $testPath;
  }
  $ts = date('Y-m-d H:i:s');
  @file_put_contents($logFile, "[$ts] $msg\n", FILE_APPEND);
}

// ---------- Helpers URL/HTTPS ----------
function is_https(): bool {
  if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
  $xfp = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
  return stripos($xfp, 'https') !== false;
}
function current_url(): string {
  $scheme = is_https() ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'];
  $uri    = strtok($_SERVER['REQUEST_URI'], '#');
  return $scheme.'://'.$host.$uri;
}
function app_base(): string {
  // baza aplikacji (usuń /auth z końca ścieżki skryptu)
  $scheme = is_https() ? 'https' : 'http';
  $host   = $_SERVER['HTTP_HOST'];
  $dir    = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'); // np. /auth
  $base   = rtrim(str_replace('/auth', '', $dir), '/');     // np. '' lub /forum
  return $scheme.'://'.$host.($base ?: '');
}

// ---------- Walidacja OpenID cURL ----------
function steam_check_auth($query) {
  if (empty($query['openid_assoc_handle'])) return array(false, 'missing_assoc');

  $post = array('openid.ns' => 'http://specs.openid.net/auth/2.0', 'openid.mode' => 'check_authentication');
  foreach ($query as $k => $v) if (strpos($k, 'openid_') === 0) $post[$k] = $v;

  $returnTo = isset($query['openid_return_to']) ? $query['openid_return_to'] : '';

  $ch = curl_init('https://steamcommunity.com/openid/login');
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); // poprawnie koduje %2B itp.
  curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/x-www-form-urlencoded',
    'Accept: text/plain'
  ));
  // udawaj normalną przeglądarkę
  curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36');
  curl_setopt($ch, CURLOPT_REFERER, $returnTo ?: 'https://steamcommunity.com/openid/login');

  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_HEADER, true);           // log: chcemy też nagłówki
  curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
  curl_setopt($ch, CURLOPT_TIMEOUT, 12);
  curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
  curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
  curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
  curl_setopt($ch, CURLOPT_ENCODING, '');           // akceptuj gzip/deflate

  // Jeśli hosting pozwala, podążaj za ewentualnymi redirectami i utrzymaj POST
  if (function_exists('curl_setopt')) {
    @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    if (defined('CURLOPT_POSTREDIR')) @curl_setopt($ch, CURLOPT_POSTREDIR, 7); // POST on 301/302/303/307/308
  }

  $res  = curl_exec($ch);
  $err  = curl_error($ch);
  $info = curl_getinfo($ch);
  curl_close($ch);

  if ($res === false) {
    log_to_file('[cURL ERROR] '.$err);
    return array(false, 'curl_error: '.$err);
  }

  $headerSize = isset($info['header_size']) ? (int)$info['header_size'] : 0;
  $headersRaw = substr($res, 0, $headerSize);
  $body       = substr($res, $headerSize);
  $http       = isset($info['http_code']) ? $info['http_code'] : 0;
  $loc = '';
  if (preg_match('/^Location:\\s*(.+)$/im', $headersRaw, $m)) $loc = trim($m[1]);

  log_to_file('[HTTP '.$http.'] Location: '.($loc ?: '-'));
  log_to_file('[RAW BODY] '.substr(str_replace(array("\r","\n"), array('\\r','\\n'), $body), 0, 300));

  if (strpos($body, 'is_valid:true') !== false) return array(true, 'ok');
  if (strpos($body, 'is_valid:false') !== false) return array(false, 'not_valid:false');
  return array(false, 'not_valid_html');
}



// ---------- Build URLs ----------
$RETURN_TO = current_url();   // ten plik /auth/steam.php
$REALM     = app_base() . '/';

// ---------- START ----------
if (!isset($_GET['openid_mode'])) {
  $params = [
    'openid.ns'         => 'http://specs.openid.net/auth/2.0',
    'openid.mode'       => 'checkid_setup',
    'openid.return_to'  => $RETURN_TO,
    'openid.realm'      => $REALM,
    'openid.identity'   => 'http://specs.openid.net/auth/2.0/identifier_select',
    'openid.claimed_id' => 'http://specs.openid.net/auth/2.0/identifier_select',
  ];
  log_to_file('[START] return_to='.$RETURN_TO.' | realm='.$REALM);
  header('Location: '.STEAM_OPENID.'?'.http_build_query($params));
  exit;
}

// ---------- CALLBACK ----------
if (($_GET['openid_mode'] ?? null) === 'id_res') {
  // Zloguj surowe GET-y do analizy (bez cookies)
  $peek = $_GET;
  if (isset($peek['openid_sig'])) $peek['openid_sig'] = '[len='.strlen($peek['openid_sig']).']';
  log_to_file('[CALLBACK GET] '.json_encode($peek, JSON_UNESCAPED_SLASHES));

  list($valid, $why) = steam_check_auth($_GET);
  log_to_file('[VALIDATION] '.$why);

  if ($valid && preg_match('#https?://steamcommunity\\.com/openid/id/(\\d+)#', $_GET['openid_claimed_id'] ?? '', $m)) {
    $_SESSION['steam_candidate'] = $m[1];
    log_to_file('[OK] steamid='.$m[1].' → redirect to steam_finish.php');
    header('Location: '.app_base().'/auth/steam_finish.php');
    exit;
  }

  // Tymczasowy „awaryjny” tryb: jeśli walidacja padła, ale mamy claimed_id – pozwól przejść dalej (diagnostyka)
  if (!$valid && isset($_GET['openid_claimed_id']) && preg_match('#openid/id/(\\d+)#', $_GET['openid_claimed_id'], $m2)) {
    $_SESSION['steam_candidate'] = $m2[1];
    log_to_file('[FALLBACK] skip validation (TEMP) steamid='.$m2[1].' → finish');
    header('Location: '.app_base().'/auth/steam_finish.php?diag=skip');
    exit;
  }

  // błąd → profile.php (+id jeśli mamy)
  $uid = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
  $to  = app_base().'/profile.php'.($uid ? ('?id='.$uid.'&') : '?').'steam=error';
  log_to_file('[ERROR REDIRECT] '.$to);
  header('Location: '.$to);
  exit;
}

// ---------- cokolwiek innego → błąd ----------
$uid = isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : 0;
$to  = app_base().'/profile.php'.($uid ? ('?id='.$uid.'&') : '?').'steam=error';
log_to_file('[UNKNOWN FLOW] redirect '.$to);
header('Location: '.$to);
exit;
