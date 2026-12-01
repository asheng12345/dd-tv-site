<?php
/**
 * 全线路今日更新 · 调度状态页（只读）
 * 访问： http://<your-domain>/collect_status.php?k=<TOKEN>
 * 说明： 本页只做 SELECT 与日志文件读取，不改写任何数据。
 */
define('TOKEN', getenv('DD_STAT_TOKEN') ?: 'tvstat_change_me');
$k = isset($_GET['k']) ? (string)$_GET['k'] : '';
if ($k !== TOKEN) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('forbidden');
}

// 动态读取框架数据库配置（不硬编码密码），使用 PDO（与 maccms 一致）
$dbconf = require __DIR__ . '/application/database.php';
$dsn = 'mysql:host=' . $dbconf['hostname'] . ';port=' . (int)($dbconf['hostport'] ?: 3306) .
       ';dbname=' . $dbconf['database'] . ';charset=utf8mb4';
try {
    $pdo = new PDO($dsn, $dbconf['username'], $dbconf['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
    ]);
} catch (Exception $ex) {
    http_response_code(500);
    exit('DB connect error: ' . $ex->getMessage());
}

$BJ = 28800; // UTC+8
function bj($epoch) {
    global $BJ;
    if (!$epoch) return '-';
    return date('Y-m-d H:i:s', (int)$epoch + $BJ);
}

// 8 个资源源 -> 各自采集日志表
$sources = [
    ['lz 蓝奏',       'mac_today_log_lz'],
    ['yaya 鸭鸭',     'mac_today_log_yaya'],
    ['bdzy 百度云',   'mac_today_log_bdzy'],
    ['360zy',         'mac_today_log_360zy'],
    ['ffzy 非凡',     'mac_today_log_ffzy'],
    ['yyzy YY资源',   'mac_yyzy_log'],
    ['dytt 电影天堂', 'mac_dytt_log'],
    ['modu 魔都云',   'mac_modu_log'],
];

function q1($pdo, $sql) {
    try {
        $r = $pdo->query($sql);
        $row = $r->fetch();
        return $row ? $row[0] : null;
    } catch (Exception $ex) {
        return null;
    }
}

$rows = [];
foreach ($sources as [$label, $tbl]) {
    $total = q1($pdo, "SELECT COUNT(*) FROM `$tbl`");
    if ($total === null) { $rows[] = [$label, $tbl, '表不存在', '-', '-', '?']; continue; }
    $last = q1($pdo, "SELECT MAX(add_time) FROM `$tbl`");
    $day  = q1($pdo, "SELECT COUNT(*) FROM `$tbl` WHERE add_time >= UNIX_TIMESTAMP(NOW()) - 86400");
    $status = ($last && (time() - $last) < 25 * 3600) ? '正常' : '较久';
    $rows[] = [$label, $tbl, $total, $day, bj($last), $status];
}

// 维护脚本最后运行（读 web 根里的标记文件，由 run_today_all.sh 每小时刷新）
$scripts = [
    ['全线路今日更新 (run_today_all.sh)', '_st_today.ts', '每整点 :20 统一采集当日更新'],
    ['全站线路刷新 (refresh_all_lines)',  '_st_refresh_lines_cron.ts', '每日 01:00 夜间补集'],
    ['BB蓝光补线 (add_bbblue)',          '_st_add_bbblue_cron.ts',   '每日 04:30'],
    ['官采补线 (add_guanci)',            '_st_add_guanci_cron.ts',   '每日 11:00'],
];
$WEB = '/var/www/html';
$script_rows = [];
foreach ($scripts as [$label, $file, $desc]) {
    $path = $WEB . '/' . $file;
    $mt = @file_get_contents($path);
    if ($mt !== false && ($mt = trim($mt)) !== '' && is_numeric($mt)) {
        $mt = (int)$mt;
        $status = (time() - $mt) < 26 * 3600 ? '正常' : '较久';
        $script_rows[] = [$label, $desc, bj($mt), '—', $status];
    } else {
        $script_rows[] = [$label, $desc, '无标记', '-', '?'];
    }
}

$now = bj(time());
function st_color($s) {
    if ($s === '正常') return '#1a7f37';
    if ($s === '较久') return '#bf8700';
    return '#cf222e';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>全线路今日更新 · 调度状态</title>
<style>
  body { font-family: -apple-system, "Microsoft YaHei", sans-serif; background:#f6f8fa; color:#24292f; margin:0; padding:24px; }
  h1 { font-size:20px; margin:0 0 4px; }
  .sub { color:#57606a; font-size:13px; margin-bottom:20px; }
  table { border-collapse:collapse; width:100%; background:#fff; border:1px solid #d0d7de; border-radius:8px; overflow:hidden; margin-bottom:24px; }
  th, td { padding:10px 14px; text-align:left; font-size:13px; border-bottom:1px solid #eaeef2; }
  th { background:#f0f3f6; font-weight:600; }
  tr:last-child td { border-bottom:none; }
  .tag { font-weight:600; }
  .card { background:#fff; border:1px solid #d0d7de; border-radius:8px; padding:16px 18px; margin-bottom:24px; font-size:13px; color:#57606a; line-height:1.7; }
  code { background:#eef1f4; padding:1px 6px; border-radius:4px; color:#cf222e; }
</style>
</head>
<body>
  <h1>全线路今日更新 · 调度状态</h1>
  <div class="sub">只读状态页 · 生成时间（北京）：<?php echo $now; ?></div>

  <div class="card">
    访问地址：<code>http://<?php echo htmlspecialchars($_SERVER['HTTP_HOST'] ?? 'localhost'); ?>/collect_status.php?k=<?php echo TOKEN; ?></code><br>
    「最近运行」为各源日志表最新写入时间（北京）；「近24h」为该表最近 24 小时新增映射条数；维护脚本取各自 cron 日志的最后修改时间。
  </div>

  <h3 style="font-size:15px;margin:0 0 10px;">资源源 · 当日更新采集</h3>
  <table>
    <thead>
      <tr><th>线路</th><th>日志表</th><th>映射总数</th><th>近24h写入</th><th>最近运行(北京)</th><th>状态</th></tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?php echo htmlspecialchars($r[0]); ?></td>
        <td><code><?php echo htmlspecialchars($r[1]); ?></code></td>
        <td><?php echo htmlspecialchars($r[2]); ?></td>
        <td><?php echo htmlspecialchars($r[3]); ?></td>
        <td><?php echo htmlspecialchars($r[4]); ?></td>
        <td class="tag" style="color:<?php echo st_color($r[5]); ?>"><?php echo htmlspecialchars($r[5]); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h3 style="font-size:15px;margin:0 0 10px;">维护脚本 · 最后运行</h3>
  <table>
    <thead>
      <tr><th>脚本</th><th>说明</th><th>最后运行(北京)</th><th>日志大小</th><th>状态</th></tr>
    </thead>
    <tbody>
      <?php foreach ($script_rows as $r): ?>
      <tr>
        <td><code><?php echo htmlspecialchars($r[0]); ?></code></td>
        <td><?php echo htmlspecialchars($r[1]); ?></td>
        <td><?php echo htmlspecialchars($r[2]); ?></td>
        <td><?php echo htmlspecialchars($r[3]); ?></td>
        <td class="tag" style="color:<?php echo st_color($r[4]); ?>"><?php echo htmlspecialchars($r[4]); ?></td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</body>
</html>
