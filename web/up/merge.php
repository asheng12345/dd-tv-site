<?php
/** 合并分片：POST  uploadId, name, total, token */
require __DIR__ . '/config.php';
ensure_dirs();
check_token();

// 合并大文件可能耗时，放开执行时间（PHP-FPM 已设 max_execution_time=0，这里双保险）
@set_time_limit(0);
@ini_set('memory_limit', '256M');

$uploadId = safe_id($_POST['uploadId'] ?? '');
$name     = safe_name($_POST['name'] ?? '');
$total    = (int)($_POST['total'] ?? 0);

if ($uploadId === '' || $total <= 0) {
    json_out(['ok' => false, 'msg' => '参数错误']);
}

$dir = TMP_DIR . '/' . $uploadId;
if (!is_dir($dir)) {
    json_out(['ok' => false, 'msg' => '分片目录不存在（可能已合并或已过期）']);
}

// 校验分片齐全
for ($i = 0; $i < $total; $i++) {
    if (!is_file($dir . '/' . sprintf('%06d', $i))) {
        json_out(['ok' => false, 'msg' => '缺少第 ' . ($i + 1) . ' 片，无法合并']);
    }
}

// 重名处理
$out = FILES_DIR . '/' . $name;
if (file_exists($out)) {
    $pi   = pathinfo($name);
    $base = $pi['filename'];
    $ext  = $pi['extension'] ?? 'mp4';
    $name = $base . '_' . date('YmdHis') . '.' . $ext;
    $out  = FILES_DIR . '/' . $name;
}

// 磁盘空间检查（分片总大小 * 1.1 余量）
$need = 0;
for ($i = 0; $i < $total; $i++) { $need += filesize($dir . '/' . sprintf('%06d', $i)); }
$free = @disk_free_space(FILES_DIR);
if ($free !== false && $free < ($need + 100 * 1024 * 1024)) {
    json_out(['ok' => false, 'msg' => '服务器剩余空间不足（需要 ' . round($need / 1073741824, 2) . 'G）']);
}

$fp = @fopen($out, 'wb');
if (!$fp) {
    json_out(['ok' => false, 'msg' => '无法创建目标文件（权限或磁盘）']);
}

$ok = true;
for ($i = 0; $i < $total; $i++) {
    $cf = $dir . '/' . sprintf('%06d', $i);
    $in = @fopen($cf, 'rb');
    if (!$in) { $ok = false; break; }
    while (!feof($in)) {
        $buf = fread($in, 4 * 1024 * 1024); // 每次 4MB，内存安全
        if ($buf === false) { $ok = false; break; }
        if ($buf === '') { break; }
        if (fwrite($fp, $buf) === false) { $ok = false; break; }
    }
    fclose($in);
    if (!$ok) { break; }
    @unlink($cf);
}
fclose($fp);

if (!$ok) {
    @unlink($out);
    json_out(['ok' => false, 'msg' => '合并过程中断（分片读取或写入失败）']);
}

// 清理空的分片目录
@rmdir($dir);

$size = filesize($out);
json_out([
    'ok'   => true,
    'name' => $name,
    'size' => $size,
    'url'  => 'files/' . rawurlencode($name),
]);
