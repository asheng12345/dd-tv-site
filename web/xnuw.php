<?php
/* 解析代理：xnuw 的 key 只存服务端，前端不再暴露（2026-11-06）
   GET /xnuw.php?url=<rawurlencode(源 m3u8 或 TW 官方页)>
   m3u8      -> {"code":200,"url":"/stream.php?k=<token>"}（不回显 gtx 地址）
   TW 官方页 -> {"code":200,"url":"<wuleiyun 4K m3u8 直链>"}（2026-11-13 新增）
   安全：白名单 host、禁内网/本机(SSRF)、Referer 非空须同站、同 URL 缓存、超时 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$KEY   = '2b42ada60adff6a2fee90c3f93e8791d';
$UP    = 'https://api.xnuw.cloud/?key=' . $KEY . '&url=';
$TW_UP = 'http://4k.wuleiyun.com/api/?key=TLG9zMuQuSjjrEaJiT&url=';
$CACHE = sys_get_temp_dir() . '/xnuw_cache';
$XDIR  = sys_get_temp_dir() . '/xnuw_stream';
$TTL   = 300;
$TW_TTL = 30;   /* 官方页直链时效很短（芒果/爱奇艺实测 1~2 分钟），缓存压到 30 秒；
                   腾讯 ver=4 签名单独较长，但统一 30 秒换取"不把过期链发给播放器" */
$TW_HOSTS = array(
    'v.qq.com', 'www.iqiyi.com', 'iqiyi.com',
    'v.youku.com', 'www.youku.com', 'www.mgtv.com', 'mgtv.com',
    'www.bilibili.com', 'bilibili.com', 'b23.tv',
);

function out($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$url = isset($_GET['url']) ? trim($_GET['url']) : '';
if ($url === '' || strlen($url) > 2048 || !preg_match('#^https?://#i', $url)) {
    out(array('code' => 0, 'msg' => 'bad url'));
}
$host = strtolower((string)parse_url($url, PHP_URL_HOST));
$is_tw = in_array($host, $TW_HOSTS, true);
if (!$is_tw && !preg_match('#\.m3u8(\?|$)#i', $url)) {
    out(array('code' => 0, 'msg' => 'not m3u8'));
}
if ($host === '' || preg_match('#^(localhost|127\.|0\.0\.0\.0|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.|169\.254\.)#', $host)) {
    out(array('code' => 0, 'msg' => 'bad host'));
}

/* Referer：空放行（隐私模式/直接访问），非空必须是本站 */
$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
if ($ref !== '') {
    $rh = strtolower((string)parse_url($ref, PHP_URL_HOST));
    $sh = strtolower(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    $sh = preg_replace('/:\d+$/', '', $sh);
    if ($rh !== '' && $rh !== $sh) {
        http_response_code(403);
        out(array('code' => 0, 'msg' => 'forbidden'));
    }
}

if (!is_dir($CACHE)) { @mkdir($CACHE, 0777, true); }
if (!is_dir($XDIR))  { @mkdir($XDIR, 0777, true); }

/* ---------- TW 官方页线路：wuleiyun 4K 解析（2026-11-13） ----------
   源站给的是 v.qq.com / iqiyi / youku / mgtv / bilibili 播放页，
   交给 wuleiyun /api/ 取 JSON.url（m3u8 直链，已验证 CORS *，浏览器可直连）。
   前端 ddplayer.js 的 jsonParseThenPlay 与 __ddSwitchTo 都吃 {code:200,url}。 */
if ($is_tw) {
    $force4k = (isset($_GET['hq']) && $_GET['hq'] === '1');
    $tf   = $CACHE . '/tw_' . md5($url . ($force4k ? '|hq' : '')) . '.txt';
    $real = '';
    if (is_file($tf) && (time() - filemtime($tf) < $TW_TTL)) {
        $real = trim((string)@file_get_contents($tf));
    }
    if ($real === '') {
        $hdr = "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0 Safari/537.36\r\n"
             . "Accept: application/json\r\n";
        /* 腾讯优先 xnuw：wuleiyun 对腾讯返回 HEVC(H.265)，PC 浏览器（hls.js + MSE，无 HEVC 解码扩展）
           会一直卡在"正在加载"；xnuw 返回 H.264 1080P 且 CORS 放行，浏览器可直连。
           需要 4K 时给同一地址加 &hq=1 强制走 wuleiyun。 */
        /* 腾讯：wuleiyun 只给 HEVC，PC 浏览器播不了；
           芒果：wuleiyun 返回的是它缓存的旧链（实测已 400），xnuw 每次给新签名链。
           这两个平台走 xnuw，其余（iqiyi/youku/bilibili）走 wuleiyun。 */
        if (($host === 'v.qq.com' || $host === 'www.mgtv.com' || $host === 'mgtv.com') && !$force4k) {
            $r1 = @file_get_contents($UP . rawurlencode($url), false, stream_context_create(array('http' => array(
                'method' => 'GET', 'timeout' => 4, 'ignore_errors' => true, 'header' => $hdr,
            ))));
            $j1 = $r1 ? json_decode($r1, true) : null;
            if (is_array($j1) && intval(isset($j1['code']) ? $j1['code'] : 0) === 200 && !empty($j1['url'])) {
                $real = trim((string)$j1['url']);
            }
        }
        if ($real === '') {
            $resp = @file_get_contents($TW_UP . rawurlencode($url), false, stream_context_create(array('http' => array(
                'method' => 'GET', 'timeout' => 3, 'ignore_errors' => true, 'header' => $hdr,
            ))));
            if ($resp === false || $resp === '') { out(array('code' => 0, 'msg' => 'tw upstream fail')); }

            $j = json_decode($resp, true);
            if (!is_array($j) || intval(isset($j['code']) ? $j['code'] : 0) !== 200 || empty($j['url'])) {
                out(array('code' => 0, 'msg' => 'tw parse fail'));
            }
            $real = trim((string)$j['url']);
        }
        /* 相对路径 / error.mp4 一律判失败，绝不把错误视频当结果返回 */
        if (!preg_match('#^https?://#i', $real) || stripos($real, 'error.mp4') !== false) {
            out(array('code' => 0, 'msg' => 'tw bad result'));
        }
        @file_put_contents($tf, $real, LOCK_EX);
    }
    /* https 页面下 http 清单会被浏览器按混合内容直接拦掉（2026-11-13）：
       芒果 CDN 支持 https -> 直接换 scheme；
       wuleiyun 缓存域（4kjx5.wuleiyun.com）不支持 https -> 走本站 /stream.php 中继。 */
    if (!preg_match('#^https://#i', $real)) {
        $rh = strtolower((string)parse_url($real, PHP_URL_HOST));
        if (stripos($rh, 'mgtv.com') !== false) {
            $real = preg_replace('#^http://#i', 'https://', $real);
        } else {
            $tk = md5($real . microtime(true) . mt_rand(100000, 999999));
            @file_put_contents($XDIR . '/' . $tk . '.url', $real, LOCK_EX);
            out(array('code' => 200, 'url' => '/hls/' . $tk . '.m3u8'));
        }
    }
    out(array('code' => 200, 'url' => $real));
}

/* ---------- 原有 m3u8 -> xnuw -> stream.php token 链路，完全不变 ---------- */
$cf   = $CACHE . '/' . md5($url) . '.txt';
$real = '';
if (is_file($cf) && (time() - filemtime($cf) < $TTL)) {
    $real = trim((string)@file_get_contents($cf));
}

if ($real === '') {
    $ctx = stream_context_create(array('http' => array(
        'method' => 'GET',
        'timeout' => 4,
        'ignore_errors' => true,
        'header' => "User-Agent: Mozilla/5.0\r\nAccept: application/json\r\n",
    )));
    $resp = @file_get_contents($UP . rawurlencode($url), false, $ctx);
    if ($resp === false || $resp === '') { out(array('code' => 0, 'msg' => 'upstream fail')); }

    $j = json_decode($resp, true);
    if (!is_array($j) || empty($j['url'])) { out(array('code' => 0, 'msg' => 'parse fail')); }

    $real = $j['url'];
    @file_put_contents($cf, $real, LOCK_EX);
}

/* 一次性 token -> 真实地址映射；浏览器只拿到本站路径 */
$token = md5($real . microtime(true) . mt_rand(100000, 999999));
@file_put_contents($XDIR . '/' . $token . '.url', $real, LOCK_EX);
out(array('code' => 200, 'url' => '/hls/' . $token . '.m3u8'));
