<?php
/* m3u8 中继：一次性 token 换取 gtx 产物 m3u8，浏览器只见本站路径（2026-11-06）
   GET /stream.php?k=<32位token> -> application/vnd.apple.mpegurl
   分片在源站 CDN（绝对 URL），浏览器直连，不经过本机，故不转发视频流量 */
header('Content-Type: application/vnd.apple.mpegurl; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$XDIR = sys_get_temp_dir() . '/xnuw_stream';
$TTL  = 300;

function deny($code, $msg) {
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
    exit;
}

$k = isset($_GET['k']) ? trim($_GET['k']) : '';
if (!preg_match('/^[a-f0-9]{32}$/', $k)) { deny(403, 'bad token'); }
$f = $XDIR . '/' . $k . '.url';
if (!is_file($f) || (time() - filemtime($f) > $TTL)) { deny(410, 'token expired'); }

/* Referer：空放行，非空必须同站 */
$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
if ($ref !== '') {
    $rh = strtolower((string)parse_url($ref, PHP_URL_HOST));
    $sh = strtolower(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    $sh = preg_replace('/:\d+$/', '', $sh);
    if ($rh !== '' && $rh !== $sh) { deny(403, 'forbidden'); }
}

$real = trim((string)@file_get_contents($f));
/* 允许 http(s) 公网清单（2026-11-13）：官方页解析源多为 http，https 页面下直接引用会被
   浏览器按混合内容拦掉，改由本站中继；仍禁内网/本机，防 SSRF。 */
if (!preg_match('#^https?://#i', $real)) { deny(403, 'bad target'); }
$rh = strtolower((string)parse_url($real, PHP_URL_HOST));
if ($rh === '' || preg_match('#^(localhost|127\.|0\.0\.0\.0|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.|169\.254\.)#', $rh)) {
    deny(403, 'bad host');
}

$ctx = stream_context_create(array('http' => array(
    'method' => 'GET',
    'timeout' => 6,
    'ignore_errors' => true,
    'header' => "User-Agent: Mozilla/5.0\r\nAccept: application/vnd.apple.mpegurl\r\n",
)));
$m = @file_get_contents($real, false, $ctx);
if ($m === false || $m === '' || strpos($m, '#EXTM3U') !== 0) { deny(502, 'upstream fail'); }

/* 兜底：若上游改用相对分片，补成基于真实地址的绝对 URL；
   同时把路径里的中文等非 ASCII 字符做 percent-encode ——
   源站分片常写成 /video/xianni/第01集/0000000.ts，
   ExoPlayer/OkHttp 拿到裸中文 URL 会直接抛异常（Source error 黑屏、下载 0%） */
function enc_nonascii($u) {
    return preg_replace_callback('/[^\x00-\x7F]+/', function ($x) {
        return rawurlencode($x[0]);
    }, $u);
}
$base = substr($real, 0, strrpos($real, '/') + 1);
$m = preg_replace_callback('/^([^#\r\n][^\r\n]*\.ts[^\r\n]*)$/m', function ($mm) use ($base) {
    $u = trim($mm[1]);
    if (!preg_match('#^https?://#i', $u)) { $u = $base . $u; }
    return enc_nonascii($u);
}, $m);

/* 补 Content-Length：hls.js 对 chunked 清单会等 EOF 才认为加载完成，
   5xxx 段的超长清单容易触发 manifestLoadingTimeOut(10s) 重试，表现为首帧延迟十几秒 */
header('Content-Length: ' . strlen($m));
echo $m;
