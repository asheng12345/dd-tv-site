<?php
namespace app\admin\controller;

/**
 * 网站公告（maccms 原生后台）
 *
 * 发布位置：/admin_a.php/announce/index，菜单由 admin/common/auth.php 注入。
 * 数据落点：appapi/data/ops_overrides.json 的 notice_enabled + notice_json，
 *           由站点根 /notice.php 消费，前端 dd_notice.js 在首页渲染居中弹窗。
 *
 * 硬约束：
 * - 复用现有 notice_* 键，不改 notice.php / dd_notice.css / foot.html / nginx。
 * - 写 JSON 必须 flock + 读全量改 2 键 + 原 inode 覆写，不得整文件覆盖丢失其它键。
 * - admin 模块视图必须显式指向 view_new/，否则白屏（照 Notify.php:190）。
 */
class Announce extends Base
{
    private $cfgFile;

    public function __construct()
    {
        parent::__construct();
        $this->view->config('view_path', APP_PATH . 'admin/view_new/');
        $this->cfgFile = ROOT_PATH . 'appapi/data/ops_overrides.json';
    }

    /** 表单页：回填当前 notice_* */
    public function index()
    {
        $cfg = $this->readCfg();
        $n = isset($cfg['notice_json']) ? $cfg['notice_json'] : '';
        if (is_string($n) && $n !== '') {
            $n = json_decode($n, true);
        }
        if (!is_array($n)) {
            $n = array();
        }
        $this->assign('enabled', isset($cfg['notice_enabled']) ? (string)$cfg['notice_enabled'] : '0');
        $this->assign('n', $n);
        $this->assign('title', '网站公告');
        return $this->fetch('announce/index');
    }

    /** 保存：校验 → 组装 notice_json → 原子写 ops_overrides.json */
    public function save()
    {
        $p = input('post.');
        $enabled = (isset($p['enabled']) && (string)$p['enabled'] === '1') ? '1' : '0';

        $id = isset($p['id']) ? trim((string)$p['id']) : '';
        if ($id === '') {
            $id = 'notice_' . date('Ymd');
        }

        $title = isset($p['title']) ? trim((string)$p['title']) : '';
        $body  = isset($p['body'])  ? trim((string)$p['body'])  : '';
        if (function_exists('mac_filter_xss')) {
            $title = mac_filter_xss($title);
            $body  = mac_filter_xss($body);
        }
        $title = strip_tags($title);
        $body  = strip_tags($body);
        if ($title === '' && $body === '') {
            return $this->error('标题和正文不能同时为空');
        }

        $type = isset($p['type']) ? (string)$p['type'] : 'info';
        if (!in_array($type, array('info', 'warn', 'danger'), true)) {
            $type = 'info';
        }

        $link = isset($p['link']) ? trim((string)$p['link']) : '';
        if ($link !== '' && !preg_match('#^https?://#i', $link)) {
            return $this->error('跳转链接必须以 http:// 或 https:// 开头');
        }
        $linkText = isset($p['link_text']) ? trim((string)$p['link_text']) : '';
        if ($linkText === '') {
            $linkText = '查看详情';
        }

        $start = isset($p['start']) ? trim((string)$p['start']) : '';
        $end   = isset($p['end'])   ? trim((string)$p['end'])   : '';
        if (($start !== '' && strtotime($start) === false) || ($end !== '' && strtotime($end) === false)) {
            return $this->error('生效时间格式不正确，请用 YYYY-MM-DD HH:mm:ss');
        }

        $delay = isset($p['delay_ms']) ? (int)$p['delay_ms'] : 1500;
        if ($delay < 0) {
            $delay = 0;
        }
        if ($delay > 60000) {
            $delay = 60000;
        }
        $once = (isset($p['once_per_day']) && (string)$p['once_per_day'] === '1') ? 1 : 0;

        $json = array(
            'id'           => $id,
            'title'        => $title,
            'body'         => $body,
            'type'         => $type,
            'link'         => $link,
            'link_text'    => $linkText,
            'start'        => $start,
            'end'          => $end,
            'delay_ms'     => $delay,
            'once_per_day' => $once,
        );

        if (!$this->writeCfg($enabled, $json)) {
            return $this->error('写入 ops_overrides.json 失败，请检查文件权限或内容格式');
        }
        return $this->success('保存成功', url('announce/index'));
    }

    /** 仅供 index 回填：读全量配置 */
    private function readCfg()
    {
        if (!is_file($this->cfgFile)) {
            return array();
        }
        $raw = @file_get_contents($this->cfgFile);
        if ($raw === false || $raw === '') {
            return array();
        }
        $a = json_decode($raw, true);
        return is_array($a) ? $a : array();
    }

    /**
     * flock(LOCK_EX) 锁住原 inode → 读全量 → 只改 2 键 → 截断覆写。
     * 不 rename：保持文件属主/权限不变，且让其它写者锁到同一个 inode。
     * 解析失败一律拒绝写入，避免把其它键清空。
     */
    private function writeCfg($enabled, $json)
    {
        $fp = @fopen($this->cfgFile, 'c+');
        if (!$fp) {
            return false;
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            return false;
        }

        rewind($fp);
        $raw = stream_get_contents($fp);
        $cfg = json_decode($raw, true);
        if (!is_array($cfg)) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        $cfg['notice_enabled'] = $enabled;
        $cfg['notice_json'] = json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cfg['updated_at'] = time();

        $out = json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($out === false) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        rewind($fp);
        if (!ftruncate($fp, 0)) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }
        $len = fwrite($fp, $out);
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        return ($len !== false && $len === strlen($out));
    }
}
