<?php
/**
 * 看了么 · 网站通知弹窗数据接口
 *
 * 读 appapi/data/ops_overrides.json（M-2 运营后台写入），按启用开关 + 有效期
 * 过滤后输出 JSON。网站前端 dd_notice.js 消费。
 *
 * 硬约束：
 * - 不碰 maccms 主流程、不改 appapi（appapi 5 万行，改动风险高）。
 * - 无缓存：后台保存后 ≤3s 生效（Cache-Control: no-store）。
 * - 输出必须能被 http-equiv 之外的 fetch/XHR 直接读，故不加 BOM、不加多余空白。
 * - 站点根目录直放，nginx 需能直接执行 .php（与 danmaku.php 同级，已有先例）。
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');

/** overrides 文件路径：与 _ops/index.php 的 DD_OVERRIDES 常量保持一致 */
$OVERRIDES = __DIR__ . '/appapi/data/ops_overrides.json';

function notice_out(?array $data, int $code = 1): void {
    echo json_encode(
        ['code' => $code, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function notice_empty(): void {
    notice_out(null, 0);
}

// ── 1. 读 overrides ────────────────────────────────────────────────
if (!is_file($OVERRIDES)) notice_empty();
$raw = @file_get_contents($OVERRIDES);
if ($raw === false || $raw === '') notice_empty();
$ov = json_decode($raw, true);
if (!is_array($ov)) notice_empty();

// ── 2. 总开关 ──────────────────────────────────────────────────────
// 后台存 '0'/'1'；未配置时默认关闭（宁可不出，也别误弹）
$enabled = isset($ov['notice_enabled']) ? (string)$ov['notice_enabled'] : '0';
if ($enabled !== '1') notice_empty();

// ── 3. 内容 ────────────────────────────────────────────────────────
$n = $ov['notice_json'] ?? '';
if (is_string($n) && $n !== '') {
    $n = json_decode($n, true);
}
if (!is_array($n) || empty($n)) notice_empty();

$title = trim((string)($n['title'] ?? ''));
$body  = trim((string)($n['body']  ?? ''));
if ($title === '' && $body === '') notice_empty();

// ── 4. 有效期 ──────────────────────────────────────────────────────
$now = time();
$start = trim((string)($n['start'] ?? ''));
$end   = trim((string)($n['end']   ?? ''));
if ($start !== '') {
    $ts = strtotime($start);
    if ($ts !== false && $now < $ts) notice_empty();   // 还没到生效时间
}
if ($end !== '') {
    $ts = strtotime($end);
    if ($ts !== false && $now > $ts) notice_empty();   // 已过期
}

// ── 5. 组装 ────────────────────────────────────────────────────────
$type = (string)($n['type'] ?? 'info');
if (!in_array($type, ['info', 'warn', 'danger'], true)) $type = 'info';

$id = trim((string)($n['id'] ?? ''));
if ($id === '') $id = 'notice_' . date('Ymd');

$delay = (int)($n['delay_ms'] ?? 1500);
if ($delay < 0)    $delay = 0;
if ($delay > 60000) $delay = 60000;   // 上限 60s，防止误填把弹窗推到天荒地老

$link = trim((string)($n['link'] ?? ''));
// 只允许 http/https，避免 javascript: 之类的 XSS
if ($link !== '' && !preg_match('#^https?://#i', $link)) $link = '';

notice_out([
    'id'            => $id,
    'title'         => $title,
    'body'          => $body,
    'type'          => $type,
    'link'          => $link,
    'link_text'     => trim((string)($n['link_text'] ?? '')) ?: '查看详情',
    'delay_ms'      => $delay,
    'once_per_day'  => !empty($n['once_per_day']) ? 1 : 0,
]);
