<?php
/* 首页板块：读取抓取的 xds 片单(home_sections.json)，按片名映射到本站
   - 命中本站同名 → 链接本站播放页
   - 去空格后再次尝试命中 → 链接本站播放页
   - 仍未命中 → 链接站内搜索页（绝不跳转到站外 xds 原播放页，避免首页卡片外跳）
   海报/备注统一用 xds 的（完整 URL，避免本站相对路径问题）

   2026-11-07：新增 fmt=html（HTTP）与 CLI 参数 html，输出与 duoduo.js 完全一致的
   板块 HTML，供首页服务端直出使用（消灭首屏 AJAX 等待）。JSON 行为保持不变。 */

$FMT = 'json';
if (PHP_SAPI === 'cli') {
    if (isset($argv[1])) { $FMT = strtolower(trim($argv[1])); }
} elseif (isset($_GET['fmt'])) {
    $FMT = strtolower(trim($_GET['fmt']));
}
$IS_HTML = ($FMT === 'html');

if (PHP_SAPI !== 'cli') {
    header($IS_HTML ? 'Content-Type: text/html; charset=utf-8' : 'Content-Type: application/json; charset=utf-8');
    header('Cache-Control: public, max-age=600');
}

$cache     = __DIR__ . '/home_xds_cache.json';
$cacheHtml = __DIR__ . '/home_xds_cache.html';
$srcMt     = @filemtime(__DIR__ . '/home_sections.json');
$now       = time();

$hitFile = $IS_HTML ? $cacheHtml : $cache;
if (is_file($hitFile) && ($now - @filemtime($hitFile) < 600) && @filemtime($hitFile) >= $srcMt) {
    readfile($hitFile);
    exit;
}

$file = __DIR__ . '/home_sections.json';
if (!is_file($file)) { echo $IS_HTML ? '' : '[]'; exit; }
$data = json_decode(file_get_contents($file), true);
if (!is_array($data)) { echo $IS_HTML ? '' : '[]'; exit; }

try {
    $pdo = new PDO('mysql:host=' . (getenv('DB_HOST') ?: 'db') . ';port=' . (getenv('DB_PORT') ?: '3306') . ';dbname=' . (getenv('DB_NAME') ?: 'maccms') . ';charset=utf8mb4', (getenv('DB_USER') ?: 'maccms'), (getenv('DB_PASSWORD') ?: ''), array(
        PDO::ATTR_TIMEOUT => 3,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));
} catch (Exception $e) { echo $IS_HTML ? '' : '[]'; exit; }

$st = $pdo->prepare("SELECT vod_id, vod_pic FROM mac_vod WHERE vod_status=1 AND vod_name=? ORDER BY vod_hits DESC LIMIT 1");
$st2 = $pdo->prepare("SELECT vod_id, vod_pic FROM mac_vod WHERE vod_status=1 AND REPLACE(vod_name,' ','') = ? ORDER BY vod_hits DESC LIMIT 1");

/* 海报本地化映射：外链 URL => 本站缩略图路径（由 sync_home_posters.php 生成） */
$pmap = array();
$pmapFile = __DIR__ . '/poster_map.json';
if (is_file($pmapFile)) {
    $tmpMap = json_decode(file_get_contents($pmapFile), true);
    if (is_array($tmpMap)) { $pmap = $tmpMap; }
}

function local_url($id) {
    return '/vod/play/id/' . (int)$id . '/sid/1/nid/1.html';
}
function search_url($name) {
    return '/index.php/vod/search.html?wd=' . urlencode($name);
}

/* 与 duoduo.js 的模板保持一致 */
function dd_render_sections_html($out) {
    $MORE = array(
        '热门推荐' => '/index.php/vod/show/order/time.html',
        '电影'     => '/index.php/vod/show/type/20.html',
        '剧集'     => '/index.php/vod/show/type/21.html',
        '动漫'     => '/index.php/vod/show/type/23.html',
        '综艺'     => '/index.php/vod/show/type/22.html',
    );
    $e = function ($s) {
        $s = htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
        return str_replace(array('{', '}'), array('&#123;', '&#125;'), $s);
    };
    $h = '';
    foreach ($out as $title => $arr) {
        if (!$arr) { continue; }
        $more = isset($MORE[$title]) ? $MORE[$title] : '/index.php/vod/show.html';
        $h .= '<div class="dd-sec"><div class="dd-sechead"><h2><i></i>' . $e($title) . '</h2>'
            . '<a class="dd-more" href="' . $more . '">更多 ›</a></div><div class="dd-grid">';
        foreach ($arr as $it) {
            $h .= '<a class="dd-card" href="' . $e($it['url']) . '" title="' . $e($it['name']) . '">'
                . '<div class="dd-poster"><img src="' . $e($it['poster']) . '" alt="' . $e($it['name']) . '" loading="lazy" />'
                . ($it['remarks'] !== '' ? '<div class="dd-st">' . $e($it['remarks']) . '</div>' : '')
                . '<div class="dd-play">▶</div></div>'
                . '<div class="dd-name">' . $e($it['name']) . '</div></a>';
        }
        $h .= '</div></div>';
    }
    return $h;
}

$out = array();
foreach ($data as $title => $items) {
    $arr = array();
    foreach ($items as $it) {
        $name = isset($it['name']) ? $it['name'] : '';
        if ($name === '') { continue; }
        $st->execute(array($name));
        $row = $st->fetch();
        if (!$row) {
            $st2->execute(array(preg_replace('/\s+/u', '', $name)));
            $row = $st2->fetch();
        }
        if ($row) {
            $url = local_url($row['vod_id']);
            $local = 1;
        } else {
            // 不在本站：指向站内搜索，绝不跳站外
            $url = search_url($name);
            $local = 0;
        }
        $poster = (!empty($row['vod_pic'])) ? $row['vod_pic'] : (isset($it['poster']) ? $it['poster'] : '');
        if ($poster !== '' && isset($pmap[$poster])) { $poster = $pmap[$poster]; }
        $arr[] = array(
            'name'    => $name,
            'poster'  => $poster,
            'remarks' => isset($it['remarks']) ? $it['remarks'] : '',
            'url'     => $url,
            'local'   => $local,
        );
    }
    $out[$title] = $arr;
}

if ($IS_HTML) {
    $html = dd_render_sections_html($out);
    @file_put_contents($cacheHtml, $html, LOCK_EX);
    echo $html;
} else {
    $json = json_encode($out, JSON_UNESCAPED_UNICODE);
    @file_put_contents($cache, $json, LOCK_EX);
    echo $json;
}
