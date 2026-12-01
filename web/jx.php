<?php
/**
 * jx.php —— 官方播放页解析网关（自建，替代失效的公共解析站）
 * =====================================================================
 * 用法： /jx.php?url=<urlencoded 官方播放页地址>
 *      可选 &raw=1 直接 302 跳转到解析出的 m3u8（便于 iframe/调试）
 *
 * 链路（逆向 789jiexi 所得，实测可拿 1080P 真 m3u8）：
 *   ① GET  {BASE}/jiexi.php?url=<target>      -> HTML 里带 config.time / config.key
 *   ② POST {BASE}/api.php  url,time,key       -> {"code":200,"url":"<AES密文>","type":"m3u8"}
 *   ③ AES-128-CBC 解密                        -> 真实播放地址
 *
 * 要点：
 *   - time/key 有较强时效性，但**可复用**（一个 key 能连解多页）。本文件用文件缓存，
 *     60 秒内复用同一组 time/key，避免高频请求上游触发限流（返回 1228B 拦截页）。
 *   - 解析出的 m3u8 约 **30 分钟过期**，因此只做短缓存（默认 8 分钟），绝不可入库。
 *   - 上游失败自动重试 3 次，仍失败返回 code=500，由前端降级到直链播放。
 *
 * 安全：
 *   - 仅放行白名单平台域名（腾讯/爱奇艺/优酷/芒果/B站等），防止被当成万能代理白嫖。
 *   - 不接收任意内网地址。
 */
@set_time_limit(60);
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

define('JX_BASE', 'https://api-api.789jiexi.net');
define('AES_KEY', 'ARTPLAYERliUlanG');
define('AES_IV',  'ArtplayerliUlanG');
define('KEY_TTL', 60);          // time/key 复用窗口（秒）
define('RES_TTL', 480);         // 解析结果缓存（秒），须 < m3u8 的 30 分钟寿命
define('CACHE_DIR', __DIR__ . '/runtime/jx');

$UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
    . '(KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

/* ---------------- 工具函数 ---------------- */

function jx_out($code, $msg, $extra = [])
{
    echo json_encode(array_merge(['code' => $code, 'msg' => $msg], $extra), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function jx_http($url, $post = null, $referer = null)
{
    global $UA;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 3,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_USERAGENT      => $UA,
        CURLOPT_ENCODING       => '',
        CURLOPT_HTTPHEADER     => ['Accept: */*'],
    ]);
    if ($referer) {
        curl_setopt($ch, CURLOPT_REFERER, $referer);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return [$code, $body === false ? '' : $body, $err];
}

function jx_cache_get($key)
{
    $f = CACHE_DIR . '/' . md5($key) . '.json';
    if (!is_file($f)) {
        return null;
    }
    $raw = @file_get_contents($f);
    if ($raw === false) {
        return null;
    }
    $d = json_decode($raw, true);
    if (!is_array($d) || !isset($d['exp']) || $d['exp'] < time()) {
        @unlink($f);
        return null;
    }
    return $d['v'];
}

function jx_cache_set($key, $val, $ttl)
{
    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0755, true);
    }
    @file_put_contents(
        CACHE_DIR . '/' . md5($key) . '.json',
        json_encode(['exp' => time() + $ttl, 'v' => $val], JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

/** 取一组可用的 time/key，60 秒内复用 */
function jx_credential($target)
{
    $cached = jx_cache_get('cred');
    if ($cached && !empty($cached['time']) && !empty($cached['key'])) {
        return $cached;
    }
    $q = rawurlencode($target);
    $lastErr = '';
    for ($i = 1; $i <= 3; $i++) {
        list($st, $body, $err) = jx_http(JX_BASE . '/jiexi.php?url=' . $q);
        if ($st != 200 || $body === '') {
            $lastErr = "http $st $err";
            usleep(400000 * $i);
            continue;
        }
        if (preg_match('/"time"\s*:\s*"?(\d{9,12})"?/', $body, $mt)
            && preg_match('/"key"\s*:\s*"([0-9a-fA-F]{16,64})"/', $body, $mk)) {
            $cred = ['time' => $mt[1], 'key' => $mk[1]];
            jx_cache_set('cred', $cred, KEY_TTL);
            return $cred;
        }
        // 常见于被限流：返回 1228B 拦截页，无 config
        $lastErr = 'no config (' . strlen($body) . 'B)';
        usleep(1200000 * $i);
    }
    return ['error' => $lastErr];
}

function jx_aes_decrypt($b64)
{
    $raw = base64_decode($b64, true);
    if ($raw === false || $raw === '') {
        return '';
    }
    $key = AES_KEY;
    $iv  = AES_IV;
    // 非 16 字节补齐/截断，避免 openssl 抛 warning
    $key = substr(str_pad($key, 16, "\0"), 0, 16);
    $iv  = substr(str_pad($iv, 16, "\0"), 0, 16);
    $out = openssl_decrypt($raw, 'AES-128-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv);
    if ($out === false || $out === '') {
        return '';
    }
    // 手动去 PKCS7 padding
    $pad = ord(substr($out, -1));
    if ($pad >= 1 && $pad <= 16) {
        $out = substr($out, 0, -$pad);
    }
    return $out;
}

/* ---------------- 参数校验 ---------------- */

$target = isset($_GET['url']) ? trim($_GET['url']) : '';
if ($target === '' || strlen($target) > 2000) {
    jx_out(400, 'missing or too long url');
}
if (!preg_match('#^https?://#i', $target)) {
    jx_out(400, 'only http/https allowed');
}

$host = strtolower(parse_url($target, PHP_URL_HOST));
$ALLOW = [
    'v.qq.com', 'm.v.qq.com',
    'www.iqiyi.com', 'm.iqiyi.com', 'www.iq.com',
    'v.youku.com', 'm.youku.com',
    'www.mgtv.com', 'm.mgtv.com', 'w.mgtv.com',
    'www.bilibili.com', 'm.bilibili.com',
    'www.le.com', 'www.sohu.com', 'tv.sohu.com',
    'www.pptv.com', 'v.pptv.com',
    'www.1905.com', 'v.1905.com',
    'www.miguvideo.com', 'www.wasu.cn',
    'www.acfun.cn', 'www.maomtv.com',
];
$okHost = false;
foreach ($ALLOW as $h) {
    if ($host === $h || substr($host, -strlen('.' . $h)) === '.' . $h) {
        $okHost = true;
        break;
    }
}
if (!$okHost) {
    jx_out(403, 'host not allowed: ' . $host);
}

/* ---------------- 缓存命中直接返回 ---------------- */

$cached = jx_cache_get('res|' . $target);
if ($cached && !empty($cached['url'])) {
    if (isset($_GET['raw'])) {
        header('Location: ' . $cached['url'], true, 302);
        exit;
    }
    jx_out(200, 'ok(cached)', ['url' => $cached['url'], 'type' => 'm3u8', 'expires_in' => RES_TTL]);
}

/* ---------------- 解析 ---------------- */

$cred = jx_credential($target);
if (isset($cred['error'])) {
    jx_out(500, 'credential failed: ' . $cred['error']);
}

$q = rawurlencode($target);
$result = null;
$lastMsg = '';

for ($i = 1; $i <= 3; $i++) {
    list($st, $body) = jx_http(
        JX_BASE . '/api.php',
        ['url' => $q, 'time' => $cred['time'], 'key' => $cred['key']],
        JX_BASE . '/jiexi.php?url=' . $q
    );
    if ($st != 200 || $body === '') {
        $lastMsg = "api http $st";
        usleep(500000 * $i);
        continue;
    }
    $d = json_decode($body, true);
    if (!is_array($d)) {
        $lastMsg = 'api bad json';
        usleep(500000 * $i);
        continue;
    }
    if (isset($d['code']) && intval($d['code']) !== 200) {
        $lastMsg = 'api code=' . $d['code'] . ' ' . (isset($d['msg']) ? $d['msg'] : '');
        // key 可能过期，作废缓存后重取一次
        @unlink(CACHE_DIR . '/' . md5('cred') . '.json');
        $cred = jx_credential($target);
        if (isset($cred['error'])) {
            break;
        }
        usleep(800000);
        continue;
    }
    if (empty($d['url'])) {
        $lastMsg = 'api empty url';
        usleep(500000 * $i);
        continue;
    }
    $plain = jx_aes_decrypt($d['url']);
    if ($plain !== '' && preg_match('#^https?://#i', $plain)) {
        $result = [
            'url'  => $plain,
            'type' => isset($d['type']) ? $d['type'] : 'm3u8',
        ];
        break;
    }
    // 少数情况上游直接给明文
    if (preg_match('#^https?://#i', $d['url'])) {
        $result = ['url' => $d['url'], 'type' => isset($d['type']) ? $d['type'] : 'm3u8'];
        break;
    }
    $lastMsg = 'decrypt failed';
    usleep(500000 * $i);
}

if ($result === null) {
    jx_out(500, 'parse failed: ' . $lastMsg);
}

jx_cache_set('res|' . $target, $result, RES_TTL);

if (isset($_GET['raw'])) {
    header('Location: ' . $result['url'], true, 302);
    exit;
}
jx_out(200, 'ok', ['url' => $result['url'], 'type' => $result['type'], 'expires_in' => RES_TTL]);
