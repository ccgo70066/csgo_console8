<?php

namespace app\admin\controller\statistics;


use app\AdminController;
use think\facade\Db;
use app\common\ConstDefined\CommonConst;
use app\admin\service\SystemDailyNewspaperService;

class SystemDailyNewspaper extends AdminController
{
    public function index()
    {
        if (request()->isAjax()) {
            try {
                $time = input('time', '');
                $join_time = input('join_time', '');
                if (!empty($join_time)) {
                    $join_time = explode(' - ', $join_time);
                    $date = [$join_time[0] . ' 00:00:00', $join_time[1] . ' 23:59:59'];
                } elseif (!empty($time)) {
                    $date = [date('Y-m-d', strtotime("- " . $time . " days")), date('Y-m-d', time())];
                } else {
                    // 未选任何区间时不加日期限制，展示全部历史（与其它统计页一致），不再默认只看近 3 天
                    $date = input('date', '');
                    $date = $date === '' ? [] : explode(' - ', $date);
                }
                $page = (int)input('page', 1);
                $limit = (int)input('limit', 10);
                $limit = is_empty($limit) ? 10 : $limit;

                $count = Db::name('system_daily_newspaper')
                    ->when(!empty($date), function ($query) use ($date) {
                        $query->whereTime('date', 'between', $date);
                    })
                    ->count('id');
                $page = $count <= $limit ? 1 : $page;
                $list = Db::name('system_daily_newspaper')
                    ->when(!empty($date), function ($query) use ($date) {
                        $query->whereTime('date', 'between', $date);
                    })
                    ->order('id desc')
                    ->page($page)
                    ->limit($limit)
                    ->select()
                    ->toArray();

                //客单价 = 每日充值金额/充值人数
                //利润率 = 取回价格/充值金额*100%
                $whereTime = [date('Y-m-d', time()) . ' 00:00:00', date('Y-m-d', time()) . ' 23:59:59'];
                $time = [];
                $userBusinessBalance = Db::name('user')->alias('u')->join('user_business ub', 'ub.id = u.id')
                    ->where('u.type', 1)
                    ->field('sum(ub.amount)as total_amount')->find();


                $userBagBalance = Db::name('user')->alias('u')
                    ->where('u.type', 1)
                    ->where('ub.is_sell', 0)
                    ->where('ub.take_delivery', 'in', '0,1,3')
                    ->whereTime('ub.create_time', 'between', $whereTime)
                    ->join('user_bag ub', 'ub.user_id = u.id')
                    ->sum('ub.goods_price');

//            var_dump($userBagBalance);
                $toDay = date('Y-m-d', time());

                // 当日实时计算平台滞留资产与平台利润
                $platformStagnationAsset = SystemDailyNewspaperService::getStagnationAsset();
                $platformProfit = round(
                    SystemDailyNewspaperService::getTotalRecharge($toDay . ' 23:59:59')
                    - $platformStagnationAsset
                    - SystemDailyNewspaperService::getCommissionReward($toDay . ' 23:59:59'),
                    2
                );

                // 当日实时计算：充值人数与充值笔数同源，均按支付时间归日
                $daily_recharge_num = $this->rechargeQuery($whereTime)->count('distinct upl.user_id');
                // 当日入账总计：流水写在 user_business_log_v2（旧表 user_business_log 自 2025-03 已停写）
                $daily_total_recharge = Db::name('user_business_log_v2')
                    ->alias('ubl')
                    ->leftJoin('user u', 'u.id = ubl.user_id')
                    ->where('ubl.cate', 1)
                    ->where('u.type', 1)
                    ->where('from', '<>', 12)
                    ->whereTime('ubl.create_time', 'between', $whereTime)
                    ->field('SUM(change_amount) as total_amount')
                    ->find()['total_amount'];

                foreach ($list as &$v) {
//                $daily_recharge_num = $redis->sCard($redisKey . $v['date']);
//                if ($v['daily_recharge_num'] <= 0 || $v['daily_recharge_num'] != $daily_recharge_num) {
//                    Db::name('system_daily_newspaper')->where('date', $v['date'])->update(['daily_recharge_num' => $daily_recharge_num]);
//
//                }
                    if ($v['date'] == $toDay) {
                        $v['daily_recharge_num'] = $daily_recharge_num;
                        $v['daily_total_recharge'] = $daily_total_recharge;
                    } else {
                        $daily_recharge_num = $v['daily_recharge_num'];
                    }
                    // 充值笔数按支付时间归日，与日报累加的充值金额保持同一时间基准
                    $whereTimeInfo = [$v['date'] . ' 00:00:00', $v['date'] . ' 23:59:59'];
                    $v['daily_recharge'] = $this->rechargeQuery($whereTimeInfo)->count();
//                if ($toDay != $v['date']){
//                    $redis->del($redisKey . $v['date']);
//                }
                    if ($daily_recharge_num == 0) {
                        $v['customer_order_price'] = 0;
                    } else {
                        $v['customer_order_price'] = bcdiv($v['daily_recharge_amount'], $daily_recharge_num, 2);
                    }

                    if ($v['daily_recharge_amount'] == 0) {
                        $v['profit_rate'] = 0 . '%';
                    } else {
                        if ($v['daily_retrieve_amount_v5'] == 0) {
                            $v['profit_rate'] = 100 . '%';
                        } else {
                            $v['profit_rate'] = bcdiv($v['daily_total_recharge'], $v['daily_retrieve_amount_v5'], 2) * 100 . '%';
                        }
                    }


//                $v['user_bag_balance'] = $userBagBalanceList[$v['date']];
                    //盈利情况=用户当日充值金额-用户当日背包金额-单日玩家剩余金额
//                $v['daily_recharge_amount'] - $v['daily_user_bag_amount'] - $v['daily_user_bag_amount']


                    if ($v['date'] == $toDay) {
                        $v['daily_user_surplus_blance'] = $userBusinessBalance['total_amount'];

                        $v['daily_total_balance'] = $userBusinessBalance['total_amount'];
                        $v['platform_stagnation_asset'] = $platformStagnationAsset;
                        $v['platform_profit'] = $platformProfit;
                        // 取回中金额为快照指标，当日行实时展示当前值
                        $v['daily_retrieving_amount'] = SystemDailyNewspaperService::getRetrievingAmount($toDay . ' 23:59:59');
                    }

                    if ($v['daily_user_bag_amount'] <= 0 && $v['date'] == $toDay) {
                        $v['daily_user_bag_amount'] = $userBagBalance;
                    }


//                $v['profit_situation'] = bcsub( bcsub($v['daily_recharge_amount'] , $v['daily_user_bag_amount'],2), $v['daily_user_surplus_blance'],2);
                    $v['profit_situation'] = bcsub($v['daily_total_recharge'], $v['daily_retrieve_amount_v5'], 2);
//                $v['user_bag_balance'] = bcadd($v['daily_user_surplus_blance'] , $v['daily_user_bag_amount'],2);
                    $v['user_bag_balance'] = $v['daily_user_bag_amount'];
                }


                $daily_total_recharge = array_sum(array_column($list, 'daily_total_recharge'));
                $daily_retrieve_amount_v5 = array_sum(array_column($list, 'daily_retrieve_amount_v5'));
                if ($daily_total_recharge == 0) {
                    $profit_rate = 0 . '%';
                } else {
                    if ($daily_retrieve_amount_v5 == 0) {
                        $profit_rate = 100 . '%';
                    } else {
                        $profit_rate = bcdiv($daily_total_recharge, $daily_retrieve_amount_v5, 2) * 100 . '%';
                    }
                }

                $list[] = [
                    'date'                       => '总计',
                    'daily_recharge'             => array_sum(array_column($list, 'daily_recharge')),
                    'daily_register'             => array_sum(array_column($list, 'daily_register')),
                    'daily_first_amount'         => array_sum(array_column($list, 'daily_first_amount')),
                    'daily_total_balance'        => $list[0]['daily_total_balance'] ?? 0,
                    'daily_total_recharge'       => bcmul(array_sum(array_column($list, 'daily_total_recharge')), 1, 2),
                    'daily_total_exchange'       => bcmul(array_sum(array_column($list, 'daily_total_exchange')), 1, 2),
                    'daily_first_total_exchange' => bcmul(array_sum(array_column($list, 'daily_first_total_exchange')), 1, 2),
                    'customer_order_price'       => array_sum(array_column($list, 'daily_recharge_num')) > 0 ? bcdiv(array_sum(array_column($list, 'daily_recharge_amount')), array_sum(array_column($list, 'daily_recharge_num')), 2) : 0,
                    'daily_recharge_num'         => array_sum(array_column($list, 'daily_recharge_num')),
                    'profit_rate'                => $profit_rate,
                    'daily_retrieve_amount'      => bcmul(array_sum(array_column($list, 'daily_retrieve_amount')), 1, 2),
                    'daily_retrieve_amount_v5'   => bcmul(array_sum(array_column($list, 'daily_retrieve_amount_v5')), 1, 2),
                    // 背包金额也是快照指标（当日入包且至今未取货），总计行取最近一日数值
                    'user_bag_balance'           => $list[0]['user_bag_balance'] ?? 0,
                    'profit_situation'           => bcmul(array_sum(array_column($list, 'profit_situation')), 1, 2),
                    'daily_recharge_amount'      => bcmul(array_sum(array_column($list, 'daily_recharge_amount')), 1, 2),
                    'daily_uv'                   => array_sum(array_column($list, 'daily_uv')),
                    'daily_pv'                   => array_sum(array_column($list, 'daily_pv')),
                    // 滞留资产/利润为快照指标，总计行展示最近一日数值
                    'platform_stagnation_asset'  => $list[0]['platform_stagnation_asset'] ?? 0,
                    'platform_profit'            => $list[0]['platform_profit'] ?? 0,
                    // 取回中金额为快照指标，跨日相加会重复统计同一单，总计行取最近一日数值
                    'daily_retrieving_amount'    => $list[0]['daily_retrieving_amount'] ?? 0,
                ];
            } catch (\Throwable $e) {
                error_log_out($e);
            }
            return $this->success('查询成功', null, $list, $count);
        }
        return $this->view('', [
            'JumpActionList' => CommonConst::getAction(),
        ]);
    }

    /**
     * 充值订单统计基础查询：仅普通用户、仅成功单，按支付时间归日
     * 未回写 paid_at 的历史单兼容用下单时间
     * @param array $timeRange [开始, 结束]
     * @return \think\db\Query
     */
    private function rechargeQuery(array $timeRange)
    {
        return Db::name('payx_order')->alias('upl')
            ->join('user u', 'u.id = upl.user_id AND u.type = 1')
            ->where('upl.status', 1)
            ->whereRaw('IFNULL(upl.paid_at, upl.created_at) BETWEEN :start_time AND :end_time', [
                'start_time' => $timeRange[0],
                'end_time'   => $timeRange[1],
            ]);
    }

    /**
     * 手动构建指定日期的平台每日统计（UV/PV/滞留资产/利润）
     * 注：每次构建会调用一次 Clarity 接口，接口每日限 10 次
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
            SystemDailyNewspaperService::buildPlatformStatistics($date, true);
            return $this->success('构建成功');
        } catch (\Throwable $e) {
            error_log_out($e);
            return $this->error('构建失败：' . $e->getMessage());
        }
    }
}
