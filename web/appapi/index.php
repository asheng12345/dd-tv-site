<?php
/**
 * 看了么 APP 接口层
 * 入口：/appapi/index.php?a=home
 * 也可用 PATH_INFO：/appapi/index.php/home
 *
 * 完全独立于 maccms 应用，出问题 rm -rf appapi/ 即可回滚，不动主站任何文件。
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

require __DIR__ . '/lib/core.php';

$cfg = require __DIR__ . '/config.php';

// 必须在路由执行（dd_ok 会 exit）之前定义：与 .24 ops 后台 index.php 一一对应，泄露可两端同步换掉
define('DD_TRACK_STATS_KEY', 'Tt8qK2mZ7vXw4nBc9RpE');

if (strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
    dd_out(0, 'ok', null);
}

/* 路由 */
$action = isset($_GET['a']) ? $_GET['a'] : '';
if ($action === '' && !empty($_SERVER['PATH_INFO'])) {
    $parts = explode('/', trim($_SERVER['PATH_INFO'], '/'));
    $action = end($parts);
}
$action = preg_replace('/[^a-z_]/', '', strtolower((string)$action));

$allowed = array('config', 'home', 'list', 'detail', 'play', 'search', 'suggest', 'hot',
                 'rank', 'hotrank', 'login', 'register', 'fav', 'history', 'comment', 'feedback',
                 'version', 'hit', 'track', 'track_stats', 'notice');

if (!in_array($action, $allowed, true)) {
    dd_fail(404, 'unknown action');
}

$fn = 'dd_ep_' . $action;
dd_ok($fn($cfg));

/* ================= 端点 ================= */

/* ---------------- 共用：腾讯焦点图 / 高清海报白名单 ---------------- */

/**
 * 腾讯视频首页焦点图 -> 首页轮播。
 * 图片已下载到本站 /static/slide/，H5 只加载站点内 URL；
 * 按片名解析本站 vod_id 便于点击跳转，解析不到则前端用 wd 检索。
 */
function dd_slides($cfg)
{
    $cached = dd_cache_get($cfg, 'slides_v1');
    if (is_array($cached)) {
        return $cached;
    }
    $base = rtrim($cfg['site_url'], '/');
    $out  = array();
    foreach ($cfg['slide_banners'] as $s) {
        $name = (string)$s['name'];
        $wd   = isset($s['wd']) ? (string)$s['wd'] : $name;
        $id   = (int)dd_val($cfg,
            'SELECT vod_id FROM mac_vod WHERE vod_status=1 AND vod_name=? LIMIT 1',
            array($name));
        if (!$id && $wd !== $name) {
            $id = (int)dd_val($cfg,
                'SELECT vod_id FROM mac_vod WHERE vod_status=1 AND vod_name LIKE ? ORDER BY vod_time_add DESC LIMIT 1',
                array('%' . $wd . '%'));
        }
        // 2.0.9：轮播改吃压缩版 webp（1080 宽，约 30~70KB；原 jpg 单张 300KB，15 张即 4.5MB）
        $rel     = ltrim((string)$s['pic'], '/');
        $webpRel = str_replace('static/slide/', 'static/slide/m/', preg_replace('#\.jpe?g$#i', '.webp', $rel));
        if (!is_file(dirname(__DIR__) . '/' . $webpRel)) {
            $webpRel = $rel;
        }
        $out[] = array(
            'id'   => $id,
            'name' => $name,
            'wd'   => $wd,
            'pic'  => $base . '/' . ltrim($webpRel, '/'),
        );
    }
    dd_cache_set($cfg, 'slides_v1', $out, 3600);
    return $out;
}

/** 读取离线探测生成的高清海报白名单：{"ids":[vod_id,...]} */
function dd_hd_ids($cfg)
{
    static $ids = null;
    if ($ids !== null) {
        return $ids;
    }
    $ids = array();
    $f   = $cfg['hd']['file'];
    if (is_file($f)) {
        $raw = @file_get_contents($f);
        $j   = $raw ? json_decode($raw, true) : null;
        if (is_array($j)) {
            $list = isset($j['ids']) ? $j['ids'] : $j;
            foreach ($list as $v) {
                $ids[(int)$v] = 1;
            }
        }
    }
    return $ids;
}

/** 候选行里只保留高清白名单内的影片，取前 $limit 条；白名单为空（未探测）则原样返回前 $limit 条 */
function dd_hd_pick($cfg, $rows, $limit)
{
    $ids = dd_hd_ids($cfg);
    if (empty($ids)) {
        return array_slice($rows, 0, $limit);
    }
    $out = array();
    foreach ($rows as $r) {
        if (!isset($ids[(int)$r['vod_id']])) {
            continue;
        }
        $out[] = $r;
        if (count($out) >= $limit) {
            break;
        }
    }
    return $out;
}

/** 配置：分类、线路白名单、区块定义、轮播、热搜词 */
function dd_ep_config($cfg)
{
    $cached = dd_cache_get($cfg, 'config_v2');
    if (is_array($cached)) {
        return $cached;
    }

    $cats = array();
    foreach ($cfg['home_cats'] as $c) {
        $cats[] = array(
            'type_id' => (int)$c['type_id'],
            'name'    => $c['name'],
            'count'   => (int)dd_val($cfg,
                'SELECT COUNT(*) FROM mac_vod WHERE vod_status=1 AND type_id=?',
                array((int)$c['type_id'])),
        );
    }

    $lines = array();
    foreach (dd_players($cfg) as $p) {
        $lines[] = array('from' => $p['from'], 'show' => $p['show'], 'ps' => $p['ps'],
                         'parse' => isset($p['parse']) ? $p['parse'] : '');
    }

    $out = array(
        'site'      => $cfg['site_name'],
        'url'       => $cfg['site_url'],
        'cats'      => $cats,
        'lines'     => $lines,
        'blocks'    => $cfg['home_blocks'],
        'hot_words' => $cfg['hot_words'],
        'ver'       => array('code' => 3, 'name' => '1.1.0'),
    );
    dd_cache_set($cfg, 'config_v2', $out, $cfg['cache_ttl']['config']);
    return $out;
}

/**
 * 榜单取数（2.0.9）：夸克热搜词表命中优先 + 站内热度（点击/评分/上架时间）
 * $cat = all / tv / movie / variety / anime
 */
function dd_rank_rows($cfg, $cat, $limit)
{
    $f = dd_vod_fields();
    $words = array();
    if (isset($cfg['quark_hot'][$cat]) && is_array($cfg['quark_hot'][$cat])) {
        $words = array_values($cfg['quark_hot'][$cat]);
    } elseif ($cat === 'all' && isset($cfg['quark_hot'])) {
        foreach ($cfg['quark_hot'] as $arr) {
            foreach ((array)$arr as $w) {
                $words[] = $w;
            }
        }
        $words = array_values(array_unique($words));
    }

    $where = 'vod_status=1 AND vod_hits>0';
    if ($cat !== 'all' && isset($cfg['rank_cats'][$cat])) {
        $where .= ' AND type_id=' . (int)$cfg['rank_cats'][$cat];
    }

    $order = 'vod_hits DESC, vod_score DESC, vod_time_add DESC';
    $args  = array();
    if ($words) {
        $ph    = implode(',', array_fill(0, count($words), '?'));
        $order = 'CASE WHEN vod_name IN (' . $ph . ') THEN 0 ELSE 1 END, ' . $order;
        $args  = $words;
    }
    // LIMIT 不能用占位符（MySQL 原生预处理报错）；$limit 已强转，无注入风险
    return dd_all($cfg,
        'SELECT ' . $f . ' FROM mac_vod WHERE ' . $where . ' ORDER BY ' . $order
        . ' LIMIT ' . ((int)$limit * 4), $args);
}

/** 首页聚合 */
function dd_ep_home($cfg)
{
    $cached = dd_cache_get($cfg, 'home_v2');
    if (is_array($cached)) {
        return $cached;
    }

    $f = dd_vod_fields();

    // 轮播：腾讯视频焦点图（已下载到本站 /static/slide/）
    $banners = dd_slides($cfg);

    // 区块：rank 型走热搜榜（2.0.9），否则按上架时间
    $blocks = array();
    foreach ($cfg['home_blocks'] as $b) {
        $lim = (int)$b['limit'];
        if (!empty($b['rank'])) {
            $rows = dd_rank_rows($cfg, (string)$b['rank'], $lim);
        } else {
            // 2.1.33：type_id<=0 视为「全站最新」（不加分类条件），供「最近更新」区块使用
            $where = 'vod_status=1';
            if ((int)$b['type_id'] > 0) {
                $where .= ' AND type_id=' . (int)$b['type_id'];
            }
            $rows = dd_all($cfg,
                "SELECT $f FROM mac_vod WHERE " . $where
                . " ORDER BY vod_time_add DESC LIMIT " . ($lim * 3));
        }
        if (!$rows) {
            continue;
        }
        $items = array();
        foreach (dd_hd_pick($cfg, $rows, $lim) as $r) {
            $items[] = dd_vod_item($r, $cfg);
        }
        $blocks[] = array(
            'key'     => $b['key'],
            'title'   => $b['title'],
            'type_id' => (int)$b['type_id'],
            'rank'    => isset($b['rank']) ? (string)$b['rank'] : '',
            'items'   => $items,
        );
    }

    $out = array('banners' => $banners, 'blocks' => $blocks);
    dd_cache_set($cfg, 'home_v2', $out, $cfg['cache_ttl']['home']);
    return $out;
}

/** 频道热榜（频道页「更多」与首页共用同一套排序） */
function dd_ep_hotrank($cfg)
{
    $cat = isset($_GET['cat']) ? preg_replace('/[^a-z]/', '', strtolower((string)$_GET['cat'])) : 'all';
    if (!isset($cfg['rank_cats'][$cat]) && $cat !== 'all') {
        dd_fail(400, 'bad cat');
    }
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $limit = max(1, min(60, $limit));

    $ck = 'rank_v2_' . $cat . '_' . $limit;
    $cached = dd_cache_get($cfg, $ck);
    if (is_array($cached)) {
        return $cached;
    }
    $f = dd_vod_fields();
    $rows = dd_rank_rows($cfg, $cat, $limit);
    $items = array();
    foreach (dd_hd_pick($cfg, $rows ? $rows : array(), $limit) as $i => $r) {
        $it = dd_vod_item($r, $cfg);
        $it['rank'] = $i + 1;
        $items[] = $it;
    }
    $out = array('cat' => $cat, 'items' => $items);
    dd_cache_set($cfg, $ck, $out, 600);
    return $out;
}

/** 列表：类型/地区/年份/排序 + keyset 分页 */
function dd_ep_list($cfg)
{
    $typeId = isset($_GET['type_id']) ? (int)$_GET['type_id'] : 0;
    $class  = isset($_GET['class']) ? trim((string)$_GET['class']) : '';
    $area   = isset($_GET['area']) ? trim((string)$_GET['area']) : '';
    $year   = isset($_GET['year']) ? trim((string)$_GET['year']) : '';
    $sort   = isset($_GET['sort']) ? (string)$_GET['sort'] : 'new';
    $limit  = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    $limit  = max(6, min(40, $limit));

    if (!in_array($sort, array('new', 'hot', 'score'), true)) {
        $sort = 'new';
    }

    $where = array('vod_status=1');
    $args  = array();

    if ($typeId > 0) {
        $where[] = 'type_id=?';
        $args[]  = $typeId;
    }
    if ($class !== '' && $class !== '全部') {
        $where[] = 'vod_class LIKE ?';
        $args[]  = '%' . $class . '%';
    }
    if ($area !== '' && $area !== '全部') {
        $where[] = 'vod_area=?';
        $args[]  = $area;
    }
    if ($year !== '' && $year !== '全部') {
        $where[] = 'vod_year=?';
        $args[]  = $year;
    }

    // keyset：cursor = "排序值:id"
    $orderCol = $sort === 'hot' ? 'vod_hits' : ($sort === 'score' ? 'vod_score' : 'vod_time_add');
    $cursor = isset($_GET['cursor']) ? trim((string)$_GET['cursor']) : '';
    if ($cursor !== '' && strpos($cursor, ':') !== false) {
        list($cv, $ci) = explode(':', $cursor, 2);
        $where[] = "($orderCol < ? OR ($orderCol = ? AND vod_id < ?))";
        $args[] = $cv;
        $args[] = $cv;
        $args[] = (int)$ci;
    }

    $sql = 'SELECT ' . dd_vod_fields() . ' FROM mac_vod WHERE ' . implode(' AND ', $where)
         . " ORDER BY $orderCol DESC, vod_id DESC LIMIT " . ($limit + 1);

    $rows = dd_all($cfg, $sql, $args);
    $hasMore = count($rows) > $limit;
    if ($hasMore) {
        array_pop($rows);
    }

    $items = array();
    $next = '';
    foreach ($rows as $r) {
        $items[] = dd_vod_item($r, $cfg);
        $next = $r[$orderCol] . ':' . $r['vod_id'];
    }

    return array('items' => $items, 'has_more' => $hasMore, 'next_cursor' => $hasMore ? $next : '');
}

/** 详情：含裁剪后的线路 */
function dd_ep_detail($cfg)
{
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        dd_fail(400, 'id required');
    }

    // 2.1.33：?nc=1 跳过读取缓存 —— 播放页下拉刷新用，
    // 收录新线路后不必等 detail 缓存（30 分钟）过期就能立刻看到
    $nocache = isset($_GET['nc']) && (string)$_GET['nc'] === '1';
    if (!$nocache) {
        $cached = dd_cache_get($cfg, 'detail_v2_' . $id);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $f = dd_vod_fields() . ',vod_content,vod_play_from,vod_play_url,vod_play_note';
    $r = dd_one($cfg, "SELECT $f FROM mac_vod WHERE vod_id=? AND vod_status=1", array($id));
    if (!$r) {
        dd_fail(404, 'not found');
    }

    $item = dd_vod_item($r, $cfg);
    $item['content']  = trim(strip_tags((string)$r['vod_content']));
    $item['total']    = (int)$r['vod_total'];
    $item['isend']    = (int)$r['vod_isend'];
    $item['lang']     = (string)$r['vod_lang'];
    $item['director'] = (string)$r['vod_director'];

    $lines = dd_split_lines($cfg, (string)$r['vod_play_from'], (string)$r['vod_play_url']);

    // 相关推荐：同类型按时间
    $rel = dd_all($cfg,
        "SELECT " . dd_vod_fields() . " FROM mac_vod WHERE vod_status=1 AND type_id=? AND vod_id<>? ORDER BY vod_time_add DESC LIMIT 8",
        array((int)$r['type_id'], $id));
    $relItems = array();
    foreach ($rel as $x) {
        $relItems[] = dd_vod_item($x, $cfg);
    }
    // 同类型不够就用同大类补
    if (count($relItems) < 8 && (int)$r['type_id_1'] > 0) {
        $rel2 = dd_all($cfg,
            "SELECT " . dd_vod_fields() . " FROM mac_vod WHERE vod_status=1 AND type_id_1=? AND vod_id<>? ORDER BY vod_time_add DESC LIMIT 8",
            array((int)$r['type_id_1'], $id));
        foreach ($rel2 as $x) {
            if (count($relItems) >= 8) {
                break;
            }
            $relItems[] = dd_vod_item($x, $cfg);
        }
    }

    $out = array('vod' => $item, 'lines' => $lines, 'related' => $relItems);
    dd_cache_set($cfg, 'detail_v2_' . $id, $out, $cfg['cache_ttl']['detail']);
    return $out;
}

/** 播放：返回单集地址 + ps 标记 */
function dd_ep_play($cfg)
{
    $id   = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $from = isset($_GET['from']) ? (string)$_GET['from'] : '';
    $nid  = isset($_GET['nid']) ? (int)$_GET['nid'] : 1;

    if ($id <= 0) {
        dd_fail(400, 'id required');
    }
    if ($nid <= 0) {
        $nid = 1;
    }

    $r = dd_one($cfg, 'SELECT vod_name,vod_play_from,vod_play_url FROM mac_vod WHERE vod_id=? AND vod_status=1', array($id));
    if (!$r) {
        dd_fail(404, 'not found');
    }

    $lines = dd_split_lines($cfg, (string)$r['vod_play_from'], (string)$r['vod_play_url']);
    if (!$lines) {
        dd_fail(410, 'no available line');
    }

    // 指定线路优先；未指定 / 指定但不存在时跳过「需要解析」的线路，
    // 避免旧版 APP（不认识 parse）默认落到播不了的官方页线路。
    $target = null;
    foreach ($lines as $l) {
        if ($l['from'] === $from) {
            $target = $l;
            break;
        }
    }
    if ($target === null) {
        foreach ($lines as $l) {
            if (!empty($l['parse'])) { continue; }
            $target = $l;
            break;
        }
        if ($target === null) { $target = $lines[0]; }
    }

    $ep = null;
    foreach ($target['episodes'] as $e) {
        if ((int)$e['n'] === $nid) {
            $ep = $e;
            break;
        }
    }
    if ($ep === null) {
        $ep = $target['episodes'][0];
    }

    // 播放地址列表（供客户端失败自动换源）
    $alt = array();
    foreach ($lines as $l) {
        foreach ($l['episodes'] as $e) {
            if ((int)$e['n'] === (int)$ep['n']) {
                $alt[] = array('from' => $l['from'], 'show' => $l['show'],
                               'ps' => $l['ps'], 'url' => $e['url'], 'nid' => (int)$e['n'],
                               'parse' => isset($l['parse']) ? $l['parse'] : '');
            }
        }
    }

    return array(
        'id'       => $id,
        'vod_name' => (string)$r['vod_name'],
        'from'     => $target['from'],
        'show'     => $target['show'],
        'ps'       => $target['ps'],
        'parse'    => isset($target['parse']) ? $target['parse'] : '',
        'nid'      => (int)$ep['n'],
        'name'     => $ep['name'],
        'url'      => $ep['url'],
        'episodes' => $target['episodes'],
        'sources'  => $alt,
    );
}

/** 取搜索词：兼容 wd / kw / q 三种参数名 */
function dd_wd()
{
    foreach (array('wd', 'kw', 'q', 'keyword') as $k) {
        if (isset($_GET[$k])) {
            $v = trim((string)$_GET[$k]);
            if ($v !== '') {
                return $v;
            }
        }
    }
    return '';
}

/**
 * 搜索索引表 mac_vod_sidx 是否可用
 * 窄表 15.9MB，全表 LIKE 约 0.3s；主表 1.4GB 需 20-36s
 * 不可用时自动回退主表查询
 */
function dd_slim_ready($cfg)
{
    $c = dd_cache_get($cfg, 'sidx_ready');
    if ($c !== null) {
        return (bool)$c;
    }
    $r = dd_all($cfg,
        "SELECT COUNT(*) AS n FROM information_schema.TABLES
          WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mac_vod_sidx'");
    $ok = !empty($r) && (int)$r[0]['n'] > 0;
    dd_cache_set($cfg, 'sidx_ready', $ok ? 1 : 0, 600);
    return $ok;
}

/** 搜索 */
function dd_ep_search($cfg)
{
    $wd = dd_wd();
    if ($wd === '') {
        dd_fail(400, 'wd required');
    }
    $limit = isset($_GET['limit']) ? max(6, min(40, (int)$_GET['limit'])) : 20;
    $page  = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $off   = ($page - 1) * $limit;

    $ck = 'search_v4_' . md5($wd . '|' . $page . '|' . $limit);
    $cached = dd_cache_get($cfg, $ck);
    if (is_array($cached)) {
        return $cached;
    }

    $like = '%' . str_replace(array('%', '_'), array('\%', '\_'), $wd) . '%';
    $pre  = str_replace(array('%', '_'), array('\%', '\_'), $wd) . '%';
    $wdLow = mb_strtolower(trim($wd), 'UTF-8');
    // 候选池：先按「精确 → 前缀 → 其他」+ 新片优先取 300 条，再在 PHP 里按热度重排
    $POOL = 300;

    $rows = array();
    if (dd_slim_ready($cfg)) {
        // 第一步：在窄表上定位 vod_id（避免扫 1.4GB 主表）
        $sr = dd_all($cfg,
            'SELECT vod_id FROM mac_vod_sidx
              WHERE vod_status=1 AND vod_recycle_time=0
                AND (vod_name LIKE ? OR vod_sub LIKE ? OR vod_en LIKE ?)
              ORDER BY CASE WHEN vod_name = ? THEN 0 WHEN vod_name LIKE ? THEN 1 ELSE 2 END,
                       vod_id DESC
              LIMIT ' . $POOL,
            array($like, $like, $like, $wd, $pre));
        $ids = array();
        foreach ($sr as $x) {
            $ids[] = (int)$x['vod_id'];
        }
        if (!$ids) {
            return array('items' => array(), 'has_more' => false, 'page' => $page, 'wd' => $wd);
        }
        // 第二步：按 id 取完整字段
        // 必须再校验一次 vod_status：窄表可能滞后（影片下架后 sidx 仍是 1），
        // 否则会出现「搜得到、点进去 404」的鬼片
        $rows = dd_all($cfg,
            'SELECT ' . dd_vod_fields() . ' FROM mac_vod WHERE vod_status=1 AND vod_id IN (' . implode(',', $ids) . ')');
    } else {
        // 窄表不可用时直接扫主表（同样只取候选池）
        $rows = dd_all($cfg,
            'SELECT ' . dd_vod_fields() . ' FROM mac_vod FORCE INDEX(PRIMARY)
              WHERE vod_status=1 AND vod_name LIKE ?
              ORDER BY CASE WHEN vod_name = ? THEN 0 WHEN vod_name LIKE ? THEN 1 ELSE 2 END,
                       vod_id DESC
              LIMIT ' . $POOL,
            array($like, $wd, $pre));
    }

    /* ---------- 排序：精确 → 前缀 → 其他；同档按 vod_hits 降序，再按 vod_id 降序 ---------- */
    $pack = array();
    foreach ($rows as $r) {
        $nm = mb_strtolower(trim((string)$r['vod_name']), 'UTF-8');
        if ($nm !== '' && $nm === $wdLow) {
            $rk = 0;
        } elseif ($nm !== '' && strpos($nm, $wdLow) === 0) {
            $rk = 1;
        } else {
            $rk = 2;
        }
        $pack[] = array($rk, (int)$r['vod_hits'], (int)$r['vod_id'], $r);
    }
    usort($pack, function ($a, $b) {
        if ($a[0] !== $b[0]) {
            return $a[0] < $b[0] ? -1 : 1;
        }
        if ($a[1] !== $b[1]) {
            return $a[1] > $b[1] ? -1 : 1;
        }
        if ($a[2] !== $b[2]) {
            return $a[2] > $b[2] ? -1 : 1;
        }
        return 0;
    });

    // 同名去重：同名只留排名最前的一条（与 web 端 searchDedup 同策略）
    $seen = array();
    $list = array();
    foreach ($pack as $p) {
        $r = $p[3];
        $key = mb_strtolower(trim((string)$r['vod_name']));
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = 1;
        $list[] = $r;
    }

    $total   = count($list);
    $hasMore = $total > ($off + $limit);
    $slice   = array_slice($list, $off, $limit);

    $items = array();
    foreach ($slice as $r) {
        $items[] = dd_vod_item($r, $cfg);
    }

    $out = array('items' => $items, 'has_more' => $hasMore, 'page' => $page, 'wd' => $wd);
    // 空结果不缓存，避免热词被误伤
    if ($items) {
        dd_cache_set($cfg, $ck, $out, 300);
    }
    return $out;
}

/** 联想类型名映射（mac_type 极小表，缓存 1h；21 统一叫「剧集」与导航一致） */
function dd_tag_map($cfg)
{
    $cached = dd_cache_get($cfg, 'type_map_v1');
    if (is_array($cached)) {
        return $cached;
    }
    $rows = dd_all($cfg, 'SELECT type_id,type_name FROM mac_type');
    $m = array();
    foreach ($rows as $r) {
        $m[(int)$r['type_id']] = (string)$r['type_name'];
    }
    $m[21] = '剧集';
    if ($m) {
        dd_cache_set($cfg, 'type_map_v1', $m, 3600);
    }
    return $m;
}

/** 明显乱码片名判定：命中则排到结果末尾（不丢弃，源数据可能本就是乱码） */
function dd_bad_name($s)
{
    // UTF-8 替换字符 U+FFFD / 典型 GBK→UTF8 乱码串
    foreach (array("\xEF\xBF\xBD", '锟斤拷', '烫烫烫', '屯屯屯') as $bad) {
        if (strpos($s, $bad) !== false) {
            return 1;
        }
    }
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $s)) {
        return 1;
    }
    if (preg_match('/\?{3,}/', $s)) {
        return 1;
    }
    // 完全不含中/日/韩文字或字母数字（非法 UTF-8 时 preg_match 返回 false，同样判为乱码）
    if (!preg_match('/[\x{4e00}-\x{9fff}\x{3040}-\x{30ff}\x{ac00}-\x{d7af}a-zA-Z0-9]/u', $s)) {
        return 1;
    }
    return 0;
}

/**
 * 联想：返回 {items:[{id,name,meta,tag}]}
 * - 单字可用：继续走 mac_vod_sidx 窄表，精确>前缀>其它、短名优先（保证「剑」能出「剑来」）
 * - meta/tag 缺的字段按 vod_id 回主表用主键 IN 取，绝不对 1.29GB 主表做 %词% 全扫
 * - 最多 10 条，明显乱码排到末尾
 */
function dd_ep_suggest($cfg)
{
    $wd = dd_wd();
    if ($wd === '') {
        return array('items' => array());
    }

    // 换前缀：旧 sugg_v3_ 存纯字符串数组、sugg_v4_ 是旧排序结果，均不能复用
    $ck = 'sugg_v5_' . md5($wd);
    $cached = dd_cache_get($cfg, $ck);
    if (is_array($cached)) {
        return $cached;
    }

    $esc  = str_replace(array('%', '_'), array('\%', '\_'), $wd);
    $like = '%' . $esc . '%';
    $pref = $esc . '%';

    if (dd_slim_ready($cfg)) {
        // 精确命中 > 前缀命中（「剑来」对 wd=剑）> 其它；同档短片名优先，再按 id 倒序
        // 配合后面的同名去重，短名里的「剑来」能稳进前 10；窄表 15.9MB 可控
        $rows = dd_all($cfg,
            'SELECT vod_id, vod_name FROM mac_vod_sidx
              WHERE vod_status=1 AND vod_recycle_time=0
                AND (vod_name LIKE ? OR vod_sub LIKE ? OR vod_en LIKE ?)
              ORDER BY CASE WHEN vod_name = ? THEN 0 WHEN vod_name LIKE ? THEN 1 ELSE 2 END,
                       CHAR_LENGTH(vod_name) ASC, vod_id DESC
              LIMIT 60',
            array($like, $like, $like, $wd, $pref));
    } else {
        // 窄表不可用：只用前缀匹配（非 %词% 全扫）+ 主键范围 + LIMIT，守住红线
        $rows = dd_all($cfg,
            'SELECT vod_id, vod_name FROM mac_vod FORCE INDEX(PRIMARY)
              WHERE vod_status=1 AND vod_name LIKE ?
              ORDER BY vod_id DESC LIMIT 60',
            array($pref));
    }

    if (!$rows) {
        return array('items' => array());
    }

    // 候选 id 去重、保序
    $ids = array();
    foreach ($rows as $r) {
        $ids[(int)$r['vod_id']] = 1;
    }
    $idList = implode(',', array_keys($ids));

    // 按主键 IN 取补充字段（年份/分类/主演/type_id），不是全表扫描
    // 同样带 vod_status=1，挡住窄表滞后导致的下架片
    $full = dd_all($cfg,
        'SELECT vod_id,vod_name,vod_year,vod_class,vod_actor,type_id,type_id_1
           FROM mac_vod WHERE vod_status=1 AND vod_id IN (' . $idList . ')');
    $info = array();
    foreach ($full as $r) {
        $info[(int)$r['vod_id']] = $r;
    }

    $tagMap = dd_tag_map($cfg);
    $seen   = array();
    $items  = array();
    $ord    = 0;
    foreach ($rows as $r) {
        $vid = (int)$r['vod_id'];
        if (!isset($info[$vid])) {
            continue;
        }
        $d    = $info[$vid];
        $name = trim((string)$d['vod_name']);
        if ($name === '') {
            continue;
        }
        $key = mb_strtolower($name);
        if (isset($seen[$key])) {
            continue;
        }
        $seen[$key] = 1;

        // meta：年份 · 类型/分类 · 主演（截断）
        $parts = array();
        $year  = trim((string)$d['vod_year']);
        if ($year !== '' && $year !== '0') {
            $parts[] = $year;
        }
        $cls = trim((string)$d['vod_class']);
        if ($cls !== '') {
            $cs = preg_split('/[,，、|]+/u', $cls, -1, PREG_SPLIT_NO_EMPTY);
            if ($cs) {
                $parts[] = trim($cs[0]);
            }
        }
        $actor = trim((string)$d['vod_actor']);
        if ($actor !== '') {
            $as = preg_split('/[,，、\s]+/u', $actor, -1, PREG_SPLIT_NO_EMPTY);
            $names = array();
            foreach ($as as $a) {
                $names[] = mb_substr(trim($a), 0, 8);
                if (count($names) >= 2) {
                    break;
                }
            }
            if ($names) {
                $parts[] = mb_substr(implode(',', $names), 0, 20);
            }
        }
        $meta = implode(' · ', $parts);

        // tag：优先一级类目 type_id，回落 type_id_1
        $tid  = (int)$d['type_id'];
        $tid1 = (int)$d['type_id_1'];
        $tag  = isset($tagMap[$tid]) ? $tagMap[$tid]
              : (isset($tagMap[$tid1]) ? $tagMap[$tid1] : '影视');

        $items[] = array(
            'id'   => $vid,
            'name' => $name,
            'meta' => $meta,
            'tag'  => $tag,
            '_bad' => dd_bad_name($name),
            '_ord' => $ord++,
        );
    }

    // 乱码排末尾（_ord 保证同档内维持前缀优先 / id 倒序）
    usort($items, function ($a, $b) {
        if ($a['_bad'] !== $b['_bad']) {
            return $a['_bad'] <=> $b['_bad'];
        }
        return $a['_ord'] <=> $b['_ord'];
    });

    $out = array();
    foreach (array_slice($items, 0, 10) as $it) {
        $out[] = array('id' => $it['id'], 'name' => $it['name'],
                       'meta' => $it['meta'], 'tag' => $it['tag']);
    }
    $res = array('items' => $out);
    if ($out) {
        dd_cache_set($cfg, $ck, $res, 600);
    }
    return $res;
}

/** 热门搜索：热门词 + 热门影片（文件缓存 hot_v1_，TTL 1 小时） */
function dd_ep_hot($cfg)
{
    $ck = 'hot_v1_data';
    $cached = dd_cache_get($cfg, $ck);
    if (is_array($cached)) {
        return $cached;
    }

    $words = $cfg['hot_words'];
    $w = array();
    foreach ($words as $x) {
        $w[] = array('wd' => $x);
    }

    $rows = dd_all($cfg,
        'SELECT ' . dd_vod_fields() . " FROM mac_vod
          WHERE vod_status=1 AND vod_pic<>''
          ORDER BY vod_hits_day DESC, vod_time_add DESC LIMIT 8");
    $items = array();
    foreach ($rows as $r) {
        $it = dd_vod_item($r, $cfg);
        $items[] = array('id' => $it['id'], 'name' => $it['name'],
                         'pic' => $it['pic'], 'remarks' => $it['remarks']);
    }

    $out = array('words' => $w, 'items' => $items);
    dd_cache_set($cfg, $ck, $out, 3600);
    return $out;
}

/** 榜单 */
function dd_ep_rank($cfg)
{
    // 兼容 by= 与 type= 两种参数名（前端验证用 by=day）
    $type = isset($_GET['type']) ? (string)$_GET['type']
          : (isset($_GET['by']) ? (string)$_GET['by'] : 'week');
    if (!in_array($type, array('day', 'week', 'month', 'all'), true)) {
        $type = 'week';
    }
    $col = 'vod_hits_' . $type;
    if ($type === 'all') {
        $col = 'vod_hits';
    }
    $cached = dd_cache_get($cfg, 'rank_' . $type);
    if (is_array($cached)) {
        return $cached;
    }
    $rows = dd_all($cfg,
        'SELECT ' . dd_vod_fields() . " FROM mac_vod WHERE vod_status=1 AND $col>0 ORDER BY $col DESC LIMIT 30");
    $items = array();
    foreach ($rows as $r) {
        $items[] = dd_vod_item($r, $cfg);
    }
    $out = array('type' => $type, 'items' => $items);
    dd_cache_set($cfg, 'rank_' . $type, $out, $cfg['cache_ttl']['rank']);
    return $out;
}

/* ---------------- 评论（连接 CMS 后台评论管理 mac_comment） ---------------- */

/** 单条评论 -> 前端结构（还原 htmlentities） */
function dd_comment_row($r)
{
    if (!$r) {
        return null;
    }
    return array(
        'id'      => (int)$r['comment_id'],
        'name'    => html_entity_decode((string)$r['comment_name'], ENT_QUOTES, 'UTF-8'),
        'content' => html_entity_decode((string)$r['comment_content'], ENT_QUOTES, 'UTF-8'),
        'time'    => date('Y-m-d H:i:s', (int)$r['comment_time']),
        'up'      => (int)$r['comment_up'],
        'down'    => (int)$r['comment_down'],
    );
}

/**
 * ?a=comment&act=list&id=<vod_id>&page=1
 * ?a=comment&act=add  (POST content，必须登录)
 * 写入 mac_comment：comment_mid=1(影片) / comment_rid=vod_id / comment_pid=0 / comment_ip=int
 * 后台「评论管理」默认不按 mid 过滤即可见；audit=1 写 0(待审)，否则 1(显示)
 */
function dd_ep_comment($cfg)
{
    $act = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : 'list';
    $id  = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
    if ($id <= 0) {
        dd_fail(400, 'id required');
    }

    if ($act === 'add') {
        $u = dd_auth($cfg);
        if (!$u) {
            dd_fail(401, '请先登录');
        }
        $content = isset($_REQUEST['content']) ? trim((string)$_REQUEST['content']) : '';
        $c = mb_substr($content, 0, (int)$cfg['comment']['max_chars'], 'UTF-8');
        if ($c === '') {
            dd_fail(400, '评论内容不能为空');
        }
        // utf8mb3 表不支持 4 字节字符（emoji 等）
        $c = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $c);
        // 频率限制（按 uid，复用文件缓存）
        $rk = 'cmt_limit_' . (int)$u['user_id'];
        if (dd_cache_get($cfg, $rk) !== null) {
            dd_fail(429, '发言太频繁，请稍后再试');
        }
        $maccms = @include dirname(__DIR__) . '/application/extra/maccms.php';
        $cc = (is_array($maccms) && isset($maccms['comment'])) ? $maccms['comment'] : array();
        $audit = isset($cc['audit']) ? (string)$cc['audit'] : '0';
        $name  = $u['user_nick_name'] !== '' ? $u['user_nick_name'] : $u['user_name'];
        $name  = mb_substr(htmlentities($name, ENT_QUOTES, 'UTF-8'), 0, 20, 'UTF-8');
        $contentEsc = htmlentities($c, ENT_QUOTES, 'UTF-8');
        if (strlen($contentEsc) > 255) {            // utf8mb3：字节截断 <=255
            $contentEsc = substr($contentEsc, 0, 255);
        }
        $ip = sprintf('%u', ip2long(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0'));
        $status = ($audit === '1') ? 0 : 1;
        $ok = dd_exec($cfg,
            'INSERT INTO mac_comment (comment_mid,comment_rid,comment_pid,user_id,comment_status,'
            . 'comment_name,comment_ip,comment_time,comment_content,comment_up,comment_down,'
            . 'comment_reply,comment_report) VALUES (1,?,0,?,?,?,?,?,?,0,0,0,0)',
            array($id, (int)$u['user_id'], $status, $name, $ip, time(), $contentEsc));
        if (!$ok) {
            dd_fail(500, '评论发布失败');
        }
        dd_cache_set($cfg, $rk, 1, (int)$cfg['comment']['timespan']);
        $row = dd_one($cfg,
            'SELECT comment_id,comment_name,user_id,comment_content,comment_time,comment_up,comment_down'
            . ' FROM mac_comment WHERE comment_mid=1 AND comment_rid=? ORDER BY comment_id DESC LIMIT 1',
            array($id));
        return array('comment' => dd_comment_row($row));
    }

    // list
    $page  = isset($_REQUEST['page']) ? max(1, (int)$_REQUEST['page']) : 1;
    $limit = max(1, min(50, (int)$cfg['comment']['page_size']));
    $off   = ($page - 1) * $limit;
    $rows  = dd_all($cfg,
        'SELECT comment_id,comment_name,user_id,comment_content,comment_time,comment_up,comment_down'
        . ' FROM mac_comment WHERE comment_mid=1 AND comment_rid=? AND comment_pid=0 AND comment_status=1'
        . ' ORDER BY comment_id DESC LIMIT ' . $off . ',' . $limit,
        array($id));
    $total = (int)dd_val($cfg,
        'SELECT COUNT(*) FROM mac_comment WHERE comment_mid=1 AND comment_rid=? AND comment_pid=0 AND comment_status=1',
        array($id));
    $items = array();
    foreach ($rows as $r) {
        $items[] = dd_comment_row($r);
    }
    return array('id' => $id, 'items' => $items, 'total' => $total,
                 'page' => $page, 'has_more' => ($off + count($items) < $total));
}

/* ---------------- 账号 ---------------- */

function dd_token()
{
    $t = isset($_GET['token']) ? (string)$_GET['token'] : '';
    if ($t === '' && isset($_POST['token'])) {
        $t = (string)$_POST['token'];
    }
    return preg_replace('/[^a-zA-Z0-9]/', '', $t);
}

function dd_auth($cfg)
{
    $t = dd_token();
    if (strlen($t) < 16) {
        return null;
    }
    return dd_one($cfg, 'SELECT user_id,user_name,user_nick_name,user_phone,user_portrait,user_app_token FROM mac_user WHERE user_app_token=? AND user_status=1', array($t));
}

function dd_ep_register($cfg)
{
    $name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
    $pwd  = isset($_POST['pwd']) ? (string)$_POST['pwd'] : '';

    if (mb_strlen($name) < 4 || mb_strlen($name) > 20) {
        dd_fail(400, '账号需 4-20 位');
    }
    if (strlen($pwd) < 6) {
        dd_fail(400, '密码至少 6 位');
    }
    if (dd_val($cfg, 'SELECT COUNT(*) FROM mac_user WHERE user_name=?', array($name)) > 0) {
        dd_fail(409, '账号已存在');
    }

    $token = md5($name . '|' . microtime(true) . '|ddapp' . mt_rand());
    $hash  = password_hash($pwd, PASSWORD_BCRYPT);   // 与 CMS mac_hash_password 一致（varchar(255) 列）
    $ip = sprintf('%u', ip2long(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0'));

    $ok = dd_exec($cfg,
        'INSERT INTO mac_user (group_id,user_name,user_pwd,user_nick_name,user_qq,user_email,user_phone,'
        . 'user_status,user_portrait,user_portrait_thumb,user_openid_qq,user_openid_weixin,user_question,'
        . 'user_answer,user_points,user_points_froze,user_down_quota,user_reg_time,user_reg_ip,'
        . 'user_login_time,user_login_ip,user_last_login_time,user_last_login_ip,user_login_num,'
        . 'user_extend,user_random,user_end_time,user_pid,user_pid_2,user_pid_3,user_invite_code,'
        . 'user_invite_count,user_invite_reward_time,user_invite_reward_level) VALUES '
        . "('2',?,?,?,'','','',1,'','','','','','',0,0,0,?,?,?,?,?,?,1,0,?,0,0,0,0,'',0,0,0)",
        array($name, $hash, $name, time(), $ip, time(), $ip, time(), $ip, $token));

    if (!$ok) {
        dd_fail(500, '注册失败');
    }
    $newId = (int)dd_val($cfg, 'SELECT LAST_INSERT_ID()');
    if ($newId > 0) {
        dd_exec($cfg, 'UPDATE mac_user SET user_app_token=? WHERE user_id=?', array($token, $newId));
    }
    return dd_ep_login($cfg);
}

/**
 * 会员等级（2.0.9）：普通用户统一显示「普通会员」；
 * mac_user.user_end_time 未过期时视为 VIP，显示组名 + 到期日。
 */
function dd_user_level($cfg, $groupId, $endTime)
{
    $gid = (int)$groupId;
    $end = (int)$endTime;
    $vip = $end > time();
    $name = '';
    if ($vip) {
        $name = (string)dd_val($cfg, 'SELECT group_name FROM mac_group WHERE group_id=?', array($gid));
    }
    if ($name === '') {
        $name = $vip ? 'VIP会员' : '普通会员';
    }
    return array('level' => $name, 'vip' => $vip ? 1 : 0, 'vip_end' => $end);
}

/**
 * 2.1.29：手机号脱敏，只给「前 3 + 后 4」。太短的号码直接返回空串，界面整行不显示。
 */
function dd_mask_phone($p)
{
    $p = preg_replace('/\D/', '', (string)$p);
    if (strlen($p) < 7) {
        return '';
    }
    return substr($p, 0, 3) . '****' . substr($p, -4);
}

function dd_ep_login($cfg)
{
    $name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
    $pwd  = isset($_POST['pwd']) ? (string)$_POST['pwd'] : '';
    if ($name === '' || $pwd === '') {
        dd_fail(400, '账号密码必填');
    }

    // 2.1.19：把 user_app_token 一起取出，登录时复用（见下方 token 逻辑）
    $u = dd_one($cfg, 'SELECT user_id,user_name,user_pwd,user_nick_name,user_portrait,group_id,user_end_time,user_app_token,user_phone,user_reg_time FROM mac_user WHERE user_name=? AND user_status=1', array($name));
    if (!$u) {
        dd_fail(401, '账号或密码错误');
    }
    // 兼容 CMS：bcrypt 或旧 md5
    if (strncmp((string)$u['user_pwd'], '$2', 2) === 0) {
        $ok = password_verify($pwd, (string)$u['user_pwd']);
    } else {
        $ok = hash_equals((string)$u['user_pwd'], md5($pwd));
    }
    if (!$ok) {
        dd_fail(401, '账号或密码错误');
    }

    // 2.1.19：已有有效 token 直接复用，不再轮换。
    // 旧实现每次登录都 UPDATE 成新 token，同一账号重复登录 / 多设备登录会互相顶掉，
    // APP 本地仍显示已登录却收到 401「请先登录」。DB 每用户只有一列 token，复用即可长期保持；
    // 新用户或空 token 才生成。网站走 user_random cookie，不受影响。
    $oldToken = isset($u['user_app_token']) ? (string)$u['user_app_token'] : '';
    $token = strlen($oldToken) >= 16 ? $oldToken
        : md5($u['user_id'] . '|' . microtime(true) . '|ddapp' . mt_rand());
    $ip = sprintf('%u', ip2long(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0'));
    dd_exec($cfg,
        'UPDATE mac_user SET user_app_token=?,user_login_time=?,user_login_ip=?,user_last_login_time=?,'
        . 'user_last_login_ip=?,user_login_num=user_login_num+1 WHERE user_id=?',
        array($token, time(), $ip, time(), $ip, (int)$u['user_id']));

    $lv = dd_user_level($cfg, $u['group_id'], $u['user_end_time']);
    // 2.1.34：头像绝对化。mac_user.user_portrait 常见存法是站内相对路径
    // （/upload/user/xxx.jpg），APP 拿到相对路径无法直接加载，这里统一补 site_url。
    $portrait = isset($u['user_portrait']) ? trim((string)$u['user_portrait']) : '';
    if ($portrait !== '' && !preg_match('#^https?://#i', $portrait)) {
        $portrait = rtrim($cfg['site_url'], '/') . '/' . ltrim($portrait, '/');
    }
    return array(
        'token' => $token,
        'user'  => array(
            'id'      => (int)$u['user_id'],
            'name'    => $u['user_nick_name'] !== '' ? $u['user_nick_name'] : $u['user_name'],
            'avatar'  => $portrait,
            'level'   => $lv['level'],
            'vip'     => $lv['vip'],
            'vip_end' => $lv['vip_end'],
            // 2.1.29：我的页资料（手机号脱敏、注册日期）
            'phone'    => dd_mask_phone(isset($u['user_phone']) ? (string)$u['user_phone'] : ''),
            'reg_time' => (isset($u['user_reg_time']) && (int)$u['user_reg_time'] > 0)
                ? date('Y-m-d', (int)$u['user_reg_time']) : '',
        ),
    );
}

/* ---------------- 收藏 / 观看记录（mac_ulog） ---------------- */
// ulog_mid=1 影片；ulog_type: 1=收藏, 3=观看记录

function dd_ep_fav($cfg)
{
    $u = dd_auth($cfg);
    if (!$u) {
        dd_fail(401, '请先登录');
    }
    $uid = (int)$u['user_id'];
    $act = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : 'list';

    if ($act === 'add' || $act === 'del') {
        $vid = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        if ($vid <= 0) {
            dd_fail(400, 'id required');
        }
        dd_exec($cfg, 'DELETE FROM mac_ulog WHERE user_id=? AND ulog_mid=1 AND ulog_type=1 AND ulog_rid=?',
            array($uid, $vid));
        if ($act === 'add') {
            dd_exec($cfg,
                'INSERT INTO mac_ulog (user_id,ulog_mid,ulog_type,ulog_rid,ulog_sid,ulog_nid,ulog_points,ulog_point,ulog_duration,ulog_time,ulog_touch)'
                . ' VALUES (?,1,1,?,0,0,0,0,0,?,?)',
                array($uid, $vid, time(), time()));
        }
        return array('act' => $act, 'id' => $vid);
    }

    $rows = dd_all($cfg,
        'SELECT u.ulog_rid AS vod_id,u.ulog_time, v.vod_id,v.vod_name,v.vod_pic,v.vod_pic_slide,v.vod_blurb,'
        . 'v.vod_remarks,v.vod_score,v.vod_year,v.vod_area,v.vod_class,v.vod_actor,v.vod_time_add,'
        . 'v.vod_hits,v.vod_total,v.vod_isend,v.vod_serial,v.vod_duration,v.vod_tag,v.type_id,v.type_id_1,v.vod_lang,v.vod_director'
        . ' FROM mac_ulog u INNER JOIN mac_vod v ON v.vod_id=u.ulog_rid'
        . ' WHERE u.user_id=? AND u.ulog_mid=1 AND u.ulog_type=1 AND v.vod_status=1 ORDER BY u.ulog_time DESC LIMIT 60',
        array($uid));
    $items = array();
    foreach ($rows as $r) {
        $items[] = dd_vod_item($r, $cfg);
    }
    return array('items' => $items);
}

function dd_ep_history($cfg)
{
    $u = dd_auth($cfg);
    if (!$u) {
        dd_fail(401, '请先登录');
    }
    $uid = (int)$u['user_id'];
    $act = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : 'list';

    // 2.1.19 追加二 · 跨端历史/进度/线路同步（独立表 dd_app_history，不动 mac_ulog）
    if ($act === 'sync_pull') {
        $rows = dd_all($cfg,
            'SELECT h.vod_id,h.line_from,h.ep_url,h.ep_n,h.point,h.duration,h.updated_at,'
            . 'v.vod_name,v.vod_pic,v.vod_pic_slide,v.vod_blurb,v.vod_remarks,v.vod_score,v.vod_year,'
            . 'v.vod_area,v.vod_class,v.vod_actor,v.vod_time_add,v.vod_hits,v.vod_total,v.vod_isend,'
            . 'v.vod_serial,v.vod_duration,v.vod_tag,v.type_id,v.type_id_1,v.vod_lang,v.vod_director'
            . ' FROM dd_app_history h INNER JOIN mac_vod v ON v.vod_id=h.vod_id'
            . ' WHERE h.user_id=? AND v.vod_status=1 ORDER BY h.updated_at DESC LIMIT 60',
            array($uid));
        $items = array();
        foreach ($rows as $r) {
            $it = dd_vod_item($r, $cfg);
            $it['from']       = (string)$r['line_from'];
            $it['ep_url']     = (string)$r['ep_url'];
            $it['ep_n']       = (int)$r['ep_n'];
            $it['point']      = (int)$r['point'];
            $it['duration']   = (int)$r['duration'];
            $it['updated_at'] = (int)$r['updated_at'];
            $items[] = $it;
        }
        return array('items' => $items);
    }

    if ($act === 'sync_push') {
        $raw = isset($_REQUEST['items']) ? (string)$_REQUEST['items'] : '';
        $arr = json_decode($raw, true);
        if (!is_array($arr)) {
            dd_fail(400, 'items invalid');
        }
        $n = 0;
        foreach ($arr as $it) {
            if (!is_array($it)) continue;
            $vid = isset($it['id']) ? (int)$it['id'] : 0;
            $upd = isset($it['updated_at']) ? (int)$it['updated_at'] : 0;
            if ($vid <= 0 || $upd <= 0) continue;
            // 只让更新的时间戳覆盖，避免旧设备回写盖掉新进度
            $cur = dd_one($cfg, 'SELECT updated_at FROM dd_app_history WHERE user_id=? AND vod_id=?',
                array($uid, $vid));
            if ($cur && (int)$cur['updated_at'] >= $upd) continue;
            dd_exec($cfg,
                'INSERT INTO dd_app_history (user_id,vod_id,line_from,ep_url,ep_n,point,duration,updated_at)'
                . ' VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE'
                . ' line_from=VALUES(line_from),ep_url=VALUES(ep_url),ep_n=VALUES(ep_n),'
                . ' point=VALUES(point),duration=VALUES(duration),updated_at=VALUES(updated_at)',
                array($uid, $vid,
                    substr(isset($it['from']) ? (string)$it['from'] : '', 0, 64),
                    substr(isset($it['ep_url']) ? (string)$it['ep_url'] : '', 0, 512),
                    isset($it['ep_n']) ? (int)$it['ep_n'] : 0,
                    isset($it['point']) ? (int)$it['point'] : 0,
                    isset($it['duration']) ? (int)$it['duration'] : 0,
                    $upd));
            $n++;
        }
        return array('pushed' => $n);
    }

    if ($act === 'save') {
        $vid  = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        $sid  = isset($_REQUEST['sid']) ? (int)$_REQUEST['sid'] : 1;
        $nid  = isset($_REQUEST['nid']) ? (int)$_REQUEST['nid'] : 1;
        $pt   = isset($_REQUEST['point']) ? (int)$_REQUEST['point'] : 0;
        $dur  = isset($_REQUEST['duration']) ? (int)$_REQUEST['duration'] : 0;
        if ($vid <= 0) {
            dd_fail(400, 'id required');
        }
        dd_exec($cfg, 'DELETE FROM mac_ulog WHERE user_id=? AND ulog_mid=1 AND ulog_type=3 AND ulog_rid=?',
            array($uid, $vid));
        dd_exec($cfg,
            'INSERT INTO mac_ulog (user_id,ulog_mid,ulog_type,ulog_rid,ulog_sid,ulog_nid,ulog_points,ulog_point,ulog_duration,ulog_time,ulog_touch)'
            . ' VALUES (?,1,3,?,?,?,0,?,?,?,?)',
            array($uid, $vid, $sid, $nid, $pt, $dur, time(), time()));
        // 2.1.19 追加二：播放中实时上报也写同步表（带线路/集地址），其它设备才能续播
        $sFrom = isset($_REQUEST['from']) ? substr((string)$_REQUEST['from'], 0, 64) : '';
        if ($sFrom !== '') {
            $sTs = isset($_REQUEST['updated_at']) ? (int)$_REQUEST['updated_at'] : time() * 1000;
            dd_exec($cfg,
                'INSERT INTO dd_app_history (user_id,vod_id,line_from,ep_url,ep_n,point,duration,updated_at)'
                . ' VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE'
                . ' line_from=VALUES(line_from),ep_url=VALUES(ep_url),ep_n=VALUES(ep_n),'
                . ' point=VALUES(point),duration=VALUES(duration),updated_at=VALUES(updated_at)',
                array($uid, $vid, $sFrom,
                    substr(isset($_REQUEST['ep_url']) ? (string)$_REQUEST['ep_url'] : '', 0, 512),
                    isset($_REQUEST['ep_n']) ? (int)$_REQUEST['ep_n'] : 0,
                    $pt, $dur, $sTs));
        }
        return array('saved' => true);
    }

    // 2.1.29 · 删除单条观看记录（App 观看记录页右滑删除）。
    // 必须两张表一起删：只删 mac_ulog 时 sync_pull 仍会从 dd_app_history 下发，
    // 客户端表现就是「提示已删除，记录却还在」。
    if ($act === 'del') {
        $vid = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
        if ($vid <= 0) {
            dd_fail(400, 'id required');
        }
        dd_exec($cfg, 'DELETE FROM mac_ulog WHERE user_id=? AND ulog_mid=1 AND ulog_type=3 AND ulog_rid=?',
            array($uid, $vid));
        dd_exec($cfg, 'DELETE FROM dd_app_history WHERE user_id=? AND vod_id=?', array($uid, $vid));
        return array('act' => 'del', 'id' => $vid);
    }

    if ($act === 'clear') {
        dd_exec($cfg, 'DELETE FROM mac_ulog WHERE user_id=? AND ulog_mid=1 AND ulog_type=3', array($uid));
        dd_exec($cfg, 'DELETE FROM dd_app_history WHERE user_id=?', array($uid));
        return array('cleared' => true);
    }

    $rows = dd_all($cfg,
        'SELECT u.ulog_rid AS vod_id,u.ulog_sid,u.ulog_nid,u.ulog_point,u.ulog_duration,u.ulog_time,'
        . 'v.vod_id,v.vod_name,v.vod_pic,v.vod_pic_slide,v.vod_blurb,v.vod_remarks,v.vod_score,v.vod_year,'
        . 'v.vod_area,v.vod_class,v.vod_actor,v.vod_time_add,v.vod_hits,v.vod_total,v.vod_isend,'
        . 'v.vod_serial,v.vod_duration,v.vod_tag,v.type_id,v.type_id_1,v.vod_lang,v.vod_director'
        . ' FROM mac_ulog u INNER JOIN mac_vod v ON v.vod_id=u.ulog_rid'
        . ' WHERE u.user_id=? AND u.ulog_mid=1 AND u.ulog_type=3 AND v.vod_status=1 ORDER BY u.ulog_time DESC LIMIT 60',
        array($uid));
    $items = array();
    foreach ($rows as $r) {
        $it = dd_vod_item($r, $cfg);
        $it['sid']      = (int)$r['ulog_sid'];
        $it['nid']      = (int)$r['ulog_nid'];
        $it['point']    = (int)$r['ulog_point'];
        $it['duration'] = (int)$r['ulog_duration'];
        $items[] = $it;
    }
    return array('items' => $items);
}

/* ---------------- 反馈报错（mac_feedback，后台「反馈管理」读写） ---------------- */

function dd_fb_types()
{
    return array('bug', 'play', 'content', 'feature', 'wish', 'other');
}

function dd_ep_feedback($cfg)
{
    $act = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : 'add';

    /* 我的反馈列表（含站长回复）：需登录 */
    if ($act === 'list') {
        $u = dd_auth($cfg);
        if (!$u) {
            dd_fail(401, '请先登录');
        }
        $rows = dd_all($cfg,
            'SELECT feedback_id,feedback_type,feedback_content,feedback_status,feedback_reply,feedback_time'
            . ' FROM mac_feedback WHERE feedback_user_id=? ORDER BY feedback_id DESC LIMIT 30',
            array((int)$u['user_id']));
        $items = array();
        foreach ($rows as $r) {
            $items[] = array(
                'id'      => (int)$r['feedback_id'],
                'type'    => (string)$r['feedback_type'],
                'content' => (string)$r['feedback_content'],
                'status'  => (int)$r['feedback_status'],
                'reply'   => (string)$r['feedback_reply'],
                'time'    => (int)$r['feedback_time'] > 0 ? date('Y-m-d H:i', (int)$r['feedback_time']) : '',
            );
        }
        return array('items' => $items);
    }

    /* 提交反馈 */
    $type = isset($_POST['type']) ? trim((string)$_POST['type']) : 'other';
    if (!in_array($type, dd_fb_types(), true)) {
        $type = 'other';
    }

    $content = isset($_POST['content']) ? trim((string)$_POST['content']) : '';
    $content = strip_tags($content);
    $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $content);
    if (mb_strlen($content, 'UTF-8') < 5) {
        dd_fail(400, '请至少描述 5 个字，方便我们定位问题');
    }
    if (mb_strlen($content, 'UTF-8') > 500) {
        $content = mb_substr($content, 0, 500, 'UTF-8');
    }

    $contact = isset($_POST['contact']) ? trim(strip_tags((string)$_POST['contact'])) : '';
    if (mb_strlen($contact, 'UTF-8') > 60) {
        $contact = mb_substr($contact, 0, 60, 'UTF-8');
    }
    $vodid   = isset($_POST['vodid']) ? (int)$_POST['vodid'] : 0;
    $vodname = isset($_POST['vodname']) ? trim(strip_tags((string)$_POST['vodname'])) : '';
    if (mb_strlen($vodname, 'UTF-8') > 100) {
        $vodname = mb_substr($vodname, 0, 100, 'UTF-8');
    }
    $ep  = isset($_POST['ep']) ? trim(strip_tags((string)$_POST['ep'])) : '';
    if (mb_strlen($ep, 'UTF-8') > 60) {
        $ep = mb_substr($ep, 0, 60, 'UTF-8');
    }
    $url = isset($_POST['url']) ? trim((string)$_POST['url']) : '';
    if (mb_strlen($url, 'UTF-8') > 255) {
        $url = mb_substr($url, 0, 255, 'UTF-8');
    }
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string)$_SERVER['HTTP_USER_AGENT'] : '';
    if (mb_strlen($ua, 'UTF-8') > 255) {
        $ua = mb_substr($ua, 0, 255, 'UTF-8');
    }
    $ip    = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '0.0.0.0';
    $ipint = (int)ip2long($ip);

    /* 频率限制：同 IP 60 秒内最多 3 条 */
    $cnt = (int)dd_val($cfg, 'SELECT COUNT(*) FROM mac_feedback WHERE feedback_ip=? AND feedback_time>?',
        array($ipint, time() - 60));
    if ($cnt >= 3) {
        dd_fail(429, '提交太频繁，请稍后再试');
    }

    $u     = dd_auth($cfg);
    $uid   = $u ? (int)$u['user_id'] : 0;
    $uname = '';
    if ($u) {
        $uname = (string)$u['user_nick_name'] !== '' ? (string)$u['user_nick_name'] : (string)$u['user_name'];
    }

    $ok = dd_exec($cfg,
        'INSERT INTO mac_feedback (feedback_type,feedback_content,feedback_contact,feedback_vod_id,'
        . 'feedback_vod_name,feedback_ep,feedback_url,feedback_ua,feedback_ip,feedback_user_id,'
        . 'feedback_user_name,feedback_status,feedback_reply,feedback_time)'
        . " VALUES (?,?,?,?,?,?,?,?,?,?,?,0,'',?)",
        array($type, $content, $contact, $vodid, $vodname, $ep, $url, $ua, $ipint, $uid, $uname, time()));

    if (!$ok) {
        dd_fail(500, '提交失败，请稍后再试');
    }
    return array('saved' => true, 'id' => (int)dd_val($cfg, 'SELECT LAST_INSERT_ID()'));
}

/**
 * 播放计数（真实站内点播量）。
 * 写独立 InnoDB 表 mac_vod_hit，不碰 MyISAM 的 mac_vod（避免表级写锁拖慢搜索）；
 * 由 sync_vod_hits.py 每小时把 cnt-synced 的差额回写进 mac_vod.vod_hits。
 */
function dd_ep_hit($cfg)
{
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) {
        dd_fail(400, 'id required');
    }

    // 同 IP + 同片 30 分钟只计一次（防连点/刷新虚增）
    $ip = '';
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($parts[0]);
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = (string)$_SERVER['REMOTE_ADDR'];
    }
    $kk = 'hit_' . md5($ip . '|' . $id);
    if (dd_cache_get($cfg, $kk)) {
        return array('ok' => 1, 'dup' => 1);
    }
    dd_cache_set($cfg, $kk, 1, 1800);

    dd_exec($cfg,
        'INSERT INTO mac_vod_hit (vod_id, cnt, synced, last_ts) VALUES (?, 1, 0, ?)
         ON DUPLICATE KEY UPDATE cnt = cnt + 1, last_ts = VALUES(last_ts)',
        array($id, time()));

    return array('ok' => 1, 'dup' => 0);
}

/* ---------------- APP 版本清单（读站点根 ddapp_version.json） ---------------- */

function dd_ep_version($cfg)
{
    $file = dirname(__DIR__) . '/ddapp_version.json';
    $d = array();
    if (is_file($file)) {
        $raw = @file_get_contents($file);
        $j = json_decode((string)$raw, true);
        if (is_array($j)) {
            $d = $j;
        }
    }
    $url = isset($d['url']) ? trim((string)$d['url']) : '';
    $size = isset($d['size']) ? (int)$d['size'] : 0;

    /* 安装包可用性：同站地址走本地文件校验，外链只能信任清单里写了 size */
    $avail = 0;
    if ($url !== '') {
        $root = dirname(__DIR__);
        $path = parse_url($url, PHP_URL_PATH);
        $host = parse_url($url, PHP_URL_HOST);
        $self = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
        $isSelf = ($path && (!$host || strcasecmp($host, $self) === 0));
        if ($isSelf) {
            $local = $root . '/' . ltrim($path, '/');
            if (is_file($local)) {
                $avail = 1;
                if ($size <= 0) {
                    $size = (int)@filesize($local);
                }
            }
        } else {
            $avail = $size > 0 ? 1 : 0;
        }
    }

    return array(
        'versionCode' => isset($d['versionCode']) ? (int)$d['versionCode'] : 0,
        'versionName' => isset($d['versionName']) ? (string)$d['versionName'] : '',
        'url'         => $avail ? $url : '',
        'available'   => $avail,
        'changelog'   => isset($d['changelog']) ? (string)$d['changelog'] : '',
        'force'       => !empty($d['force']),
        'minCode'     => isset($d['minCode']) ? (int)$d['minCode'] : 0,
        'size'        => $size,
        'md5'         => isset($d['md5']) ? (string)$d['md5'] : '',
    );
}

/* ---------------- App 埋点（2.1.x 自建统计） ---------------- */

/**
 * POST /appapi/index.php?a=track
 * Body: JSON {"did":"设备号","ver":"2.1.x","model":"...","os":"Android 14",
 *             "events":[{"eid":"play_start","ts":1700000000,"p":{"from":"..."}}, ...]}
 * 匿名统计：不含账号/token/影片内容。落库 dd_app_event，表首次调用自动创建。
 * 运营后台按 ts 聚合出 DAU（distinct did）/ 播放量 / 事件漏斗。
 */
function dd_ep_track($cfg)
{
    if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
        dd_fail(405, 'post only');
    }
    $raw  = file_get_contents('php://input');
    $root = json_decode($raw, true);
    if (!is_array($root) || !isset($root['events']) || !is_array($root['events'])) {
        dd_fail(400, 'bad body');
    }
    if (count($root['events']) > 100) {
        dd_fail(400, 'too many events');
    }

    $did   = preg_replace('/[^A-Za-z0-9\-]/', '', substr((string)(isset($root['did']) ? $root['did'] : ''), 0, 64));
    $ver   = trim(substr((string)(isset($root['ver']) ? $root['ver'] : ''), 0, 32));
    $model = trim(substr((string)(isset($root['model']) ? $root['model'] : ''), 0, 64));
    $osv   = trim(substr((string)(isset($root['os']) ? $root['os'] : ''), 0, 32));
    $ip    = dd_client_ip();
    $now   = time();

    $pdo = dd_db($cfg);
    // 幂等建表（首次调用自动创建；按 ts/eid/did 聚合友好）
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS dd_app_event (' .
        ' id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,' .
        ' ts INT UNSIGNED NOT NULL,' .
        ' eid VARCHAR(32) NOT NULL,' .
        ' did VARCHAR(64) NOT NULL DEFAULT "",' .
        ' ver VARCHAR(32) NOT NULL DEFAULT "",' .
        ' model VARCHAR(64) NOT NULL DEFAULT "",' .
        ' os VARCHAR(32) NOT NULL DEFAULT "",' .
        ' ip VARCHAR(45) NOT NULL DEFAULT "",' .
        ' p VARCHAR(255) NOT NULL DEFAULT "",' .
        ' KEY idx_ts (ts), KEY idx_eid (eid), KEY idx_did (did)' .
        ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $st  = $pdo->prepare(
        'INSERT INTO dd_app_event (ts, eid, did, ver, model, os, ip, p) VALUES (?,?,?,?,?,?,?,?)'
    );
    $n = 0;
    foreach ($root['events'] as $e) {
        if (!is_array($e)) {
            continue;
        }
        $eid = preg_replace('/[^a-z0-9_]/', '', strtolower((string)(isset($e['eid']) ? $e['eid'] : '')));
        if ($eid === '' || strlen($eid) > 32) {
            continue;
        }
        $ts = (int)(isset($e['ts']) ? $e['ts'] : 0);
        if ($ts <= 0 || $ts > $now + 86400) {
            $ts = $now;
        }
        $p = '';
        if (isset($e['p']) && is_array($e['p'])) {
            $p = json_encode($e['p'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($p === false) {
                $p = '';
            }
            if (strlen($p) > 255) {
                $p = substr($p, 0, 255);
            }
        }
        $st->execute(array($ts, $eid, $did, $ver, $model, $osv, $ip, $p));
        $n++;
    }
    return array('saved' => $n);
}

/* ---------------- 客户端真实 IP ---------------- */
/** PHP-FPM 在容器内，REMOTE_ADDR 只是网关内网地址；nginx 会把公网 IP 放在 X-Real-IP。 */
function dd_client_ip()
{
    $keys = array('HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
    foreach ($keys as $k) {
        if (empty($_SERVER[$k])) { continue; }
        $v = (string)$_SERVER[$k];
        if ($k === 'HTTP_X_FORWARDED_FOR') {
            $parts = explode(',', $v);
            $v = trim((string)$parts[0]);
        }
        $v = trim($v);
        if ($v !== '' && filter_var($v, FILTER_VALIDATE_IP)) { return $v; }
    }
    return '';
}

/* ---------------- IP → 地区（在线查询 + 缓存 + 降级） ---------------- */
/** 只返回省/市，不下发原始 IP；查询失败不拖垮报表主流程。 */
function dd_track_region($cfg, $ip)
{
    $unknown = array('pro' => '未知', 'city' => '', 'src' => 'none');
    $ip = trim((string)$ip);
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        return $unknown;
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return array('pro' => '内网', 'city' => '', 'src' => 'private');
    }
    $key = 'ipreg_v1_' . $ip;
    $hit = dd_cache_get($cfg, $key);
    if (is_array($hit) && isset($hit['pro'])) {
        return $hit;
    }
    $url = 'https://whois.pconline.com.cn/ipJson.jsp?ip=' . rawurlencode($ip) . '&json=true';
    $raw = false;
    if (function_exists('curl_init')) {
        $ch = @curl_init($url);
        if ($ch) {
            @curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 2, CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0,
            ));
            $raw = @curl_exec($ch);
            @curl_close($ch);
        }
    }
    if (!is_string($raw) || $raw === '') {
        $ctx = stream_context_create(array('https' => array(
            'timeout' => 2, 'verify_peer' => false, 'verify_peer_name' => false,
        )));
        $raw = @file_get_contents($url, false, $ctx);
    }
    $out = $unknown;
    if (is_string($raw) && $raw !== '') {
        $j = json_decode($raw, true);
        if (!is_array($j) && function_exists('iconv')) {
            $conv = @iconv('GBK', 'UTF-8//IGNORE', $raw);
            if (is_string($conv) && $conv !== '') {
                $j = json_decode($conv, true);
            }
        }
        if (is_array($j)) {
            $pro  = trim((string)(isset($j['pro']) ? $j['pro'] : ''));
            $city = trim((string)(isset($j['city']) ? $j['city'] : ''));
            $out = $pro !== ''
                ? array('pro' => $pro, 'city' => $city, 'src' => 'pconline')
                : array('pro' => '海外', 'city' => '', 'src' => 'overseas');
        }
    }
    // 失败只短缓存 1 小时，恢复后能自动补上；成功缓存 30 天
    dd_cache_set($cfg, $key, $out, $out['pro'] === '未知' ? 3600 : 30 * 86400);
    return $out;
}

/* ---------------- App 埋点报表（只读，供运营后台拉取） ---------------- */

// 密钥定义已挪到文件顶部（路由 dd_ok 会 exit，文件尾 define 来不及执行）

/**
 * GET /appapi/index.php?a=track_stats&key=<密钥>&days=7|14[&from=<ts>&to=<ts>]
 * 只 SELECT 不写库；表未建时返回 {empty:1}。
 * 返回：summary / today / trend(连续补 0) / versions / models / recent(20)
 * 新增：devices(机型+版本+地区+启动次数) / regions / meta
 * 兼容：原有 6 个字段一个不少，未传新参数时口径与旧版一致。
 */
function dd_ep_track_stats($cfg)
{
    if (!isset($_GET['key']) || !hash_equals(DD_TRACK_STATS_KEY, (string)$_GET['key'])) {
        dd_fail(403, 'forbidden');
    }
    $exists = (int)dd_val($cfg,
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='dd_app_event'");
    if ($exists === 0) {
        return array('empty' => 1);
    }

    /* 时间范围：默认近 7 日指标 / 近 14 日趋势；days=14 切 14 日；from+to 为自定义（Unix 秒）。 */
    $day0 = strtotime(date('Y-m-d'));
    $days = (int)(isset($_GET['days']) ? $_GET['days'] : 7);
    if ($days !== 14) { $days = 7; }
    $to = (int)(isset($_GET['to']) ? $_GET['to'] : 0);
    if ($to <= 0 || $to > time() + 86400) { $to = time(); }
    $from = (int)(isset($_GET['from']) ? $_GET['from'] : 0);
    $custom = ($from > 0 && $from < $to);
    $w7        = $custom ? $from : $day0 - ($days - 1) * 86400;
    $trendFrom = $custom ? $from : $day0 - 13 * 86400;

    $sum = dd_one($cfg,
        "SELECT
            COUNT(DISTINCT CASE WHEN eid='app_launch' AND ts BETWEEN {$w7} AND {$to} THEN did END) AS dau7,
            SUM(eid='app_launch' AND ts BETWEEN {$w7} AND {$to}) AS launches7,
            SUM(eid='play_start' AND ts BETWEEN {$w7} AND {$to}) AS play7,
            SUM(eid='play_fail' AND ts BETWEEN {$w7} AND {$to}) AS playfail7,
            SUM(eid='cast_success' AND ts BETWEEN {$w7} AND {$to}) AS castok7,
            SUM(eid='cast_fail' AND ts BETWEEN {$w7} AND {$to}) AS castfail7,
            SUM(eid='search' AND ts BETWEEN {$w7} AND {$to}) AS search7,
            SUM(eid='line_switch' AND ts BETWEEN {$w7} AND {$to}) AS linesw7
         FROM dd_app_event");
    $today = dd_one($cfg,
        "SELECT
            COUNT(DISTINCT CASE WHEN eid='app_launch' THEN did END) AS dau,
            SUM(eid='app_launch') AS launches
         FROM dd_app_event WHERE ts >= {$day0}");
    $sum = array_map('intval', is_array($sum) ? $sum : array());
    $today = array_map('intval', is_array($today) ? $today : array());

    $trend = dd_all($cfg,
        "SELECT FROM_UNIXTIME(ts, '%Y-%m-%d') AS d,
            COUNT(DISTINCT CASE WHEN eid='app_launch' THEN did END) AS dau,
            SUM(eid='app_launch') AS launches,
            SUM(eid='play_start') AS plays,
            SUM(eid='cast_success') AS castok,
            SUM(eid='cast_fail') AS castfail
         FROM dd_app_event WHERE ts BETWEEN {$trendFrom} AND {$to}
         GROUP BY d ORDER BY d DESC");

    $versions = dd_all($cfg,
        "SELECT ver, COUNT(DISTINCT did) AS devs, COUNT(*) AS launches
         FROM dd_app_event WHERE eid='app_launch' AND ts BETWEEN {$w7} AND {$to}
         GROUP BY ver ORDER BY devs DESC LIMIT 10");

    $models = dd_all($cfg,
        "SELECT model, COUNT(DISTINCT did) AS devs, COUNT(*) AS launches
         FROM dd_app_event WHERE eid='app_launch' AND ts BETWEEN {$w7} AND {$to}
         GROUP BY model ORDER BY launches DESC LIMIT 20");

    $recent = dd_all($cfg,
        "SELECT FROM_UNIXTIME(ts) AS t, eid, ver, model, p
         FROM dd_app_event ORDER BY id DESC LIMIT 20");

    /* 趋势补齐：缺失日期按 0 展示，保证 X 轴连续（倒序，与原接口一致）。
       以 MySQL 返回的最新日期为基准推算，避开 PHP / MySQL 时区差异导致的错位。 */
    $trendMap = array();
    foreach ($trend as $r) { $trendMap[(string)$r['d']] = $r; }
    $baseD  = $trend ? (string)$trend[0]['d'] : date('Y-m-d', $to);
    $baseTs = (int)strtotime($baseD . ' 00:00:00');
    $span   = $custom ? (int)ceil(($to - $from) / 86400) : 14;
    if ($span < 1) { $span = 1; }
    if ($span > 60) { $span = 60; }
    $trendFull = array();
    for ($i = 0; $i < $span; $i++) {
        $d = date('Y-m-d', $baseTs - $i * 86400);
        $trendFull[] = isset($trendMap[$d]) ? $trendMap[$d] : array(
            'd' => $d, 'dau' => 0, 'launches' => 0, 'plays' => 0, 'castok' => 0, 'castfail' => 0,
        );
    }
    $trend = $trendFull;

    /* 设备画像：按 did 聚合，取最近一条启动事件的机型/版本/IP；不下发原始 IP 与设备号。 */
    $devices = dd_all($cfg,
        "SELECT did,
            SUBSTRING_INDEX(GROUP_CONCAT(model ORDER BY ts DESC, id DESC SEPARATOR '|'), '|', 1) AS model,
            SUBSTRING_INDEX(GROUP_CONCAT(ver ORDER BY ts DESC, id DESC SEPARATOR '|'), '|', 1) AS ver,
            SUBSTRING_INDEX(GROUP_CONCAT(ip ORDER BY ts DESC, id DESC SEPARATOR '|'), '|', 1) AS ip,
            COUNT(*) AS launches, MAX(ts) AS last_ts
         FROM dd_app_event
         WHERE eid='app_launch' AND ts BETWEEN {$w7} AND {$to}
         GROUP BY did ORDER BY launches DESC, last_ts DESC LIMIT 100");

    $ipMap = array();
    $budget = microtime(true) + 3.0;   // 在线解析总预算 3 秒，超时降级，不拖慢报表
    foreach ($devices as $i => $d) {
        $ip = (string)$d['ip'];
        if (!isset($ipMap[$ip])) {
            $ipMap[$ip] = microtime(true) < $budget
                ? dd_track_region($cfg, $ip)
                : array('pro' => '未知', 'city' => '', 'src' => 'budget');
        }
        $devices[$i]['model']    = (string)$d['model'];
        $devices[$i]['ver']      = (string)$d['ver'];
        $devices[$i]['region']   = $ipMap[$ip]['pro'];
        $devices[$i]['city']     = $ipMap[$ip]['city'];
        $devices[$i]['last_at']  = date('Y-m-d H:i', (int)$d['last_ts']);
        $devices[$i]['launches'] = (int)$d['launches'];
        unset($devices[$i]['ip'], $devices[$i]['did'], $devices[$i]['last_ts']);
    }

    /* 地区聚合：省份 × 设备数 × 启动次数。 */
    $regionMap = array();
    foreach ($devices as $d) {
        $k = (string)$d['region'];
        if (!isset($regionMap[$k])) {
            $regionMap[$k] = array('region' => $k, 'devs' => 0, 'launches' => 0);
        }
        $regionMap[$k]['devs']++;
        $regionMap[$k]['launches'] += (int)$d['launches'];
    }
    $regions = array_values($regionMap);
    usort($regions, function ($a, $b) {
        if ((int)$a['launches'] === (int)$b['launches']) {
            return strcmp($a['region'], $b['region']);
        }
        return (int)$b['launches'] - (int)$a['launches'];
    });

    return array(
        'summary'  => $sum,
        'today'    => $today,
        'trend'    => $trend,
        'versions' => $versions,
        'models'   => $models,
        'recent'   => $recent,
        'devices'  => $devices,
        'regions'  => $regions,
        'meta'     => array(
            'days'         => $days,
            'from'         => $w7,
            'to'           => $to,
            'trend_from'   => $trendFrom,
            'updated_at'   => time(),
            'region_src'   => 'pconline+cache',
        ),
    );
}

/* ---------------- App 站内通知 ----------------
 * 数据：appapi/data/ops_overrides.json 的 app_notice_* （运营后台「App 通知」写入）
 * 与网站弹窗（notice_* → notice.php）**完全解耦**：这里读不到、也改不了网站那条。
 * 不吃缓存：后台保存后 App 下次冷启动即拿到最新内容。
 * 类型只放行 info / danger（App 侧只有金色、红色两档）。
 */
function dd_ep_notice($cfg)
{
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    $ov = null;
    if (isset($cfg['ops']) && is_array($cfg['ops'])) {
        $ov = $cfg['ops'];
    } else {
        $f = __DIR__ . '/data/ops_overrides.json';
        if (!is_file($f)) {
            return null;
        }
        $raw = @file_get_contents($f);
        if ($raw === false || $raw === '') {
            return null;
        }
        $ov = json_decode($raw, true);
    }
    if (!is_array($ov)) {
        return null;
    }
    if (!isset($ov['app_notice_enabled']) || (string)$ov['app_notice_enabled'] !== '1') {
        return null;
    }

    $j = isset($ov['app_notice_json']) ? json_decode((string)$ov['app_notice_json'], true) : null;
    if (!is_array($j) || empty($j['id'])) {
        return null;
    }

    // 生效窗口
    $now = time();
    if (!empty($j['start'])) {
        $ts = strtotime((string)$j['start']);
        if ($ts && $ts > $now) {
            return null;
        }
    }
    if (!empty($j['end'])) {
        $ts = strtotime((string)$j['end']);
        if ($ts && $ts < $now) {
            return null;
        }
    }

    $type = isset($j['type']) ? (string)$j['type'] : 'info';
    if ($type !== 'danger') {
        $type = 'info';
    }

    // 链接只放行 http/https，防 javascript: 之类的注入
    $link = isset($j['link']) ? trim((string)$j['link']) : '';
    if ($link !== '' && !preg_match('#^https?://#i', $link)) {
        $link = '';
    }

    $delay = isset($j['delay_ms']) ? (int)$j['delay_ms'] : 1500;
    if ($delay < 0) {
        $delay = 0;
    }
    if ($delay > 60000) {
        $delay = 60000;
    }

    return array(
        'id'           => (string)$j['id'],
        'title'        => isset($j['title']) ? (string)$j['title'] : '',
        'body'         => isset($j['body']) ? (string)$j['body'] : '',
        'type'         => $type,
        'link'         => $link,
        'link_text'    => (isset($j['link_text']) && $j['link_text'] !== '') ? (string)$j['link_text'] : '查看详情',
        'delay_ms'     => $delay,
        'once_per_day' => !empty($j['once_per_day']) ? 1 : 0,
    );
}
