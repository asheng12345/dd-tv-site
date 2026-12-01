<?php
namespace app\admin\controller;

use think\Db;

/**
 * 反馈管理（mac_feedback）
 * 数据来源：APP「我的 → 反馈报错」、播放页「反馈」按钮 → appapi ?a=feedback
 */
class Feedback extends Base
{
    public function __construct()
    {
        parent::__construct();
    }

    public function data()
    {
        $param = input();
        $param['page'] = intval($param['page']) < 1 ? 1 : intval($param['page']);
        $param['limit'] = intval($param['limit']) < 1 ? $this->_pagesize : intval($param['limit']);
        $param['limit'] = min(intval($param['limit']), 100);

        $where = [];
        if (isset($param['status']) && in_array($param['status'], ['0', '1'], true)) {
            $where['feedback_status'] = ['eq', intval($param['status'])];
        }
        if (!empty($param['type'])) {
            $where['feedback_type'] = ['eq', $param['type']];
        }
        if (!empty($param['stime'])) {
            $t = strtotime($param['stime']);
            if ($t) {
                $where['feedback_time'] = ['egt', $t];
            }
        }
        if (!empty($param['etime'])) {
            $t = strtotime($param['etime'] . ' 23:59:59');
            if ($t) {
                if (isset($where['feedback_time'])) {
                    $where['feedback_time'] = [$where['feedback_time'], ['elt', $t]];
                } else {
                    $where['feedback_time'] = ['elt', $t];
                }
            }
        }
        if (!empty($param['wd'])) {
            $wd = mb_substr(htmlspecialchars(urldecode($param['wd'])), 0, 30);
            $where['feedback_content|feedback_vod_name|feedback_contact|feedback_user_name'] = ['like', '%' . $wd . '%'];
        }

        $total = Db::name('Feedback')->where($where)->count();
        $offset = ($param['page'] - 1) * $param['limit'];
        $rows = Db::name('Feedback')->where($where)->order('feedback_id desc')
            ->limit($offset . ',' . $param['limit'])->select();

        if (is_object($rows) && method_exists($rows, 'toArray')) {
            $rows = $rows->toArray();
        }
        $rows = is_array($rows) ? $rows : [];
        foreach ($rows as $k => $v) {
            $rows[$k]['ip_text'] = !empty($v['feedback_ip']) ? long2ip($v['feedback_ip']) : '';
            $rows[$k]['time_text'] = !empty($v['feedback_time']) ? date('Y-m-d H:i', $v['feedback_time']) : '';
        }

        $this->assign('list', $rows);
        $this->assign('total', $total);
        $this->assign('page', $param['page']);
        $this->assign('limit', $param['limit']);

        $param['page'] = '{page}';
        $param['limit'] = '{limit}';
        $this->assign('param', $param);
        $this->assign('title', '反馈管理');
        return $this->fetch('admin@feedback/index');
    }

    /** 详情 / 处理（回复 + 改状态） */
    public function info()
    {
        $param = input();
        if (Request()->isPost()) {
            $id = intval($param['feedback_id']);
            if ($id < 1) {
                return $this->error('参数错误');
            }
            $reply = isset($param['feedback_reply']) ? trim($param['feedback_reply']) : '';
            $reply = strip_tags($reply);
            $reply = mb_substr($reply, 0, 500);
            $status = isset($param['feedback_status']) ? intval($param['feedback_status']) : 0;
            if ($status !== 1) {
                $status = 0;
            }
            Db::name('Feedback')->where('feedback_id', $id)->update([
                'feedback_status' => $status,
                'feedback_reply'  => $reply,
            ]);
            return $this->success('已保存');
        }

        $id = intval($param['feedback_id']);
        $info = Db::name('Feedback')->where('feedback_id', $id)->find();
        if (!$info) {
            return $this->error('记录不存在');
        }
        if (is_object($info) && method_exists($info, 'toArray')) {
            $info = $info->toArray();
        }
        $info['ip_text'] = !empty($info['feedback_ip']) ? long2ip($info['feedback_ip']) : '';
        $info['time_text'] = !empty($info['feedback_time']) ? date('Y-m-d H:i:s', $info['feedback_time']) : '';

        $this->assign('info', $info);
        $this->assign('title', '反馈详情');
        return $this->fetch('admin@feedback/info');
    }

    /** 状态切换（批量） */
    public function field()
    {
        $param = input();
        $ids = isset($param['ids']) ? $param['ids'] : '';
        $col = isset($param['col']) ? $param['col'] : '';
        $val = isset($param['val']) ? intval($param['val']) : 0;
        if (empty($ids)) {
            return $this->error(lang('param_err'));
        }
        if ($col !== 'feedback_status') {
            return $this->error('该字段不允许修改');
        }
        Db::name('Feedback')->where('feedback_id', 'in', $ids)->update(['feedback_status' => $val]);
        return $this->success('ok');
    }

    public function del()
    {
        $param = input();
        $ids = isset($param['ids']) ? $param['ids'] : '';
        $all = !empty($param['all']);
        if ($all) {
            Db::name('Feedback')->where('feedback_id', '>', 0)->delete();
            return $this->success('已清空');
        }
        if (empty($ids)) {
            return $this->error(lang('param_err'));
        }
        Db::name('Feedback')->where('feedback_id', 'in', $ids)->delete();
        return $this->success('删除成功');
    }

    /** 导出当前筛选结果 */
    public function export()
    {
        $param = input();
        $where = [];
        if (isset($param['status']) && in_array($param['status'], ['0', '1'], true)) {
            $where['feedback_status'] = ['eq', intval($param['status'])];
        }
        if (!empty($param['type'])) {
            $where['feedback_type'] = ['eq', $param['type']];
        }
        if (!empty($param['wd'])) {
            $wd = mb_substr(htmlspecialchars(urldecode($param['wd'])), 0, 30);
            $where['feedback_content|feedback_vod_name|feedback_contact'] = ['like', '%' . $wd . '%'];
        }
        $rows = Db::name('Feedback')->where($where)->order('feedback_id desc')->limit(20000)->select();
        if (is_object($rows) && method_exists($rows, 'toArray')) {
            $rows = $rows->toArray();
        }
        $rows = is_array($rows) ? $rows : [];

        $fn = 'feedback_' . date('YmdHis') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fn . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID', '类型', '内容', '联系方式', '影片ID', '影片名', '集', '页面', '用户', 'IP',
                       '状态', '回复', '时间']);
        $tmap = ['bug' => '打不开/报错', 'play' => '播放异常', 'content' => '内容错误',
                 'feature' => '功能建议', 'other' => '其他'];
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['feedback_id'],
                isset($tmap[$r['feedback_type']]) ? $tmap[$r['feedback_type']] : $r['feedback_type'],
                $r['feedback_content'],
                $r['feedback_contact'],
                $r['feedback_vod_id'],
                $r['feedback_vod_name'],
                $r['feedback_ep'],
                $r['feedback_url'],
                $r['feedback_user_name'],
                $r['feedback_ip'] ? long2ip($r['feedback_ip']) : '',
                intval($r['feedback_status']) === 1 ? '已处理' : '待处理',
                $r['feedback_reply'],
                $r['feedback_time'] ? date('Y-m-d H:i:s', $r['feedback_time']) : '',
            ]);
        }
        fclose($out);
        exit;
    }
}
