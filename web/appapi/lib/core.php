<?php
/**
 * appapi 公共库：输出、DB、缓存、线路裁剪
 * 目标环境 PHP 7.4 / PDO MySQL
 */

/* ---------------- 输出 ---------------- */

function dd_out($code, $msg, $data = null)
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('X-Content-Type-Options: nosniff');
    }
    $body = json_encode(
        array('code' => $code, 'msg' => $msg, 'data' => $data),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($body === false) {
        $body = '{"code":500,"msg":"json encode failed","data":null}';
    }
    echo $body;
    exit;
}

function dd_ok($data)
{
    dd_out(0, 'ok', $data);
}

function dd_fail($code, $msg)
{
    dd_out($code, $msg, null);
}

/* ---------------- DB ---------------- */

function dd_db($cfg)
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $db = $cfg['db'];
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'], (int)$db['port'], $db['name'], $db['charset']);
    try {
        $pdo = new PDO($dsn, $db['user'], $db['pass'], array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ));
    } catch (Exception $e) {
        dd_fail(500, 'db connect failed');
    }
    return $pdo;
}

function dd_all($cfg, $sql, $args = array())
{
    try {
        $st = dd_db($cfg)->prepare($sql);
        $st->execute($args);
        return $st->fetchAll();
    } catch (Exception $e) {
        return array();
    }
}

function dd_one($cfg, $sql, $args = array())
{
    $rows = dd_all($cfg, $sql, $args);
    return $rows ? $rows[0] : null;
}

function dd_val($cfg, $sql, $args = array())
{
    $row = dd_one($cfg, $sql, $args);
    if (!$row) {
        return 0;
    }
    $v = array_values($row);
    return $v[0];
}

function dd_exec($cfg, $sql, $args = array())
{
    try {
        $st = dd_db($cfg)->prepare($sql);
        $st->execute($args);
        return $st->rowCount();
    } catch (Exception $e) {
        return 0;
    }
}

/* ---------------- 缓存 ---------------- */

function dd_cache_path($cfg, $key)
{
    $dir = $cfg['cache_dir'];
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return $dir . '/' . md5($key) . '.cache';
}

function dd_cache_get($cfg, $key)
{
    $f = dd_cache_path($cfg, $key);
    if (!is_file($f)) {
        return null;
    }
    $raw = @file_get_contents($f);
    if ($raw === false) {
        return null;
    }
    $pack = @unserialize($raw);
    if (!is_array($pack) || !isset($pack['t'])) {
        return null;
    }
    if ($pack['t'] < time()) {
        @unlink($f);
        return null;
    }
    return $pack['v'];
}

function dd_cache_set($cfg, $key, $val, $ttl)
{
    $f = dd_cache_path($cfg, $key);
    $pack = array('t' => time() + (int)$ttl, 'v' => $val);
    @file_put_contents($f, serialize($pack), LOCK_EX);
}

/* ---------------- 线路 ---------------- */

/**
 * 读取 vodplayer.php，返回 status=1 的线路（按 config.line_order 排序）
 * 结构： [ 'dyttm3u8' => ['from'=>..,'show'=>..,'ps'=>'0','sort'=>797], ... ]
 */
function dd_players($cfg)
{
    $cached = dd_cache_get($cfg, 'players');
    if (is_array($cached) && $cached) {
        return $cached;
    }

    $players = array();
    $file = $cfg['vodplayer_file'];
    if (is_file($file)) {
        $arr = @include $file;
        if (is_array($arr)) {
            foreach ($arr as $p) {
                if (!is_array($p) || empty($p['from'])) {
                    continue;
                }
                if ((string)(isset($p['status']) ? $p['status'] : '0') !== '1') {
                    continue;
                }
                $from = (string)$p['from'];
                $players[$from] = array(
                    'from'  => $from,
                    'show'  => isset($p['show']) ? (string)$p['show'] : $from,
                    'ps'    => isset($p['ps']) ? (string)$p['ps'] : '0',
                    'sort'  => isset($p['sort']) ? (int)$p['sort'] : 0,
                    'parse' => isset($p['parse']) ? (string)$p['parse'] : '',
                );
            }
        }
    }

    // 2.1.9：线路顺序实时跟随网站 vodplayer.php 的 sort 降序。
    // 不再用 config.line_order 白名单，网站改 sort / 新增线路会自动出现在正确位置。
    uasort($players, function ($a, $b) {
        return (int)$b['sort'] <=> (int)$a['sort'];
    });

    // 2.1.15（App 端）：按 config.line_parse 覆盖线路 parse。
    // 青木/BB 蓝光走与自营线路相同的 xnuw 解析链：ExoPlayer 播不了裸中文分片，
    // stream.php 会 percent-encode（只中继清单，分片仍 CDN 直连）。
    // 覆盖发生在 vodplayer.php 之后 —— 网站解析换供应商时只改 xnuw.php 一处，App 自动跟随。
    if (!empty($cfg['line_parse']) && is_array($cfg['line_parse'])) {
        foreach ($cfg['line_parse'] as $lf => $lp) {
            if (isset($players[$lf]) && (string)$lp !== '') {
                $players[$lf]['parse'] = (string)$lp;
            }
        }
    }

    dd_cache_set($cfg, 'players', $players, $cfg['cache_ttl']['players']);
    return $players;
}

/**
 * 把 vod_play_from / vod_play_url 裁剪成只含启用线路，并按优先级重排。
 * 返回：[ ['from'=>'dyttm3u8','show'=>'电影天堂','ps'=>'0','episodes'=>[['n'=>1,'name'=>'第1集','url'=>'...'],...]], ... ]
 */
function dd_split_lines($cfg, $playFrom, $playUrl)
{
    $players = dd_players($cfg);
    if (!$players) {
        return array();
    }

    $froms = ($playFrom === '') ? array() : explode('$$$', $playFrom);
    $urls  = ($playUrl === '')  ? array() : explode('$$$', $playUrl);

    $found = array();
    foreach ($froms as $i => $f) {
        $f = trim($f);
        if ($f === '' || !isset($players[$f]) || isset($found[$f])) {
            continue;
        }
        $seg = isset($urls[$i]) ? trim($urls[$i]) : '';
        if ($seg === '') {
            continue;
        }

        $eps = array();
        $n = 0;
        foreach (explode('#', $seg) as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            $n++;
            $pos = strpos($item, '$');
            if ($pos === false) {
                $name = '第' . $n . '集';
                $url  = $item;
            } else {
                $name = trim(substr($item, 0, $pos));
                $url  = trim(substr($item, $pos + 1));
            }
            if ($url === '' || strpos($url, 'http') !== 0) {
                $n--;
                continue;
            }
            $eps[] = array('n' => $n, 'name' => $name, 'url' => $url);
        }
        if (!$eps) {
            continue;
        }
        $found[$f] = array(
            'from'     => $f,
            'show'     => $players[$f]['show'],
            'ps'       => $players[$f]['ps'],
            'parse'    => isset($players[$f]['parse']) ? $players[$f]['parse'] : '',
            'episodes' => $eps,
        );
    }

    // 按 players 的优先级顺序输出
    $out = array();
    foreach ($players as $f => $p) {
        if (isset($found[$f])) {
            $out[] = $found[$f];
        }
    }
    return $out;
}

/* ---------------- 影片字段 ---------------- */

function dd_vod_fields()
{
    return 'vod_id,vod_name,vod_pic,vod_pic_slide,vod_blurb,vod_remarks,vod_score,'
         . 'vod_year,vod_area,vod_lang,vod_class,vod_actor,vod_director,vod_time_add,'
         . 'vod_hits,vod_total,vod_isend,vod_serial,type_id,type_id_1,vod_duration,vod_tag';
}

/** 第三方图床海报 → 本站 img.php 代理（本站地址原样返回，避免自我代理） */
function dd_pic_proxy($pic, $cfg)
{
    if ($pic === '' || empty($cfg['img_proxy']['enable'])) {
        return $pic;
    }
    $host = strtolower((string)parse_url($pic, PHP_URL_HOST));
    if ($host === '') {
        return $pic;
    }
    $self = strtolower((string)parse_url((string)$cfg['site_url'], PHP_URL_HOST));
    if ($host === $self) {
        return $pic;
    }
    return rtrim($cfg['site_url'], '/') . $cfg['img_proxy']['path'] . '?u=' . rawurlencode($pic);
}

function dd_vod_item($r, $cfg)
{
    $pic = $r['vod_pic'] !== '' ? $r['vod_pic'] : (isset($r['vod_pic_slide']) ? $r['vod_pic_slide'] : '');
    if ($pic !== '' && strpos($pic, 'http') !== 0) {
        $pic = rtrim($cfg['site_url'], '/') . '/' . ltrim($pic, '/');
    }
    $pic = dd_pic_proxy($pic, $cfg);
    return array(
        'id'      => (int)$r['vod_id'],
        'name'    => (string)$r['vod_name'],
        'pic'     => $pic,
        'blurb'   => (string)$r['vod_blurb'],
        'remarks' => (string)$r['vod_remarks'],
        'score'   => (string)$r['vod_score'],
        'year'    => (string)$r['vod_year'],
        'area'    => (string)$r['vod_area'],
        'class'   => (string)$r['vod_class'],
        'actor'   => (string)$r['vod_actor'],
        'type_id' => (int)$r['type_id'],
    );
}
