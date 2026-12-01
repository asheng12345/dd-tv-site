<?php
/**
 * 解析接口代理：调用天狼解析（aa.ilaien.com），返回 JSON 并补 CORS 头
 * 用法：/jqproxy.php?u=<urlencoded 视频地址>
 */
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$u = isset($_GET['u']) ? trim($_GET['u']) : '';
if ($u === '' || !preg_match('#^https?://#i', $u)) {
    echo json_encode(array('code' => 404, 'msg' => '缺少URL', 'url' => ''));
    exit;
}

$key = 'ByABulw65ks3s4KeCn';
$api = 'https://aa.ilaien.com/api/?key=' . $key . '&url=' . urlencode($u);

$ch = curl_init();
curl_setopt_array($ch, array(
    CURLOPT_URL => $api,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT => 40,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_USERAGENT => isset($_SERVER['HTTP_USER_AGENT']) && $_SERVER['HTTP_USER_AGENT'] !== '' ? $_SERVER['HTTP_USER_AGENT'] : 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
));
$body = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($body === false) {
    echo json_encode(array('code' => 500, 'msg' => '解析失败: ' . $err, 'url' => ''));
    exit;
}
echo $body;
