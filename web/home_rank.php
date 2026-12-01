<?php
/**
 * 首页板块 · 夸克热搜榜（2026-11-13）
 *
 * 需求：网页版首页影片由「xds 静态片单」换成「夸克热搜榜」，与 App 首页对齐。
 *
 * 口径（与 appapi/index.php::dd_rank_rows 完全一致）：
 *   夸克词表命中优先 → vod_hits DESC → vod_score DESC → vod_time_add DESC
 *   词表复用 appapi/config.php 的 quark_hot，一处维护两端生效
 *
 * 板块（对齐 App home_blocks）：热门推荐 10 / 电视剧热搜 6 / 电影热搜 6 / 综艺热搜 6 / 动漫热搜 6
 *
 * 输出：与旧 sections_block.html 完全一致的 HTML（复用 dd-sec / dd-sechead / dd-grid / dd-card），CSS 零改动
 *
 * 入口：
 *   CLI   php home_rank.php html   → stdout 输出 HTML（供 gen_rank_sections.sh 落盘）
 *   HTTP  ?fmt=html                → 直出（带 600s 文件缓存）
 *         ?fmt=json                → 调试用 JSON
 *
 * 注意：海报走 /img.php?u= 同源代理（磁盘缓存 30 天，失败 302 回源）
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
ini_set('display_errors', '0');

define('CACHE_TTL', 600);
define('CACHE_FILE', __DIR__ . '/home_rank_cache.html');

$IS_CLI = (PHP_SAPI === 'cli');
$FMT = 'json';
if ($IS_CLI) {
    if (isset($argv[1])) { $FMT = strtolower(trim($argv[1])); }
} elseif (isset($_GET['fmt'])) {
    $FMT = strtolower(trim($_GET['fmt']));
}
$IS_HTML = ($FMT === 'html');

/* ---------- 板块定义（对齐 App；limit 与标题一一对应） ---------- */
$BLOCKS = array(
    array('title' => '热门推荐',   'rank' => 'all',     'type_id' => 0,  'limit' => 10,
          'more'  => '/index.php/vod/show/order/hits.html'),
    array('title' => '电视剧热搜', 'rank' => 'tv',      'type_id' => 21, 'limit' => 6,
          'more'  => '/index.php/vod/show/type/21.html'),
    array('title' => '电影热搜',   'rank' => 'movie',   'type_id' => 20, 'limit' => 6,
          'more'  => '/index.php/vod/show/type/20.html'),
    array('title' => '综艺热搜',   'rank' => 'variety', 'type_id' => 22, 'limit' => 6,
          'more'  => '/index.php/vod/show/type/22.html'),
    array('title' => '动漫热搜',   'rank' => 'anime',   'type_id' => 23, 'limit' => 6,
          'more'  => '/index.php/vod/show/type/23.html'),
);

/* ---------- HTTP：命中缓存直接回 ---------- */
if (!$IS_CLI && $IS_HTML && is_file(CACHE_FILE) && (time() - @filemtime(CACHE_FILE) < CACHE_TTL)) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: public, max-age=600');
    readfile(CACHE_FILE);
    exit;
}
if (!$IS_CLI) {
    header($IS_HTML ? 'Content-Type: text/html; charset=utf-8' : 'Content-Type: application/json; charset=utf-8');
}

/* ---------- 配置（词表/分类映射共用 appapi，不重复维护） ---------- */
$cfgFile = __DIR__ . '/appapi/config.php';
$cfg = is_file($cfgFile) ? include $cfgFile : array();
if (!is_array($cfg)) { $cfg = array(); }
$QUARK = isset($cfg['quark_hot']) ? $cfg['quark_hot'] : array();
$RANK_CATS = isset($cfg['rank_cats']) ? $cfg['rank_cats'] : array();

/* ---------- DB ---------- */
$db = isset($cfg['db']) ? $cfg['db'] : array();
try {
    $pdo = new PDO(
        'mysql:host=' . (isset($db['host']) ? $db['host'] : 'maccms-db')
        . ';port=' . (isset($db['port']) ? $db['port'] : 3306)
        . ';dbname=' . (isset($db['name']) ? $db['name'] : 'maccms')
        . ';charset=utf8mb4',
        isset($db['user']) ? $db['user'] : 'maccms',
        isset($db['pass']) ? $db['pass'] : '',
        array(
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        )
    );
} catch (Exception $e) {
    if ($IS_HTML) { echo ''; exit; }
    echo json_encode(array('code' => 1, 'msg' => 'db_error'));
    exit;
}

/** 词表：cat 命中取对应数组；all 合并去重 */
function hr_words($QUARK, $rank)
{
    if ($rank !== 'all' && isset($QUARK[$rank]) && is_array($QUARK[$rank])) {
        return array_values($QUARK[$rank]);
    }
    $out = array();
    foreach ($QUARK as $arr) {
        foreach ((array)$arr as $w) { $out[] = $w; }
    }
    return array_values(array_unique($out));
}

/** 榜单取数（照搬 App）：词表命中优先 + 站内热度 */
function hr_rows($pdo, $QUARK, $RANK_CATS, $rank, $limit)
{
    $words = hr_words($QUARK, $rank);
    $where = 'vod_status=1 AND vod_hits>0';
    if ($rank !== 'all' && isset($RANK_CATS[$rank])) {
        $where .= ' AND type_id=' . (int)$RANK_CATS[$rank];
    }
    $order = 'vod_hits DESC, vod_score DESC, vod_time_add DESC';
    $args = array();
    if ($words) {
        $ph = implode(',', array_fill(0, count($words), '?'));
        $order = 'CASE WHEN vod_name IN (' . $ph . ') THEN 0 ELSE 1 END, ' . $order;
        $args = $words;
    }
    $sql = 'SELECT vod_id, vod_name, vod_pic, vod_remarks FROM mac_vod WHERE ' . $where
        . ' ORDER BY ' . $order . ' LIMIT ' . ((int)$limit * 4);
    $st = $pdo->prepare($sql);
    $st->execute($args);
    $rows = $st->fetchAll();
    // 同片去重（词表里多词可能命中同一部），取前 limit
    $seen = array();
    $out = array();
    foreach ($rows as $r) {
        $id = (int)$r['vod_id'];
        if (isset($seen[$id])) { continue; }
        $seen[$id] = 1;
        $out[] = $r;
        if (count($out) >= (int)$limit) { break; }
    }
    return $out;
}

/* ---------- 组装 ---------- */
$data = array();
foreach ($BLOCKS as $b) {
    $rows = hr_rows($pdo, $QUARK, $RANK_CATS, $b['rank'], $b['limit']);
    $items = array();
    foreach ($rows as $r) {
        $pic = trim((string)$r['vod_pic']);
        if ($pic !== '') {
            $pic = '/img.php?u=' . urlencode($pic);
        }
        $items[] = array(
            'id'      => (int)$r['vod_id'],
            'name'    => (string)$r['vod_name'],
            'poster'  => $pic,
            'remarks' => trim((string)$r['vod_remarks']),
            'url'     => '/vod/play/id/' . (int)$r['vod_id'] . '/sid/1/nid/1.html',
        );
    }
    $data[] = array(
        'title' => $b['title'],
        'more'  => $b['more'],
        'items' => $items,
    );
}

if (!$IS_HTML) {
    echo json_encode(array('code' => 0, 'data' => $data), JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- 渲染（结构逐字沿用旧 sections_block.html） ---------- */
$e = function ($s) {
    $s = htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    return str_replace(array('{', '}'), array('&#123;', '&#125;'), $s); // 防 TP5 模板定界符
};

$h = '';
foreach ($data as $blk) {
    if (!$blk['items']) { continue; }
    $h .= '<div class="dd-sec"><div class="dd-sechead"><h2><i></i>' . $e($blk['title']) . '</h2>'
        . '<a class="dd-more" href="' . $e($blk['more']) . '">更多 ›</a></div><div class="dd-grid">';
    foreach ($blk['items'] as $it) {
        $h .= '<a class="dd-card" href="' . $e($it['url']) . '" title="' . $e($it['name']) . '">'
            . '<div class="dd-poster"><img src="' . $e($it['poster']) . '" alt="' . $e($it['name']) . '" loading="lazy" />'
            . ($it['remarks'] !== '' ? '<div class="dd-st">' . $e($it['remarks']) . '</div>' : '')
            . '<div class="dd-play">▶</div></div>'
            . '<div class="dd-name">' . $e($it['name']) . '</div></a>';
    }
    $h .= '</div></div>';
}

if ($IS_CLI) {
    echo $h;
    exit;
}

if ($h !== '') { @file_put_contents(CACHE_FILE, $h, LOCK_EX); }
echo $h;
