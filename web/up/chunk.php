<?php
/** 接收单个分片：POST multipart  chunk, uploadId, index, total, token */
require __DIR__ . '/config.php';
ensure_dirs();
check_token();

if (!isset($_FILES['chunk'])) {
    json_out(['ok' => false, 'msg' => '没有收到分片数据']);
}

$uploadId = safe_id($_POST['uploadId'] ?? '');
$index    = (int)($_POST['index'] ?? -1);
$total    = (int)($_POST['total'] ?? 0);

if ($uploadId === '' || $index < 0 || $total <= 0) {
    json_out(['ok' => false, 'msg' => '参数错误']);
}
if ($index >= $total) {
    json_out(['ok' => false, 'msg' => '分片序号越界']);
}

$err = $_FILES['chunk']['error'];
if ($err !== UPLOAD_ERR_OK) {
    $map = [
        UPLOAD_ERR_INI_SIZE   => '分片超过 PHP upload_max_filesize',
        UPLOAD_ERR_FORM_SIZE  => '分片超过表单限制',
        UPLOAD_ERR_PARTIAL    => '分片只上传了一部分',
        UPLOAD_ERR_NO_FILE    => '没有文件',
        UPLOAD_ERR_NO_TMP_DIR => '缺少临时目录',
        UPLOAD_ERR_CANT_WRITE => '写入磁盘失败',
        UPLOAD_ERR_EXTENSION  => '被扩展中断',
    ];
    json_out(['ok' => false, 'msg' => '分片上传错误：' . ($map[$err] ?? ('code ' . $err))]);
}

$dir = TMP_DIR . '/' . $uploadId;
if (!is_dir($dir)) { @mkdir($dir, 0777, true); }

$dest = $dir . '/' . sprintf('%06d', $index);
if (!move_uploaded_file($_FILES['chunk']['tmp_name'], $dest)) {
    json_out(['ok' => false, 'msg' => '保存分片失败（磁盘满或权限不足）']);
}

json_out(['ok' => true, 'index' => $index]);
