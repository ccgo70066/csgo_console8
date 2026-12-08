<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\admin\service\NewUserDailyStatisticsService;
use app\common\service\Common;
use think\facade\Db;

/**
 * 新人用户数据统计（当日注册用户）
 */
class NewUserStatistics extends AdminController
{
    public function index()
    {
        if (request()->isAjax()) {
            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 20);
            $all   = request()->all();

            $where = [];
            if (!empty($all['date'])) {
                $dates   = explode(' - ', $all['date']);
                $where[] = ['s.date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
            }
            if (!empty($all['user_id'])) {
                $where[] = ['s.user_id', '=', (int)$all['user_id']];
            }
            if (!empty($all['nickname'])) {
                $where[] = ['u.nickname', 'like', '%' . $all['nickname'] . '%'];
            }
            if (!empty($all['uid'])) {
                $where[] = ['u.uid', '=', $all['uid']];
            }

            $count = Db::name('new_user_daily_statistics')->alias('s')
                ->leftJoin('user u', 'u.id = s.user_id')
                ->where($where)
                ->count();

            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = Db::name('new_user_daily_statistics')->alias('s')
                ->leftJoin('user u', 'u.id = s.user_id')
                ->field('s.*, u.nickname, u.uid, u.join_time')
                ->where($where)
                ->order('s.date desc, s.user_id asc')
                ->page($page)
                ->limit($limit)
                ->select()
                ->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view();
    }

    /**
     * 手动触发构建指定日期的新人统计数据
     */
    public function build()
    {
        if (!request()->isPost()) {
            return $this->error('请求方式错误');
        }

        $date = input('date', date('Y-m-d', strtotime('-1 day')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $this->error('日期格式错误，应为 Y-m-d');
        }

        try {
            NewUserDailyStatisticsService::buildDailyStatistics($date);
            return $this->success('构建成功');
        } catch (\Throwable $e) {
            error_log_out($e);
            return $this->error('构建失败：' . $e->getMessage());
        }
    }

    /**
     * 导出 CSV
     */
    public function export()
    {
        $all   = request()->all();
        $where = [];

        if (!empty($all['date'])) {
            $dates   = explode(' - ', $all['date']);
            $where[] = ['s.date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
        }
        if (!empty($all['user_id'])) {
            $where[] = ['s.user_id', '=', (int)$all['user_id']];
        }
        if (!empty($all['nickname'])) {
            $where[] = ['u.nickname', 'like', '%' . $all['nickname'] . '%'];
        }
        if (!empty($all['uid'])) {
            $where[] = ['u.uid', '=', $all['uid']];
        }

        $title = [
            '用户ID', '用户名称', 'UID', '注册时间', '日期',
            '开箱流水', '对战流水', '合约流水', '升级流水', '游戏流水',
            '充值金额',
            '背包平台币', '背包饰品金额', '背包金额',
            '取货金额', '取消提货金额', '可提现金额',
            '当日资产总值', '前日资产总值', '总盈亏',
            '抽奖花费', '抽出物品金额', '抽奖盈亏',
            '数据更新时间',
        ];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'new_user_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('new_user_daily_statistics')->alias('s')
            ->leftJoin('user u', 'u.id = s.user_id')
            ->field('s.*, u.nickname, u.uid, u.join_time')
            ->where($where)
            ->order('s.id desc')
            ->chunk(5000, function ($items) use ($myfile) {
                foreach ($items as $item) {
                    $data = [
                        '`' . $item['user_id'],
                        $item['nickname'] ?? '',
                        '`' . ($item['uid'] ?? ''),
                        $item['join_time'] ?? '',
                        $item['date'],
                        $item['game_flow_box'],
                        $item['game_flow_battle'],
                        $item['game_flow_contract'],
                        $item['game_flow_upgrade'],
                        $item['game_flow'],
                        $item['recharge_amount'],
                        $item['bag_coin_amount'],
                        $item['bag_goods_amount'],
                        $item['bag_amount'],
                        $item['pickup_amount'],
                        $item['cancel_pickup_amount'],
                        $item['withdrawable_amount'],
                        $item['total_asset'],
                        $item['prev_total_asset'],
                        $item['total_profit_loss'],
                        $item['lottery_cost'],
                        $item['lottery_income'],
                        $item['lottery_profit_loss'],
                        $item['update_time'],
                    ];
                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', (string)$value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 's.id', 'desc');

        fclose($myfile);
        return response()->download($file_name, '新人用户数据统计_' . date('Y-m-d') . '.csv');
    }
}
