<?php
/* 首页搜索联想接口：返回 JSON（片名前缀匹配，按热度排序）
   安全：LIKE 转义、LIMIT 10、短词短路、会话级语句超时(2s)、只读
   2026-11-06：改为前缀匹配命中 vod_name 索引，杜绝 32.9 万行 MyISAM 全表扫描持表级读锁 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$wd = isset($_GET['wd']) ? trim($_GET['wd']) : '';
if (function_exists('mb_substr')) { $wd = mb_substr($wd, 0, 20, 'UTF-8'); } else { $wd = substr($wd, 0, 60); }
if ($wd === '') { echo '[]'; exit; }
// 单字不查：联想按"补全"语义，至少 2 个字符才查库
if (function_exists('mb_strlen') ? (mb_strlen($wd, 'UTF-8') < 2) : (strlen($wd) < 2)) { echo '[]'; exit; }

$host = (getenv('DB_HOST') ?: 'db'); $port = (getenv('DB_PORT') ?: '3306'); $db = (getenv('DB_NAME') ?: 'maccms');
$user = (getenv('DB_USER') ?: 'maccms'); $pass = (getenv('DB_PASSWORD') ?: '');

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, array(
        PDO::ATTR_TIMEOUT => 3,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
} catch (Exception $e) { echo '[]'; exit; }
// MariaDB 会话级语句超时：查询超过 2 秒由 DB 主动终止，防止持 MyISAM 表级读锁拖垮整站
try { $pdo->exec('SET SESSION max_statement_time=2'); } catch (Exception $e) {}

$like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\%', '\_'), $wd) . '%';
// 去掉前置通配符：LIKE 'wd%' 命中 vod_name 索引；'%wd%' 会全表扫描
$like = substr($like, 1);

$sql = "SELECT v.vod_id, v.vod_name, v.vod_year, v.vod_class, v.vod_actor, t.type_name
        FROM mac_vod v LEFT JOIN mac_type t ON t.type_id = v.type_id
        WHERE v.vod_status = 1 AND v.vod_name LIKE :w
        ORDER BY v.vod_hits DESC
        LIMIT 10";

try {
    $st = $pdo->prepare($sql);
    $st->execute(array(':w' => $like));
    $rows = $st->fetchAll();
} catch (Exception $e) { echo '[]'; exit; }

$out = array();
foreach ($rows as $r) {
    $tn = isset($r['type_name']) ? $r['type_name'] : '';
    $tag = '其他';
    if (preg_match('/动漫|动画/u', $tn)) { $tag = '动漫'; }
    elseif (preg_match('/综艺|秀/u', $tn)) { $tag = '综艺'; }
    elseif (preg_match('/电影/u', $tn)) { $tag = '电影'; }
    elseif (preg_match('/剧/u', $tn)) { $tag = '剧集'; }
    elseif ($tn !== '') { $tag = $tn; }

    $cls = '';
    if (!empty($r['vod_class'])) { $p = explode(',', $r['vod_class']); $cls = trim($p[0]); }
    $act = '';
    if (!empty($r['vod_actor'])) {
        $p = explode(',', $r['vod_actor']); $act = trim($p[0]);
        if (function_exists('mb_strlen') && mb_strlen($act, 'UTF-8') > 10) { $act = mb_substr($act, 0, 10, 'UTF-8') . '…'; }
    }

    $meta = array();
    if (!empty($r['vod_year']) && $r['vod_year'] !== '0') { $meta[] = $r['vod_year']; }
    if ($cls !== '') { $meta[] = $cls; }
    if ($act !== '') { $meta[] = $act; }

    $out[] = array(
        'name' => $r['vod_name'],
        'meta' => implode(' · ', $meta),
        'tag'  => $tag,
        'url'  => '/vod/play/id/' . (int)$r['vod_id'] . '/sid/1/nid/1.html',
    );
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
