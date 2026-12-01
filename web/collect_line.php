<?php
/**
 * 播放页「收录」按钮 · 后端接口
 *
 * 设计红线（用户 2026-11-21 确认）：
 *   收录 = 只给该片【追加一条线路段】；
 *   更新 = 各采集脚本继续更新自己的段；
 *   两者互不覆盖 —— 本接口绝不改其它段的任何字节。
 *
 * 入参：POST id=<vod_id> & from=<tw|bfzym3u8|xiguam3u8|360zy|dyttm3u8>
 * 出参：JSON {code:0|1, msg, written:true|false, from, name, segments}
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function dd_out($code, $msg, $extra = array())
{
    echo json_encode(array_merge(array('code' => intval($code), 'msg' => $msg), $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    dd_out(1, '仅支持 POST 提交');
}

$id   = isset($_POST['id']) ? intval($_POST['id']) : 0;
$from = isset($_POST['from']) ? trim(strval($_POST['from'])) : '';

$ALLOW = array(
    'tw'          => '自营线路',
    'bfzym3u8'    => 'BB蓝光',
    'xiguam3u8'   => '青木蓝光',
    '360zy'       => '360资源',
    'dyttm3u8'    => '电影天堂',
);
if ($id <= 0 || !isset($ALLOW[$from])) {
    dd_out(1, '参数错误');
}

// 轻量 CSRF：带 Referer 时只接受本站来源；无 Referer 的脚本/API 调用不受影响
if (!empty($_SERVER['HTTP_REFERER'])) {
    $refHost = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
    $myHost  = isset($_SERVER['HTTP_HOST']) ? preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST']) : '';
    if ($refHost && $myHost && strcasecmp($refHost, $myHost) !== 0) {
        dd_out(1, '来源校验失败');
    }
}

// ---------- 基础防刷：同 IP 60 秒最多 30 次 ----------
$ip = '';
foreach (array('HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR') as $k) {
    if (!empty($_SERVER[$k])) {
        $ip = trim(explode(',', $_SERVER[$k])[0]);
        break;
    }
}
$rateFile = sys_get_temp_dir() . '/dd_collect_rate_' . md5($ip) . '.json';
$rf = @fopen($rateFile, 'c+');
if ($rf) {
    flock($rf, LOCK_EX);
    $raw = stream_get_contents($rf);
    $st  = json_decode($raw, true);
    if (!is_array($st) || empty($st['t']) || (time() - intval($st['t'])) > 60) {
        $st = array('t' => time(), 'n' => 0);
    }
    $st['n'] = intval($st['n']) + 1;
    rewind($rf);
    fwrite($rf, json_encode($st));
    ftruncate($rf, ftell($rf));
    flock($rf, LOCK_UN);
    fclose($rf);
    if ($st['n'] > 30) {
        dd_out(1, '提交太频繁，请稍后再试');
    }
}

// ---------- 数据库 ----------
try {
    $pdo = new PDO(
        'mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';dbname=' . (getenv('DB_NAME') ?: 'maccms') . ';charset=utf8',
        (getenv('DB_USER') ?: 'maccms'),
        (getenv('DB_PASSWORD') ?: ''),
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 10)
    );
} catch (Exception $e) {
    dd_out(1, '数据库不可用');
}

$sel = $pdo->prepare('SELECT vod_id,vod_name,vod_year,type_id,vod_play_from,vod_play_url,'
    . 'vod_play_server,vod_play_note,vod_time_make FROM mac_vod WHERE vod_id=? LIMIT 1');
$sel->execute(array($id));
$row = $sel->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    dd_out(1, '影片不存在');
}

// ---------- 服务端短路：已收录直接返回，不写库 ----------
$oldFrom = strval($row['vod_play_from']);
$fList = explode('$$$', $oldFrom);
if (in_array($from, $fList, true)) {
    dd_out(0, '已收录，无需写入', array('written' => false, 'from' => $from, 'name' => $row['vod_name']));
}

// ---------- 源站配置 ----------
$API = array(
    'tw'        => 'https://cj.tianwe.cn/api.php/provide/vod/',
    'bfzym3u8'  => 'https://bfzyapi.com/api.php/provide/vod/',
    'xiguam3u8' => 'https://xgzy.tv/api.php/provide/vod/',
    '360zy'     => 'https://www.360zy.com/api.php/provide/vod/',
    'dyttm3u8'  => 'http://caiji.dyttzyapi.com/api.php/provide/vod/',
);
// 源站返回的多平台段里，目标本站线路对应的源标识（按顺序挑第一个存在的）
$SRC_FROM = array(
    'tw'        => array('qq', 'qiyi', 'youku', 'mgtv', 'bilibili'),
    'bfzym3u8'  => array('bfzym3u8', 'bfzy', 'lzm3u8'),
    'xiguam3u8' => array('xiguam3u8', 'xigua', 'xgzy'),
    '360zy'     => array('360zy', 'no'),
    'dyttm3u8'  => array('dyttm3u8', 'dytt'),
);

function dd_http_get($url)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
            . '(KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ));
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    curl_close($ch);
    if ($raw === false || $code < 200 || $code >= 300) {
        throw new Exception('源站请求失败(' . $code . ') ' . $err);
    }
    return $raw;
}

function dd_norm_name($s)
{
    $s = strval($s);
    $s = preg_replace('/\s+/u', '', $s);
    $s = str_replace(array('（', '）', '【', '】', '：', '；', '，', '。', '！', '？'),
                     array('(', ')', '[', ']', ':', ';', ',', '.', '!', '?'), $s);
    $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    return $s;
}

$nameKey = dd_norm_name($row['vod_name']);
$api = $API[$from];
$searchUrl = $api . '?' . http_build_query(array('ac' => 'detail', 'wd' => $row['vod_name']));

try {
    $json = json_decode(dd_http_get($searchUrl), true);
} catch (Exception $e) {
    dd_out(1, $e->getMessage());
}
$list = (isset($json['list']) && is_array($json['list'])) ? $json['list'] : array();
if (!$list) {
    dd_out(1, '源站未找到该影片');
}

// 精确匹配片名；年份相同优先。找不到精确匹配则拒绝，避免收录错片。
$pick = null;
foreach ($list as $it) {
    if (dd_norm_name(isset($it['vod_name']) ? $it['vod_name'] : '') === $nameKey) {
        if ($pick === null || strval(isset($it['vod_year']) ? $it['vod_year'] : '') === strval($row['vod_year'])) {
            $pick = $it;
        }
    }
}
if ($pick === null) {
    dd_out(1, '源站没有同名影片，未写入');
}

$pf = strval(isset($pick['vod_play_from']) ? $pick['vod_play_from'] : '');
$pu = strval(isset($pick['vod_play_url']) ? $pick['vod_play_url'] : '');
$ps = strval(isset($pick['vod_play_server']) ? $pick['vod_play_server'] : '');
$pn = strval(isset($pick['vod_play_note']) ? $pick['vod_play_note'] : '');
$sf = explode('$$$', $pf);
$su = explode('$$$', $pu);
$ss = explode('$$$', $ps);
$sn = explode('$$$', $pn);

$idx = -1;
foreach ($SRC_FROM[$from] as $cand) {
    $k = array_search($cand, $sf, true);
    if ($k !== false) { $idx = intval($k); break; }
}
if ($idx < 0) {
    dd_out(1, '源站该片无可用播放线路（' . $from . '）');
}
$newUrl = isset($su[$idx]) ? trim($su[$idx]) : '';
if ($newUrl === '') {
    dd_out(1, '源站该线路无播放地址');
}
// 必须是以 http 开头的地址。xc/dytt 等源返回分享页链接（非 m3u8 后缀），
// 与库里现有同源代码一致，照原样写入，由本站播放器按 from 决定 ps/parse。
$first = explode('#', $newUrl)[0];
$addr  = strtolower(trim(explode('$', $first)[1] ?? ''));
if (strpos($addr, 'http') !== 0) {
    dd_out(1, '源站播放地址无效');
}

// 与库内现有各源一致：server=no / note=''（tw 的 parse 由 vodplayer 按 from=tw 自动补）
$newSrv = 'no';
$newNote = '';

// ---------- 只追加一段；旧段逐字节不动 ----------
$uList = explode('$$$', strval($row['vod_play_url']));
$sList = explode('$$$', strval($row['vod_play_server']));
$nList = explode('$$$', strval($row['vod_play_note']));
if (!$uList) { $uList = array(); }
if (!$sList) { $sList = array(); }
if (!$nList) { $nList = array(); }
while (count($uList) < count($fList)) { $uList[] = ''; }
while (count($sList) < count($fList)) { $sList[] = 'no'; }
while (count($nList) < count($fList)) { $nList[] = ''; }

$oldF = implode('$$$', $fList);
$oldU = implode('$$$', $uList);
$oldS = implode('$$$', $sList);
$oldN = implode('$$$', $nList);

$fList[] = $from;
$uList[] = $newUrl;
$sList[] = $newSrv;
$nList[] = $newNote;
$newF = implode('$$$', $fList);
$newU = implode('$$$', $uList);
$newS = implode('$$$', $sList);
$newN = implode('$$$', $nList);

// 硬校验：前 N 段必须与原值完全一致（互不覆盖）
if (implode('$$$', array_slice($fList, 0, count($fList) - 1)) !== $oldF
    || implode('$$$', array_slice($uList, 0, count($uList) - 1)) !== $oldU
    || implode('$$$', array_slice($sList, 0, count($sList) - 1)) !== $oldS
    || implode('$$$', array_slice($nList, 0, count($nList) - 1)) !== $oldN) {
    dd_out(1, '旧线路校验失败，已中止写入');
}

// ---------- 备份（原行播放字段，JSON 落盘）----------
$bakDir = '/var/www/html/appapi/data/collect_line_bak';
if (!is_dir($bakDir)) { @mkdir($bakDir, 0777, true); }
$bakFile = $bakDir . '/vod' . $id . '_' . date('YmdHis') . '.json';
@file_put_contents($bakFile, json_encode(array(
    'vod_id' => $id, 'vod_name' => $row['vod_name'], 'from' => $from,
    'old_from' => $oldF, 'old_url' => $oldU, 'old_server' => $oldS, 'old_note' => $oldN,
), JSON_UNESCAPED_UNICODE));

// ---------- 写库（乐观锁：并发时拒绝覆盖别人的改动）----------
$upd = $pdo->prepare('UPDATE mac_vod SET vod_play_from=?,vod_play_url=?,vod_play_server=?,'
    . 'vod_play_note=?,vod_time_make=? WHERE vod_id=? AND vod_play_from=?');
try {
    $upd->execute(array($newF, $newU, $newS, $newN, time(), $id, $oldF));
} catch (Exception $e) {
    dd_out(1, '写库失败：' . $e->getMessage());
}
if ($upd->rowCount() < 1) {
    dd_out(1, '线路已被其它操作更新，请重试');
}

// ---------- 清缓存（PHP 容器可见部分）----------
try { $pdo->exec('DELETE FROM mac_vod_search WHERE vod_id=' . $id); } catch (Exception $e) {}
// appapi 只清 .cache；runtime/cache|temp 只清 .php（模板编译缓存）
$cacheDirs = array(
    '/var/www/html/appapi'          => '.cache',
    '/var/www/html/runtime/cache'   => '.php',
    '/var/www/html/runtime/temp'    => '.php',
);
foreach ($cacheDirs as $dir => $suffix) {
    if (!is_dir($dir)) { continue; }
    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            if (substr($f->getFilename(), -strlen($suffix)) === $suffix) {
                @unlink($f->getPathname());
            }
        }
    } catch (Exception $e) {}
}

dd_out(0, '已收录：' . $ALLOW[$from], array(
    'written' => true,
    'from' => $from,
    'name' => $row['vod_name'],
    'segments' => count($fList),
    'backup' => basename($bakFile),
    'episodes' => count(explode('#', $newUrl)),
));
