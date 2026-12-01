<?php
/** 已上传视频列表 + 磁盘剩余空间 */
require __DIR__ . '/config.php';
ensure_dirs();

$items = [];
$files = glob(FILES_DIR . '/*');
if ($files) {
    foreach ($files as $f) {
        if (!is_file($f)) { continue; }
        $items[] = [
            'name' => basename($f),
            'size' => filesize($f),
            'time' => filemtime($f),
            'url'  => 'files/' . rawurlencode(basename($f)),
        ];
    }
}
usort($items, function ($a, $b) { return $b['time'] <=> $a['time']; });

$free = @disk_free_space(FILES_DIR);
json_out([
    'ok'        => true,
    'items'     => $items,
    'disk_free' => ($free === false ? null : $free),
]);
