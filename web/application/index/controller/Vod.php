<?php
namespace app\index\controller;
use think\Controller;
use app\common\util\SearchService;

class Vod extends Base
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $param = mac_param_url();
        $this->assign('param', $param);
        return $this->label_fetch('vod/index');
    }

    public function type()
    {
        $info = $this->label_type();
        return $this->label_fetch( mac_tpl_fetch('vod',$info['type_tpl'],'type') );
    }

    public function show()
    {
        $this->check_show();
        $info = $this->label_type();
        return $this->label_fetch( mac_tpl_fetch('vod',$info['type_tpl_list'],'show') );
    }

    public function ajax_show()
    {
        $this->check_ajax();
        $this->check_show(1);
        $info = $this->label_type();
        return $this->label_fetch('vod/ajax_show');
    }

    public function search()
    {
        $param = mac_param_url();
        $this->check_search($param);
        SearchService::logFromParam(1, $param);
        $this->label_search($param);
        $this->searchDedup($param);
        return $this->label_fetch('vod/search');
    }

    /**
     * 搜索结果按片名去重
     *
     * 同一片名在库里可能存在多条记录（不同分类 / 不同采集源各建一条，例如
     * "斗破苍穹年番" 同时存在 type=23 / 22 / 37 三条），搜索时会并列出现多个
     * 同名条目。这里按片名（忽略空格与大小写）只保留一条。
     *
     * 实现方式：复用 maccms 自己的 Vod::listCacheData()（与 {maccms:vod} 标签
     * 同一个入口），把去重后的 vod_id 列表通过 ids 参数传进去 —— 标签属性里
     * 无法注入模板变量，但控制器可以直接调该方法传数组。
     *
     * @return void
     */
    protected function searchDedup($param)
    {
        $wd = isset($param['wd']) ? trim((string)$param['wd']) : '';
        $tag = ['order' => 'desc', 'by' => 'time', 'num' => 30, 'paging' => 'yes', 'pageurl' => 'vod/search', 'ids' => ''];

        if ($wd !== '') {
            try {
                $vs = model('VodSearch');
                if ($vs->isFrontendEnabled()) {
                    $role = 'vod_name';
                    if (!empty($GLOBALS['config']['app']['search_vod_rule'])) {
                        $role .= '|' . $GLOBALS['config']['app']['search_vod_rule'];
                    }
                    // 与 listCacheData 用同一个缓存行，不会额外产生一次全表 LIKE
                    $ids = $vs->getResultIdList($wd, 'wd2:' . $role);
                    if (is_array($ids) && $ids && count($ids) <= 1000) {
                        // 当前「启用中」的线路（vodplayer.php 里 status=1）。同名去重打分只认这些。
                        // 用配置动态取，将来增删线路不需要再改代码。
                        $live_lines = [];
                        if (!empty($GLOBALS['config']['vodplayer']) && is_array($GLOBALS['config']['vodplayer'])) {
                            foreach ($GLOBALS['config']['vodplayer'] as $lvk => $lvv) {
                                if (isset($lvv['status']) && (string)$lvv['status'] === '1' && (string)$lvk !== '') {
                                    $live_lines[] = (string)$lvk;
                                }
                            }
                        }
                        // 取全部命中记录的片名/线路/时间，按"启用线路数最多 → 总线路数最多 → 时间最新"挑出每个同名组的最优一条
                        $rows = \think\Db::name('Vod')
                            ->field('vod_id,vod_name,vod_play_from,vod_time')
                            ->where('vod_id', 'in', $ids)
                            ->select();
                        $best = [];
                        foreach ($rows as $r) {
                            $id = (int)$r['vod_id'];
                            if ($id <= 0) { continue; }
                            $name = isset($r['vod_name']) ? (string)$r['vod_name'] : '';
                            $key = mb_strtolower(preg_replace('/\s+/u', '', $name));
                            if ($key === '') { continue; }
                            $pf = isset($r['vod_play_from']) ? (string)$r['vod_play_from'] : '';
                            $lines = $pf !== '' ? (substr_count($pf, '$$$') + 1) : 1;
                            $time = (int)$r['vod_time'];
                            // 【2026-11-06 修】原逻辑优先保留含 1080zyk/zykyun/yym3u8 的记录，
                            // 但这三条线路已在「四线路清理」中停用（vodplayer.php 里 status=0），
                            // 结果同名去重永远挑中最该淘汰的那条 —— 只剩 1 条线路、且没有暴风/西瓜，
                            // 造成「暴风明明并上线了，搜出来却没有暴风线路」（《剑来第二季》即此例）。
                            // 现改为：按启用线路数打分，再比总线路数、时间。
                            $nlive = 0;
                            foreach ($live_lines as $lv) {
                                if (stripos($pf, $lv) !== false) { $nlive++; }
                            }
                            if (!isset($best[$key])) {
                                $best[$key] = ['id' => $id, 'lines' => $lines, 'time' => $time, 'nlive' => $nlive];
                            } else {
                                $cur = $best[$key];
                                if ($nlive > $cur['nlive']
                                    || ($nlive == $cur['nlive'] && $lines > $cur['lines'])
                                    || ($nlive == $cur['nlive'] && $lines == $cur['lines'] && $time > $cur['time'])) {
                                    $best[$key] = ['id' => $id, 'lines' => $lines, 'time' => $time, 'nlive' => $nlive];
                                }
                            }
                        }
                        $keep = array_column($best, 'id');
                        if ($keep && count($keep) < count($ids)) {
                            // 恢复列表原有排序（vod_time 倒序）
                            $keep = \think\Db::name('Vod')->where('vod_id', 'in', $keep)->order('vod_time', 'desc')->column('vod_id');
                            $tag['ids'] = implode(',', array_map('intval', $keep));
                        }
                    }
                }
            } catch (\Throwable $e) {
                $tag['ids'] = '';
            }
        }

        $list = null;
        try {
            $list = model('Vod')->listCacheData($tag);
        } catch (\Throwable $e) {
            $list = null;
        }
        if (!is_array($list) || !isset($list['list'])) {
            // 兜底：退化为不去重的原始行为
            try {
                $list = model('Vod')->listCacheData([
                    'order' => 'desc', 'by' => 'time', 'num' => 30, 'paging' => 'yes', 'pageurl' => 'vod/search',
                ]);
            } catch (\Throwable $e2) {
                $list = ['list' => [], 'total' => 0, 'limit' => 30, 'page' => 1, 'pageurl' => 'vod/search', 'half' => 0];
            }
        }
        $this->assign('sr_list', $list['list']);
        $this->assign('__PAGING__', mac_page_param(
            $list['total'],
            $list['limit'],
            $list['page'],
            $list['pageurl'],
            isset($list['half']) ? $list['half'] : 0
        ));
    }

    /**
     * 移动端独立搜索落地页（无检索条件，不触发 search 频次/验证码）
     */
    public function search_hub()
    {
        if ($GLOBALS['config']['app']['search'] == 0) {
            return $this->error(lang('search_close'));
        }
        $param = mac_param_url();
        $this->label_search($param);
        return $this->label_fetch('vod/search_hub');
    }

    public function ajax_search()
    {
        $param = mac_param_url();
        $this->check_ajax();
        $this->check_search($param,1);
        SearchService::logFromParam(1, $param);
        $this->label_search($param);
        return $this->label_fetch('vod/ajax_search');
    }

    public function detail()
    {
        $info = $this->label_vod_detail();
        if($info['vod_copyright']==1 && $GLOBALS['config']['app']['copyright_status']==2){
            return $this->label_fetch('vod/copyright');
        }
        if(!empty($info['vod_pwd']) && session('1-1-'.$info['vod_id'])!='1'){
            return $this->label_fetch('vod/detail_pwd');
        }
        return $this->label_fetch( mac_tpl_fetch('vod',$info['vod_tpl'],'detail') );
    }

    public function ajax_detail()
    {
        $this->check_ajax();
        $info = $this->label_vod_detail();
        return $this->label_fetch('vod/ajax_detail');
    }

    public function copyright()
    {
        $info = $this->label_vod_detail();
        return $this->label_fetch('vod/copyright');
    }

    public function role()
    {
        $info = $this->label_vod_role();
        return $this->label_fetch('vod/role');
    }

    public function play()
    {
        $info = $this->label_vod_play('play');
        if($info['vod_copyright']==1 && $GLOBALS['config']['app']['copyright_status']==3){
            return $this->label_fetch('vod/copyright');
        }
        return $this->label_fetch( mac_tpl_fetch('vod',$info['vod_tpl_play'],'play') );
    }

    public function player()
    {
        $info = $this->label_vod_play('play',[],0,1);
        if($info['vod_copyright']==1 && $GLOBALS['config']['app']['copyright_status']==4){
            return $this->label_fetch('vod/copyright');
        }
        if(!empty($info['vod_pwd_play']) && session('1-4-'.$info['vod_id'])!='1'){
            return $this->label_fetch('vod/player_pwd');
        }
        return $this->label_fetch('vod/player');
    }

    public function down()
    {
        $info = $this->label_vod_play('down');
        return $this->label_fetch( mac_tpl_fetch('vod',$info['vod_tpl_down'],'down') );
    }

    public function downer()
    {
        $info = $this->label_vod_play('down');
        if(!empty($info['vod_pwd_down']) && session('1-5-'.$info['vod_id'])!='1'){
            return $this->label_fetch('vod/downer_pwd');
        }
        return $this->label_fetch('vod/downer');
    }

    public function rss()
    {
        $info = $this->label_vod_detail();
        return $this->label_fetch('vod/rss');
    }

    public function plot()
    {
        $info = $this->label_vod_detail();
        return $this->label_fetch('vod/plot');
    }

    /**
     * 最近更新列表页（全部分类按更新时间排序）
     */
    public function last_vod()
    {
        $param = mac_param_url();
        $this->assign('param', $param);
        $obj = ['type_name' => '最近更新'];
        $this->assign('obj', $obj);
        return $this->label_fetch('vod/last_vod');
    }

}
