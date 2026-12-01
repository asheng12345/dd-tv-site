<?php
/**
 * 图片代理 + 本地磁盘缓存（2.0.9 首页提速）
 *
 * GET /img.php?u=<urlencode(源图)>
 *  - 只放行公网 image/* （禁内网/本机，防 SSRF；采集源图床会变，故不写死域名白名单）
 *  - 首次回源抓取后落盘 static/imgcache/xx/<md5>.<ext>，之后直接读本地
 *  - 回源失败一律 302 回源图，保证「代理挂了也不影响出图」
 *  - 长缓存头，客户端/中间层可缓存 30 天
 */

$CACHE_DIR = __DIR__ . '/static/imgcache';
$TTL       = 2592000;   // 30 天
$MAX_BYTES = 6 * 1024 * 1024;

function bail($code)
{
    http_response_code($code);
    exit;
}

function redirect($u)
{
    header('Location: ' . $u, true, 302);
    header('Cache-Control: public, max-age=600');
    exit;
}

function mime_of($ext)
{
    switch ($ext) {
        case 'png':
            return 'image/png';
        case 'webp':
            return 'image/webp';
        case 'gif':
            return 'image/gif';
        default:
            return 'image/jpeg';
    }
}

function serve($file, $ext, $ttl)
{
    header('Content-Type: ' . mime_of($ext));
    header('Cache-Control: public, max-age=' . $ttl);
    header('Content-Length: ' . (int)@filesize($file));
    header('X-Robots-Tag: noindex');
    readfile($file);
    exit;
}

/** @return array{0:string,1:string}|false  [body, mime] */
function fetch($u, $max)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($u);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Linux; Android 13) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER     => array('Accept: image/*,*/*;q=0.8'),
        ));
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($code >= 200 && $code < 300 && is_string($body) && strlen($body) >= 64) {
            if (strlen($body) > $max) {
                return false;
            }
            return array($body, strtolower($type));
        }
        return false;
    }
    $ctx = stream_context_create(array('http' => array(
        'method' => 'GET', 'timeout' => 10, 'ignore_errors' => true,
        'header' => "User-Agent: Mozilla/5.0\r\nAccept: image/*,*/*;q=0.8\r\n",
    )));
    $body = @file_get_contents($u, false, $ctx, 0, $max);
    if ($body === false || strlen($body) < 64) {
        return false;
    }
    return array($body, '');
}

/* ---------------- 入参校验 ---------------- */

$raw = isset($_GET['u']) ? (string)$_GET['u'] : '';
if ($raw === '') {
    bail(400);
}
$u = rawurldecode($raw);
if (!preg_match('#^https?://#i', $u)) {
    bail(400);
}

$host = strtolower((string)parse_url($u, PHP_URL_HOST));
if ($host === ''
    || preg_match('/^(localhost|127\.|10\.|192\.168\.|169\.254\.|0\.)/i', $host)
    || preg_match('/^172\.(1[6-9]|2[0-9]|3[01])\./', $host)
    || preg_match('/^\[?(::1|fe80:|fc|fd)/i', $host)) {
    bail(403);
}
$ip = @gethostbyname($host);
if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)
    && preg_match('/^(127\.|10\.|192\.168\.|169\.254\.|172\.(1[6-9]|2[0-9]|3[01])\.)/', $ip)) {
    bail(403);
}

$path = (string)parse_url($u, PHP_URL_PATH);
$ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
if ($ext === 'jpeg') {
    $ext = 'jpg';
}
if (!in_array($ext, array('jpg', 'png', 'webp', 'gif'), true)) {
    $ext = 'jpg';
}

$key   = md5($u);
$dir   = $CACHE_DIR . '/' . substr($key, 0, 2);
$file  = $dir . '/' . $key . '.' . $ext;
$mtime = is_file($file) ? (int)filemtime($file) : 0;

if ($mtime > 0 && (time() - $mtime) < $TTL) {
    serve($file, $ext, $TTL);
}

/* ---------------- 回源 ---------------- */

if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}
$got = fetch($u, $MAX_BYTES);
if ($got === false) {
    redirect($u);
}
list($body, $ctype) = $got;
if ($ctype !== '' && strpos($ctype, 'image/') !== 0) {
    redirect($u);
}
if ($ctype === 'image/png') {
    $ext = 'png';
} elseif ($ctype === 'image/webp') {
    $ext = 'webp';
} elseif ($ctype === 'image/gif') {
    $ext = 'gif';
} else {
    $ext = 'jpg';
}
$file = $dir . '/' . $key . '.' . $ext;

$tmp = $file . '.' . getmypid() . '.tmp';
if (@file_put_contents($tmp, $body, LOCK_EX) !== false) {
    @chmod($tmp, 0644);
    if (@rename($tmp, $file)) {
        serve($file, $ext, $TTL);
    }
    @unlink($tmp);
}

header('Content-Type: ' . mime_of($ext));
header('Cache-Control: public, max-age=' . $TTL);
header('Content-Length: ' . strlen($body));
header('X-Robots-Tag: noindex');
echo $body;
