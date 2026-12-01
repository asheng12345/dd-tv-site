<?php
/**
 * 弹幕池后端（统一走 maccms 主表 mac_danmaku，与后台「弹幕管理」同一份数据）
 * 读： GET  /danmaku.php?id=<vod_id-sid-nid>  -> {"code":0,"data":[[time,type,colorInt,author,text],...]}
 * 写： POST /danmaku.php  id,time,text,type,color,author -> {"code":0,"data":null}
 *
 * 2026-11-02 改造：
 *  - 原来读写独立表 mac_danmaku_pool，导致后台「弹幕管理」看不到任何数据；现统一到 mac_danmaku
 *  - 只返回 danmaku_status=1（已通过）的弹幕
 *  - 命中敏感词库 mac_danmaku_badword：action=1 直接拒绝，action=0 入库但转待审
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$DB = array(
    'host' => (getenv('DB_HOST') ?: 'db'),
    'port' => (getenv('DB_PORT') ?: '3306'),
    'user' => (getenv('DB_USER') ?: 'maccms'),
    'pass' => (getenv('DB_PASSWORD') ?: ''),
    'name' => (getenv('DB_NAME') ?: 'maccms'),
);

function db_connect($DB)
{
    try {
        $dsn = 'mysql:host=' . $DB['host'] . ';port=' . $DB['port'] . ';dbname=' . $DB['name'] . ';charset=utf8mb4';
        return new PDO($dsn, $DB['user'], $DB['pass'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
        ));
    } catch (Exception $ex) {
        return null;
    }
}

function client_ip()
{
    foreach (array('HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR') as $k) {
        if (!empty($_SERVER[$k])) {
            $v = explode(',', $_SERVER[$k]);
            return trim($v[0]);
        }
    }
    return '0.0.0.0';
}

function out($code, $data = null, $msg = '')
{
    echo json_encode(array('code' => $code, 'data' => $data, 'msg' => $msg), JSON_UNESCAPED_UNICODE);
    exit;
}

/** '#RRGGBB' -> int（前端弹幕引擎需要整型颜色） */
function hex_to_int($hex, $def = 16777215)
{
    $h = ltrim(trim((string)$hex), '#');
    if ($h === '' || !ctype_xdigit($h)) {
        return $def;
    }
    return (int)hexdec($h) & 0xFFFFFF;
}

/** int -> '#RRGGBB' */
function int_to_hex($n)
{
    return sprintf('#%06X', ((int)$n) & 0xFFFFFF);
}

/** dm_id = vod_id-sid-nid */
function parse_dm_id($dm_id)
{
    $p = explode('-', trim((string)$dm_id));
    if (count($p) !== 3) {
        return null;
    }
    foreach ($p as $x) {
        if (!ctype_digit($x)) {
            return null;
        }
    }
    return array((int)$p[0], (int)$p[1], (int)$p[2]);
}

$pdo = db_connect($DB);
if (!$pdo) {
    out(1, null, 'db_error');
}

// ---------------- 读弹幕 ----------------
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = isset($_GET['id']) ? trim(strval($_GET['id'])) : '';
    $p = parse_dm_id($id);
    if ($p === null) {
        out(0, array());
    }
    list($vod_id, $sid, $nid) = $p;

    try {
        $stmt = $pdo->prepare(
            "SELECT `danmaku_time`,`danmaku_type`,`danmaku_color`,`user_name`,`danmaku_text`
             FROM `mac_danmaku`
             WHERE `vod_id`=? AND `vod_sid`=? AND `vod_nid`=? AND `danmaku_status`=1
             ORDER BY `danmaku_time` ASC
             LIMIT 2000"
        );
        $stmt->execute(array($vod_id, $sid, $nid));
        $rows = array();
        while ($row = $stmt->fetch()) {
            $rows[] = array(
                (float)$row[0],
                (int)$row[1],
                hex_to_int($row[2]),
                (string)$row[3],
                (string)$row[4]
            );
        }
        out(0, $rows);
    } catch (Exception $e) {
        out(0, array());
    }
}

// ---------------- 写弹幕 ----------------
$id = isset($_POST['id']) ? trim(strval($_POST['id'])) : '';
$text = isset($_POST['text']) ? trim(strval($_POST['text'])) : '';
$time = isset($_POST['time']) ? floatval($_POST['time']) : 0;
$type = isset($_POST['type']) ? intval($_POST['type']) : 0;
$color = isset($_POST['color']) ? intval($_POST['color']) : 16777215;
$author = isset($_POST['author']) ? trim(strval($_POST['author'])) : '游客';

if ($id === '' || $text === '') {
    out(1, null, '参数缺失');
}
$p = parse_dm_id($id);
if ($p === null) {
    out(1, null, '参数格式错误');
}
list($vod_id, $sid, $nid) = $p;

$text = strip_tags($text);
$text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
if (mb_strlen($text, 'UTF-8') > 100) {
    $text = mb_substr($text, 0, 100, 'UTF-8');
}
if ($text === '') {
    out(1, null, '内容为空');
}
if ($time < 0) {
    $time = 0;
}
if ($type < 0 || $type > 2) {
    $type = 0;
}
if ($author === '' || $author === 'DIYgod' || mb_strlen($author, 'UTF-8') > 30) {
    $author = '游客';
}
$author = strip_tags($author);

$ip = client_ip();
$ip_long = (int)ip2long($ip);
$now = time();

try {
    // ---- 频率限制：同 IP 2 秒内最多 5 条 ----
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `mac_danmaku` WHERE `danmaku_ip`=? AND `danmaku_send_time`>?");
    $stmt->execute(array($ip_long, $now - 2));
    if ((int)$stmt->fetchColumn() >= 5) {
        out(1, null, '发送太频繁，请稍候');
    }

    // ---- 敏感词检查 ----
    $status = 1;
    try {
        $bad = $pdo->query("SELECT `word`,`action` FROM `mac_danmaku_badword`")->fetchAll(PDO::FETCH_NUM);
        $lower = mb_strtolower($text, 'UTF-8');
        foreach ($bad as $b) {
            $w = trim($b[0]);
            if ($w === '') {
                continue;
            }
            if (mb_strpos($lower, mb_strtolower($w, 'UTF-8'), 0, 'UTF-8') !== false) {
                if ((int)$b[1] === 1) {
                    out(1, null, '内容包含敏感词');
                }
                $status = 0;   // 转待审
                break;
            }
        }
    } catch (Exception $e) {
        // 词库表异常不影响正常发送
    }

    $stmt = $pdo->prepare(
        "INSERT INTO `mac_danmaku`
         (`vod_id`,`vod_sid`,`vod_nid`,`user_id`,`user_name`,`danmaku_time`,`danmaku_type`,
          `danmaku_color`,`danmaku_text`,`danmaku_ip`,`danmaku_send_time`,`danmaku_status`,`danmaku_report`)
         VALUES (?,?,?,0,?,?,?,?,?,?,?,?,0)"
    );
    $ok = $stmt->execute(array(
        $vod_id, $sid, $nid, $author, $time, $type,
        int_to_hex($color), $text, $ip_long, $now, $status
    ));
    if (!$ok) {
        out(1, null, '存储失败');
    }
    if ($status === 0) {
        out(0, null, '已提交，待审核');
    }
    out(0, null, 'ok');
} catch (Exception $e) {
    out(1, null, '存储失败');
}
