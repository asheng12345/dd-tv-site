<?php
namespace app\admin\controller;

use think\Db;

/**
 * 采集运行情况（后台只读页）
 *
 * 数据来源全部在 web 根，PHP 容器可读：
 *   _dd_collect_last.json     最近一轮记录（run_collect_flag.sh → collect_run_record.py）
 *   _dd_collect_history.jsonl 历史轮次（≤300 行）
 *   _dd_run_collect.flag      排队标记（API 写入）
 *   _st_run_night_all_cron.ts 夜间任务时间戳（run_night_all.sh 写）
 *
 * 只读：不写任何文件、不触发采集。
 */
class CollectRun extends Base
{
    private $web;

    public function __construct()
    {
        parent::__construct();
        $this->view->config('view_path', APP_PATH . 'admin/view_new/');
        $this->web = ROOT_PATH;
    }

    public function index()
    {
        $flag = $this->web . '_dd_run_collect.flag';
        $last = $this->readJson($this->web . '_dd_collect_last.json');
        $hist = $this->readHist($this->web . '_dd_collect_history.jsonl');

        $now = time();
        $queued = is_file($flag) && ($now - (int)@filemtime($flag)) < 1800;
        $queuedAge = $queued ? ($now - (int)@filemtime($flag)) : 0;

        $lastTs = isset($last['ts']) ? (int)$last['ts'] : 0;
        if ($queued) {
            $state = '排队中';
            $stateColor = 'layui-bg-orange';
        } elseif ($lastTs && ($now - $lastTs) < 180) {
            $state = '刚执行完';
            $stateColor = 'layui-bg-green';
        } elseif ($lastTs) {
            $state = '空闲';
            $stateColor = 'layui-bg-blue';
        } else {
            $state = '无记录';
            $stateColor = 'layui-bg-gray';
        }

        // 今日累计（本地时间）
        $today = date('Y-m-d');
        $todayRuns = 0;
        foreach ($hist as $r) {
            if (isset($r['time']) && substr($r['time'], 0, 10) === $today) {
                $todayRuns++;
            }
        }
        if (!$todayRuns && $lastTs && substr(isset($last['time']) ? $last['time'] : '', 0, 10) === $today) {
            $todayRuns = 1;
        }

        // 「今日新增」直接以 DB 为准：后台手动采集 / 夜间任务入库的片子
        // 不在 flag 轮次里，按 history 求和会少算。注意 MySQL 会话时区是 UTC，
        // 不能用 CURDATE()，必须由 PHP 算出本地零点再传入。
        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $todayAdded = 0;
        $vodTotal = 0;
        try {
            $todayAdded = (int)Db::name('vod')->where('vod_time_add', '>=', $todayStart)->count();
            $vodTotal = (int)Db::name('vod')->count();
        } catch (\Exception $e) {
            $todayAdded = 0;
            $vodTotal = 0;
        }

        // 最近 10 轮（倒序）
        $rows = array();
        $slice = array_slice(array_reverse($hist), 0, 10);
        foreach ($slice as $r) {
            $s = isset($r['sources']) && is_array($r['sources']) ? $r['sources'] : array();
            $rows[] = array(
                'time'  => isset($r['time']) ? $r['time'] : '-',
                'added' => isset($r['added']) ? (int)$r['added'] : 0,
                'added_db' => isset($r['added_db']) ? (int)$r['added_db'] : 0,
                'sec'   => isset($r['sec']) ? (int)$r['sec'] : 0,
                'rc'    => isset($r['rc']) ? (int)$r['rc'] : 0,
                'src'   => $this->srcText($s),
            );
        }

        // 夜间任务时间
        $nightFile = $this->web . '_st_run_night_all_cron.ts';
        $nightTs = is_file($nightFile) ? (int)@file_get_contents($nightFile) : 0;

        $this->assign('state', $state);
        $this->assign('stateColor', $stateColor);
        $this->assign('queuedAge', $queuedAge);
        $this->assign('last', $last);
        $this->assign('lastTime', $lastTs ? date('Y-m-d H:i:s', $lastTs) : '—');
        $this->assign('lastAgo', $lastTs ? $this->ago($now - $lastTs) : '—');
        $this->assign('todayAdded', $todayAdded);
        $this->assign('todayRuns', $todayRuns);
        $this->assign('rows', $rows);
        // 日志尾部：过滤掉与「本轮四源新增」口径冲突的累计值/DB 差值行
        // （run_today_all.sh 打印的「本轮新增 N 部」含并发任务入库，不能和表内新增并列）
        $tail = isset($last['tail']) && is_array($last['tail']) ? $last['tail'] : array();
        $noise = array('=====', '--- [', '| 入库', '当前 mac_vod 体积', '断点:', '本轮新增', '本轮无新片入库');
        $keep = array();
        foreach ($tail as $l) {
            $l = trim((string)$l);
            if ($l === '') {
                continue;
            }
            foreach ($noise as $n) {
                if (strpos($l, $n) !== false) {
                    continue 2;
                }
            }
            $keep[] = $l;
        }
        $this->assign('tailText', implode("\n", $keep));
        $this->assign('nightTime', $nightTs ? date('Y-m-d H:i:s', $nightTs) : '—');
        $this->assign('nightAgo', $nightTs ? $this->ago($now - $nightTs) : '—');
        $this->assign('vodTotal', $vodTotal);
        $this->assign('title', '采集运行情况');
        return $this->fetch('collect_run/index');
    }

    /** 各源本轮增量。bfzy/xgzy/dytt 由 state 快照取差，360zy 与 tw 取日志单轮值。 */
    private function srcText($s)
    {
        $out = array();
        foreach (array('360zy', 'bfzy', 'xgzy', 'dytt', 'tw') as $k) {
            if (!isset($s[$k]) || !is_array($s[$k])) {
                $out[] = $k . ' —';
                continue;
            }
            $v = $s[$k];
            $seg = array();
            foreach (array('scan' => '扫描', 'in' => '入库', 'upd' => '更新',
                           'merge' => '并线', 'skip' => '跳过') as $key => $label) {
                if (isset($v[$key]) && (int)$v[$key] > 0) {
                    $seg[] = $label . (int)$v[$key];
                }
            }
            $out[] = $k . ' ' . ($seg ? implode(' ', $seg) : '无变化');
        }
        return implode(' ｜ ', $out);
    }

    private function ago($sec)
    {
        $sec = (int)$sec;
        if ($sec < 60) {
            return $sec . ' 秒前';
        }
        if ($sec < 3600) {
            return floor($sec / 60) . ' 分钟前';
        }
        if ($sec < 86400) {
            return floor($sec / 3600) . ' 小时前';
        }
        return floor($sec / 86400) . ' 天前';
    }

    private function readJson($path)
    {
        if (!is_file($path)) {
            return array();
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return array();
        }
        $a = json_decode($raw, true);
        return is_array($a) ? $a : array();
    }

    private function readHist($path)
    {
        if (!is_file($path)) {
            return array();
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return array();
        }
        $out = array();
        foreach (explode("\n", $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $a = json_decode($line, true);
            if (is_array($a)) {
                $out[] = $a;
            }
        }
        return $out;
    }
}
