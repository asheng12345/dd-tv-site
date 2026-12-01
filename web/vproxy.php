<?php
/**
 * 视频流反代（解决上游 CDN 部分节点缺失 CORS 头导致浏览器无法播放）
 * 用法：/vproxy.php?u=<urlencoded 绝对地址>
 *  - m3u8：改写其中所有 URI（含 URI="..." 属性）指向本站反代
 *  - ts/其它：原样透传
 * 安全：仅允许 http/https，并拒绝内网地址（防 SSRF）
 */
@set_time_limit(0);
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Range, Content-Type');
header('Access-Control-Expose-Headers: Content-Length, Content-Range, Accept-Ranges');

$u = isset($_GET['u']) ? trim($_GET['u']) : '';
if ($u === '' || strlen($u) > 2000) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'missing or too long url';
    exit;
}
$parts = parse_url($u);
$scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
$host   = isset($parts['host']) ? $parts['host'] : '';
if (!in_array($scheme, array('http', 'https'), true) || $host === '') {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'bad url scheme/host';
    exit;
}
// 防 SSRF：拒绝内网/保留地址
$ips = @gethostbynamel($host);
if (is_array($ips) && $ips) {
    foreach ($ips as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'blocked private address';
            exit;
        }
    }
}

function proxy_url($abs) {
    return '/vproxy.php?u=' . rawurlencode($abs);
}

function abs_url($u, $base) {
    $u = trim($u);
    if ($u === '') return $u;
    if (preg_match('#^https?://#i', $u)) return $u;
    $p = parse_url($base);
    $scheme = isset($p['scheme']) ? $p['scheme'] : 'http';
    $host = isset($p['host']) ? $p['host'] : '';
    $port = isset($p['port']) ? ':' . $p['port'] : '';
    $path = isset($p['path']) ? $p['path'] : '/';
    if ($u[0] === '/') return $scheme . '://' . $host . $port . $u;
    $dir = substr($path, 0, strrpos($path, '/') + 1);
    if ($dir === '') $dir = '/';
    return $scheme . '://' . $host . $port . $dir . $u;
}

function rewrite_playlist($text, $base) {
    $lines = preg_split('/\r\n|\r|\n/', $text);
    $out = array();
    foreach ($lines as $line) {
        $t = trim($line);
        if ($t === '') { $out[] = ''; continue; }
        if ($t[0] === '#') {
            // #EXT-X-KEY / #EXT-X-MAP / #EXT-X-MEDIA 等 URI="..." 属性
            $line = preg_replace_callback('/URI="([^"]+)"/i', function ($m) use ($base) {
                return 'URI="' . proxy_url(abs_url($m[1], $base)) . '"';
            }, $line);
            $out[] = $line;
            continue;
        }
        $out[] = proxy_url(abs_url($t, $base));
    }
    return implode("\n", $out);
}

$isM3u8 = false;
$ctype  = 'application/octet-stream';
$buf    = '';
$ch = curl_init($u);
curl_setopt_array($ch, array(
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 5,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT        => 60,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36',
    CURLOPT_HTTPHEADER     => array('Accept: */*', 'Origin: http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost')),
    CURLOPT_ENCODING       => '',
    CURLOPT_RETURNTRANSFER => false,
    CURLOPT_HEADER         => false,
));
curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) use (&$isM3u8, &$ctype) {
    if (stripos($line, 'content-type:') === 0) {
        $ctype = trim(substr($line, 13));
        if (stripos($ctype, 'mpegurl') !== false) $isM3u8 = true;
    } elseif (stripos($line, 'content-length:') === 0) {
        header('Content-Length: ' . trim(substr($line, 15)));
    } elseif (stripos($line, 'accept-ranges:') === 0) {
        header('Accept-Ranges: ' . trim(substr($line, 14)));
    }
    return strlen($line);
});
curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $data) use (&$isM3u8, &$buf) {
    if ($isM3u8) {
        $buf .= $data;
    } else {
        echo $data;
        if (function_exists('ob_get_level') && ob_get_level() > 0) @ob_flush();
        flush();
    }
    return strlen($data);
});
$ok = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($ok === false) {
    if (!$isM3u8) {
        http_response_code(502);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo "\n[proxy_error] " . $err;
    exit;
}

if ($isM3u8) {
    $out = rewrite_playlist($buf, $u);
    header('Content-Type: application/vnd.apple.mpegurl');
    header('Content-Length: ' . strlen($out));
    echo $out;
}
