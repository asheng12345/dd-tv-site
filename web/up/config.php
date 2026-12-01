<?php
/**
 * 视频上传站 · 公共配置
 * 改口令：把下面的 UPLOAD_TOKEN 改成你自己的（前端页面输入同样的口令才能上传）
 */
define('UPLOAD_TOKEN', 'up8899');

define('BASE_DIR',    __DIR__);
define('TMP_DIR',     BASE_DIR . '/tmp');     // 分片临时目录
define('FILES_DIR',   BASE_DIR . '/files');   // 成品视频目录（可通过网址访问）
define('MAX_FILE_BYTES', 10 * 1024 * 1024 * 1024); // 单文件上限 10G（兜底，真正受磁盘限制）

// 允许的视频扩展名（防止上传可执行文件）
function allowed_exts() {
    return ['mp4','mkv','mov','avi','flv','ts','m3u8','webm','m4v','wmv','mpg','mpeg','rmvb','3gp','ogv'];
}

function json_out($arr) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

function check_token() {
    $t = isset($_POST['token']) ? (string)$_POST['token'] : '';
    if (!hash_equals(UPLOAD_TOKEN, $t)) {
        json_out(['ok' => false, 'msg' => '上传口令错误']);
    }
}

function safe_id($s) {
    return preg_replace('/[^A-Za-z0-9_-]/', '', (string)$s);
}

/** 清洗文件名：去掉路径、控制字符，强制视频扩展名 */
function safe_name($n) {
    $n = (string)$n;
    $n = str_replace(['\\', '/', "\0"], '', $n);
    $n = preg_replace('/[\x00-\x1f]/', '', $n);
    $n = trim($n);
    if ($n === '' || $n === '.' || $n === '..') {
        $n = 'video_' . date('YmdHis') . '.mp4';
    }
    $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
    if (!in_array($ext, allowed_exts(), true)) {
        $n .= '.mp4';
    }
    // 限制长度
    if (function_exists('mb_substr')) {
        $base = pathinfo($n, PATHINFO_FILENAME);
        $e    = pathinfo($n, PATHINFO_EXTENSION);
        $n    = mb_substr($base, 0, 80) . '.' . $e;
    }
    return $n;
}

function ensure_dirs() {
    foreach ([TMP_DIR, FILES_DIR] as $d) {
        if (!is_dir($d)) { @mkdir($d, 0777, true); }
    }
}
