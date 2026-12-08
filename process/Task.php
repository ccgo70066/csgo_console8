<?php

namespace process;

use app\common\model\battle\Battle;
use app\common\model\battle\BattlesBox;
use app\common\model\battle\BattlesLog;
use app\common\model\battle\BattlesUser;
use app\common\model\RpcLog;
use app\common\model\DebugLog2;
use app\common\model\DebugLog;
use app\common\model\ErrorLog;
use app\common\model\ApiLog;
use app\admin\service\RollService;
use app\admin\service\GoodsService;
use app\admin\service\SystemDailyNewspaperService;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\roll\Roll as RollModel;
use app\Constant\GoodsConstant;
use fast\Http;
use think\facade\Db;
use Workerman\Crontab\Crontab;

class Task
{
    public function onWorkerStart()
    {
        /** roll房状态处理 */
        new Crontab('* * * * * *', function () {
            $roll = new RollModel();
            $rollService = new RollService();
            Db::name('roll')
                ->where('status', '=', 1)
                ->where('is_show', '=', 1)
                ->where('goods_num', '>', 1)
                ->where('total_value', '>', 0)
                ->where('limit_start_time', '<', datetime(time() + 1))
                ->chunk(100, function ($items) use ($roll, $rollService) {
                    $upDataRolls = [];
                    foreach ($items as $item) {
                        $upDataRolls[] = [
                            'id' => $item['id'],
                            'status' => 2,
                        ];
//
//                        //新增、通知roll房详情
//                        $rollService->socketNoticeRoll($item['id']);
//                        $rollService->socketNotice($item['id']);
                    }
                    $roll->saveAll($upDataRolls);
                });
        });

        /** 统计每日数据 */
        new Crontab('5 0 * * *', function () {
            $whereDate = $date = date('Y-m-d', strtotime('-1 days'));

            $date = [$date . ' 00:00:00', $date . ' 23:59:59'];
            $userBusinessBalance = Db::name('user')->alias('u')
                ->join('user_business ub', 'ub.id = u.id')
                ->where('u.type', 1)
                ->field('sum(ub.amount)as total_amount')
                ->find();


            //            $userBagBalanceList = array_column($userBagBalanceList,'total_amount','callback_date');
            $userBagBalance = Db::name('user')->alias('u')
                ->where('u.type', 1)
                ->where('ub.is_sell', 0)
                ->whereTime('ub.create_time', 'between', $date)
                ->where('ub.take_delivery', 'in', '0,1,3')
                ->join('user_bag ub', 'ub.user_id = u.id')
                ->sum('ub.goods_price');


            // 当日入账总计：流水写在 user_business_log_v2（旧表 user_business_log 自 2025-03 已停写）
            $daily_total_recharge = Db::name('user_business_log_v2')
                ->alias('ubl')
                ->leftJoin('user u', 'u.id = ubl.user_id')
                ->where('ubl.cate', 1)
                ->where('u.type', 1)
                ->where('from', '<>', 12)
                ->whereTime('ubl.create_time', 'between', $date)
                ->field('sum(change_amount) as total_amount')
                ->find()['total_amount'] ?: 0;

            $is_exits = Db::name('system_daily_newspaper')->where('date', $whereDate)->value('id');
            $is_exits_today = Db::name('system_daily_newspaper')->where('date', date("Y-m-d", time()))->value('id');
            if (empty($is_exits_today)) {
                Db::name('system_daily_newspaper')->insert(['date' => date("Y-m-d", time())]);
            }

            // 充值人数按支付时间归日（与日报累加的金额同源），未回写 paid_at 的兼容用下单时间
            $daily_recharge_num = Db::name('payx_order')->alias('upl')
                ->join('user u', 'u.id = upl.user_id AND u.type = 1')
                ->where('upl.status', 1)
                ->whereRaw('IFNULL(upl.paid_at, upl.created_at) BETWEEN ? AND ?', $date)
                ->count('distinct upl.user_id');
            if ($is_exits) {
                Db::name('system_daily_newspaper')
                    ->where('date', $whereDate)
                    ->update([
                        'daily_user_surplus_blance' => $userBusinessBalance['total_amount'],
                        'daily_user_bag_amount'     => $userBagBalance,
                        'daily_recharge_num'        => $daily_recharge_num,
                        'daily_total_balance'       => $userBusinessBalance['total_amount'],
                        'daily_total_recharge'      => $daily_total_recharge,
                    ]);
            } else {
                Db::name('system_daily_newspaper')
                    ->insert([
                        'daily_user_surplus_blance' => $userBusinessBalance['total_amount'],
                        'daily_user_bag_amount'     => $userBagBalance,
                        'daily_total_balance'       => $userBusinessBalance['total_amount'],
                        'date'                      => $whereDate,
                        'daily_total_recharge'      => $daily_total_recharge,
                    ]);
            }

            // 原实时逐笔累加的日报字段改为按源表聚合重建（幂等，可重复回算）
            try {
                SystemDailyNewspaperService::buildFlowStatistics($whereDate);
                SystemDailyNewspaperService::rebuildRetrieveStatistics();
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 平台每日统计(UV/PV/滞留资产/利润)，每日 01:20 统计前一日 */
        new Crontab('0 20 1 * * *', function () {
            $date = date('Y-m-d', strtotime('-1 day'));
            try {
                SystemDailyNewspaperService::buildPlatformStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** roll房状态处理 **/
        new Crontab('0 * */12 * * *', function () {
            Db::name('roll')
                ->where('status', '=', 3)
                ->where('limit_end_time', '<', datetime('-3 day'))
                ->update(['is_show' => 0]);
        });

        /** roll房开奖处理 */
        new Crontab('*/50 * * * * *', function () {
            $items = Db::name('roll')
                ->where('status', 'in', '2,4')
                ->where('is_show', 1)
                ->where('lottery_time', '<', datetime(time() + 60))
                ->where('lottery_nums', '<', 10)
                ->field('id,status,lottery_time')->select()->toArray();

            foreach ($items as $item) {
                $data = ['roll_id' => $item['id']];
                $diff_time = max((strtotime($item['lottery_time']) - time()) * 1000, 100);
                debugLog('autoCreateRoll', $item['id'], '进入roll房自动开奖获取时间', [$diff_time], 'mysql');
                mq_sync_publish(
                    \process\workbunny\rabbitmq\AutoOpenBuilderDelayed::instance(),
                    json_encode($data),
                    ['user_id' => $item['id'], 'action' => 'auto_room_open'],
                    ['x-delay' => $diff_time]
                );
            }
        });

        /** 主播统计处理 */
        new Crontab('0 * 1 * * *', function () {
            $anchorIds = Db::name('user')
                ->where('type', '=', 2)
                ->column('id');
            if (count($anchorIds)) {
                foreach ($anchorIds as $anchorId) {
                    $userIds = Db::name('invite')
                        ->where('user_id', '=', $anchorId)
                        ->column('sub_user_id');

                    $data = [
                        'anchorId' => $anchorId,
                        'userIds'  => $userIds,
                    ];
                    mq_sync_publish(
                        \process\workbunny\rabbitmq\AutoAnchorStatisticsBuilderDelayed::instance(),
                        json_encode($data),
                        ['user_id' => 0, 'action' => 'auto_anchor_statistics'],
                        ['x-delay' => 500]
                    );
                }
            }
        });

        /** 主播日报统计处理 */
        new Crontab('0 * 1 * * *', function () {
            $anchorIds = Db::name('user')->where('type', '=', 2)->column('id');
            if (count($anchorIds)) {
                foreach ($anchorIds as $anchorId) {
                    $userIds = Db::name('invite')->where('user_id', $anchorId)->column('sub_user_id');
                    if (count($userIds)) {
                        foreach ($userIds as $item) {
                            $data = ['anchor_id' => $anchorId, 'user_id' => $item,];
                            mq_sync_publish(
                                \process\workbunny\rabbitmq\AutoAnchorDayStatisticsBuilderDelayed::instance(),
                                json_encode($data),
                                ['user_id' => 0, 'action' => 'auto_anchor_day_statistics'],
                                ['x-delay' => 500]
                            );
                        }
                    }
                }
            }
        });

        /** 一键更新饰品价格-处理 */
        new Crontab('0 */5 * * * *', function () {
            if (get_site_config('batch_sync_goods_price') == 1) {
                $goodsIds = GoodsModel::where('status', GoodsConstant::STATUS_ON)
                    ->where('is_price_change', GoodsConstant::PRICE_CHANGE_YES)
                    ->where('is_jkb', 0)
                    ->column('id');
                if (count($goodsIds)) {
                    foreach ($goodsIds as $goodsId) {
                        mq_sync_publish(
                            \process\workbunny\rabbitmq\SyncGoodsPriceBuilderDelayed::instance(),
                            json_encode(['goods_id' => $goodsId]),
                            ['user_id' => 0, 'action' => 'sync_goods_price'],
                            ['x-delay' => 10]
                        );
                    }
                }

                Db::name('config')->where('name', 'batch_sync_goods_price')->update(['value' => 0]);
            }
        });

        /** 按分类批量同步饰品市场价-处理（每秒一批，V5 单次上限20条） */
        new Crontab('* * * * * *', function () {
            try {
                GoodsService::runBatchSyncTask();
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每周三、周五 14:00 全量同步非禁用分类饰品的平台价格与库存（14点内逐分钟检查，空档即提交，当日仅提交一次） */
        new Crontab('0 * 14 * 3,5', function () {
            try {
                GoodsService::pushAutoSyncTask();
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });


        /** 一键取回饰品-处理 */
        new Crontab('0 */5 * * * *', function () {
            $recoveryIds = Db::name('user')->alias('u')
                ->leftJoin('goods_recovery gr', 'gr.user_id=u.id')
                ->where('u.type', 1)
                ->where('gr.status', 0)
                ->where('gr.is_process', 1)
                ->column('gr.id');
            if (count($recoveryIds)) {
                foreach ($recoveryIds as $recoveryId) {
                    mq_sync_publish(
                        \process\workbunny\rabbitmq\BatchCreateRecoveryOrderBuilderDelayed::instance(),
                        json_encode(['id' => $recoveryId]),
                        ['user_id' => 0, 'action' => 'batchCreateRecoveryOrder'],
                        ['x-delay' => 10000]
                    );
                }
            }
        });

        /** 每天清理15天前的mongodb里错误日志记录、Api日志*/
        new Crontab('0 15 6,7,8 * * *', function () {
            try {
                $where = [['create_time', '<', datetime(strtotime('-2 week'))]];
                ErrorLog::where($where)->limit(2000000)->delete();
                ApiLog::where($where)->limit(2000000)->delete();
                DebugLog::where($where)->limit(2000000)->delete();
                DebugLog2::where($where)->limit(2000000)->delete();
                RpcLog::where($where)->limit(2000000)->delete();

                //清理7天前的系统消息
                $where2 = [['create_time', '<', datetime(strtotime('-1 week'))]];
                $messageIdsArr = Db::name('sys_message_log')
                    ->where('is_all_user', 0)
                    ->where($where2)
                    ->limit(200000)
                    ->column('id');
                if (count($messageIdsArr)) {
                    $messageIds = array_chunk($messageIdsArr, 500);
                    foreach ($messageIds as $messageId) {
                        Db::name('sys_message_operation_log')->whereIn('message_id', $messageId)->delete();
                        Db::name('sys_message_log')->whereIn('id', $messageId)->delete();
                    }
                }

                //清理30天前的系统消息（幸运拉货、对战、背包、交易记录）
                $where3 = [['create_time', '<', datetime(strtotime('-30 day'))]];
//                LuckGoodsOrder::where($where3)->limit(2000000)->delete();
                Battle::where($where3)->limit(2000000)->delete();
                BattlesBox::where($where3)->limit(2000000)->delete();
                BattlesUser::where($where3)->limit(2000000)->delete();
                BattlesLog::where($where3)->limit(2000000)->delete();

//                UserBag::where($where3)->limit(2000000)->delete();
//                UserBusinessLog::where($where3)->limit(2000000)->delete();
//                UserBusinessMallLog::where($where3)->limit(2000000)->delete();
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:00:05重置箱子限量配置 */
        new Crontab('5 0 0 * * *', function () {
            try {
                $redis = cache_handler();
                $boxs = Db::name('box')
                    ->whereIn('play_type', [1, 4])
                    ->where('is_limit', 1)
                    ->field('id,user_limit_times,total_limit_times')
                    ->select()
                    ->toArray();
                if (count($boxs)) {
                    foreach ($boxs as $box) {
                        $redis->set('BoxTotalLimitTimesKey:' . $box['id'], $box['total_limit_times'], 3600 * 24);
                    }
                }
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:00:00经验值衰减 */
        new Crontab('3 0 0 * * *', function () {
            try {
                $levels = Db::name('recharge_level')
                    ->where('is_show', 1)
                    ->where('status', 1)
                    ->order('accumulate_num', 'desc')
                    ->column('decr', 'accumulate_num');
                $userIds = [];
                foreach ($levels as $score => $decr) {
                    $currentUserIds = Db::name('user_business')->where('level_score', '>', $score)->where('id', 'not in', $userIds)->column('id');
                    if ($currentUserIds) {
                        Db::name('user_business')
                            ->where('id', 'in', $currentUserIds)
                            ->update([
                                'level_score' => Db::raw("CASE WHEN level_score >= $decr THEN level_score - $decr ELSE 0 END")
                            ]);
                        $userIds += $currentUserIds;
                    }
                }
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天09:01:01执行汇率更新任务 */
        new Crontab('1 1 9 * * *', function () {
            $response = \system\Http::get('https://open.er-api.com/v6/latest/USD');
            if (!empty($response)) {
                $data = json_decode($response, true);
                $rates = $data['rates'] ?? [];
                if (empty($data) || ($data['result'] ?? '') !== 'success' || empty($rates)) {
                } else {
                    if (!empty($rates['RUB'])) {
                        $rate = round((float)$rates['RUB'], 2);
                        db('config')->where('name', 'usd_rub')->update(['value' => $rate]);
                    }
                    if (!empty($rates['EUR'])) {
                        $rate = round((float)$rates['EUR'], 4);
                        db('config')->where('name', 'usd_eur')->update(['value' => $rate]);
                    }
                    if (!empty($rates['BRL'])) {
                        $rate = round((float)$rates['BRL'], 4);
                        db('config')->where('name', 'usd_brl')->update(['value' => $rate]);
                    }
                }
            }
        });

        /** 每10分钟重建当日用户数据统计（含新人与活动、活动详情），0点后当日日期不再进入本任务 */
        new Crontab('0 */10 * * * *', function () {
            $date = date('Y-m-d');
            try {
                \app\admin\service\UserDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
            try {
                \app\admin\service\NewUserDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
            try {
                \app\admin\service\ActivityDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
            try {
                \app\admin\service\ActivityDetailStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:01:00最终重建前一日用户数据统计，此后该日即为固定数据 */
        new Crontab('0 1 0 * * *', function () {
            try {
                $date = date('Y-m-d', strtotime('-1 day'));
                \app\admin\service\UserDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:02:00最终重建前一日新人用户数据统计（仅当日注册用户） */
        new Crontab('0 2 0 * * *', function () {
            try {
                $date = date('Y-m-d', strtotime('-1 day'));
                \app\admin\service\NewUserDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:07:00最终重建前一日活动统计（开盒/对战，每日各一条），此后该日即为固定数据 */
        new Crontab('0 7 0 * * *', function () {
            try {
                $date = date('Y-m-d', strtotime('-1 day'));
                \app\admin\service\ActivityDailyStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:08:00最终重建前一日活动详情统计（每个箱子每日各一条，区分开盒/对战），此后该日即为固定数据 */
        new Crontab('0 8 0 * * *', function () {
            try {
                $date = date('Y-m-d', strtotime('-1 day'));
                \app\admin\service\ActivityDetailStatisticsService::buildDailyStatistics($date);
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:09:00以“昨日”为基准日观测，回看 1/3/7/30 天前注册队列在昨日的回访留存（存储过程实现） */
        new Crontab('0 9 0 * * *', function () {
            try {
                \app\admin\service\RetentionStatisticsService::build(date('Y-m-d', strtotime('-1 day')));
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });

        /** 每天00:10:00渠道每日留存，口径同留存统计，按注册渠道 channel_code 拆分（存储过程实现） */
        new Crontab('0 10 0 * * *', function () {
            try {
                \app\admin\service\ChannelRetentionStatisticsService::build(date('Y-m-d', strtotime('-1 day')));
            } catch (\Throwable $e) {
                error_log_out($e);
            }
        });
    }
}
