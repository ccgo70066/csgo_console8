<?php

namespace app\admin\service;

use app\Constant\BattleConstant;
use think\facade\Db;

class NewUserDailyStatisticsService
{
    /**
     * 确保统计表存在
     */
    public static function ensureTable(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}new_user_daily_statistics` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int unsigned NOT NULL COMMENT '用户ID',
            `date` date NOT NULL COMMENT '统计日期',
            `game_flow_box` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '开箱流水',
            `game_flow_battle` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '对战流水',
            `game_flow_contract` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '合约流水',
            `game_flow_upgrade` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '升级流水',
            `game_flow` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '游戏流水(开箱+对战+合约+升级)',
            `recharge_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '充值金额',
            `bag_coin_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '背包平台币',
            `bag_goods_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '背包饰品金额',
            `bag_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '背包金额(平台币+饰品)',
            `pickup_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '取货金额',
            `cancel_pickup_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '当日取消提货金额(审核失败/已取消)',
            `withdrawable_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '可提现金额',
            `total_asset` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '当日资产总值',
            `prev_total_asset` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '前日资产总值',
            `total_profit_loss` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '总盈亏',
            `lottery_cost` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '抽奖花费金额',
            `lottery_income` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '抽出物品金额',
            `lottery_profit_loss` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '抽奖盈亏',
            `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_user_date` (`user_id`, `date`),
            KEY `idx_date` (`date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='新人用户每日数据统计'";
        Db::execute($sql);
    }

    /**
     * 确保统计表新增字段存在（存量表 CREATE TABLE IF NOT EXISTS 不会自动补列）
     */
    public static function ensureColumns(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $table  = $prefix . 'new_user_daily_statistics';
        $columns = array_column(Db::query("SHOW COLUMNS FROM `{$table}`"), 'Field');
        $adds = [
            'cancel_pickup_amount' => "ADD COLUMN `cancel_pickup_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '当日取消提货金额(审核失败/已取消)' AFTER `pickup_amount`",
            'game_flow_contract'   => "ADD COLUMN `game_flow_contract` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '合约流水' AFTER `game_flow_battle`",
            'game_flow_upgrade'    => "ADD COLUMN `game_flow_upgrade` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '升级流水' AFTER `game_flow_contract`",
        ];
        foreach ($adds as $column => $definition) {
            if (!in_array($column, $columns, true)) {
                Db::execute("ALTER TABLE `{$table}` {$definition}");
            }
        }

        // game_flow 口径变更（并入合约/升级流水），同步修正列注释
        $gameFlow = Db::query("SHOW FULL COLUMNS FROM `{$table}` LIKE 'game_flow'");
        if (($gameFlow[0]['Comment'] ?? '') !== '游戏流水(开箱+对战+合约+升级)') {
            Db::execute("ALTER TABLE `{$table}` MODIFY COLUMN `game_flow` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '游戏流水(开箱+对战+合约+升级)'");
        }
    }

    /**
     * 构建指定日期的新人用户统计数据（仅当日注册的用户，每人每日一条）
     * 口径与 UserDailyStatisticsService 保持一致
     * @param string $date Y-m-d 格式日期
     */
    public static function buildDailyStatistics(string $date): void
    {
        self::ensureTable();
        self::ensureColumns();

        $dateStart = $date . ' 00:00:00';
        $dateEnd   = $date . ' 23:59:59';

        // 仅获取当日注册的普通用户（新人）
        $userIds = Db::name('user')
            ->where('type', 1)
            ->whereTime('join_time', 'between', [$dateStart, $dateEnd])
            ->column('id');

        if (empty($userIds)) {
            // 当日无新人注册，清空该日数据后返回
            self::saveRecords($date, []);
            return;
        }

        // 开箱流水（抽奖花费）
        $boxOrders = Db::name('box_order')
            ->whereIn('user_id', $userIds)
            ->whereTime('create_time', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(pay_price)', 'user_id');

        // 抽出物品金额
        $boxOrderLogs = Db::name('box_order_log')
            ->whereIn('user_id', $userIds)
            ->whereTime('create_time', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(goods_price)', 'user_id');

        // 对战流水（只统计已结束的房间；进行中/等待加入/对战失败的投入不计入流水）
        $battles = Db::name('battles_user')->alias('bu')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereIn('bu.user_id', $userIds)
            ->whereTime('bu.create_time', 'between', [$dateStart, $dateEnd])
            ->group('bu.user_id')
            ->column('SUM(bu.battles_amount) AS battle_amount', 'bu.user_id');

        // 合约流水（总投入）
        $contracts = Db::name('contract_log')
            ->whereIn('user_id', $userIds)
            ->whereTime('created_at', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(invest)', 'user_id');

        // 升级流水（总投入）
        $upgrades = Db::name('upgrade_log')
            ->whereIn('user_id', $userIds)
            ->whereTime('created_at', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(invest)', 'user_id');

        // 充值金额（status=1 表示成功）
        $recharges = Db::name('payx_order')
            ->whereIn('user_id', $userIds)
            ->where('status', 1)
            ->whereTime('created_at', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(amount)', 'user_id');

        // 取货金额（当日发起的取回申请，含提取中与后续被驳回的，驳回部分另记取消提货）
        $pickups = Db::name('goods_recovery')
            ->whereIn('user_id', $userIds)
            ->whereTime('create_time', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(recovery_price)', 'user_id');

        // 当日取消提货金额（同一批申请中已审核失败/订单已取消的部分，饰品已退回背包）
        $cancelPickups = Db::name('goods_recovery')
            ->whereIn('user_id', $userIds)
            ->whereIn('status', [-1, 4])
            ->whereTime('create_time', 'between', [$dateStart, $dateEnd])
            ->group('user_id')
            ->column('SUM(recovery_price)', 'user_id');

        // 背包平台币快照（user_business.amount）
        $userBusiness = Db::name('user_business')
            ->whereIn('id', $userIds)
            ->column('amount', 'id');

        // 背包饰品金额快照（未售出、未取货的饰品）
        $userBags = Db::name('user_bag')
            ->whereIn('user_id', $userIds)
            ->where('is_sell', 0)
            ->whereIn('take_delivery', [0, 1, 3])
            ->group('user_id')
            ->column('SUM(goods_price)', 'user_id');

        // 前日资产总值（新人注册当天通常无前日数据，此处仍按同一用户在本表的前日快照取）
        $prevDate  = date('Y-m-d', strtotime($date . ' -1 day'));
        $prevStats = Db::name('new_user_daily_statistics')
            ->where('date', $prevDate)
            ->whereIn('user_id', $userIds)
            ->column('total_asset', 'user_id');

        $records = [];
        foreach ($userIds as $userId) {
            $gameFlowBox        = round((float)($boxOrders[$userId] ?? 0), 2);
            $gameFlowBattle     = round((float)($battles[$userId] ?? 0), 2);
            $gameFlowContract   = round((float)($contracts[$userId] ?? 0), 2);
            $gameFlowUpgrade    = round((float)($upgrades[$userId] ?? 0), 2);
            $gameFlow           = round($gameFlowBox + $gameFlowBattle + $gameFlowContract + $gameFlowUpgrade, 2);
            $rechargeAmount     = round((float)($recharges[$userId] ?? 0), 2);
            $bagCoinAmount      = round((float)($userBusiness[$userId] ?? 0), 2);
            $bagGoodsAmount     = round((float)($userBags[$userId] ?? 0), 2);
            $bagAmount          = round($bagCoinAmount + $bagGoodsAmount, 2);
            $pickupAmount       = round((float)($pickups[$userId] ?? 0), 2);
            $cancelPickupAmount = round((float)($cancelPickups[$userId] ?? 0), 2);
            $withdrawableAmount = $bagCoinAmount;
            $totalAsset         = $bagAmount;
            $prevTotalAsset     = round((float)($prevStats[$userId] ?? 0), 2);
            // 总盈亏 = 当日资产总值 - 前日资产总值 - (当日充值 - 当日提货 + 当日取消提货)
            $totalProfitLoss    = round($totalAsset - $prevTotalAsset - ($rechargeAmount - $pickupAmount + $cancelPickupAmount), 2);
            $lotteryCost        = $gameFlowBox;
            $lotteryIncome      = round((float)($boxOrderLogs[$userId] ?? 0), 2);
            // 抽奖盈亏 = 抽奖花费 - 抽出物品金额
            $lotteryProfitLoss  = round($lotteryCost - $lotteryIncome, 2);

            $records[] = [
                'user_id'             => $userId,
                'date'                => $date,
                'game_flow_box'       => $gameFlowBox,
                'game_flow_battle'    => $gameFlowBattle,
                'game_flow_contract'  => $gameFlowContract,
                'game_flow_upgrade'   => $gameFlowUpgrade,
                'game_flow'           => $gameFlow,
                'recharge_amount'     => $rechargeAmount,
                'bag_coin_amount'     => $bagCoinAmount,
                'bag_goods_amount'    => $bagGoodsAmount,
                'bag_amount'          => $bagAmount,
                'pickup_amount'       => $pickupAmount,
                'cancel_pickup_amount' => $cancelPickupAmount,
                'withdrawable_amount' => $withdrawableAmount,
                'total_asset'         => $totalAsset,
                'prev_total_asset'    => $prevTotalAsset,
                'total_profit_loss'   => $totalProfitLoss,
                'lottery_cost'        => $lotteryCost,
                'lottery_income'      => $lotteryIncome,
                'lottery_profit_loss' => $lotteryProfitLoss,
            ];
        }

        self::saveRecords($date, $records);
    }

    /**
     * 写入指定日期的新人统计记录
     * 唯一键 uk_user_date 冲突时整行覆盖，避免先删后插造成查询空窗；
     * 已不再是当日新人的残留行在同一次事务内清理。
     * @param string $date
     * @param array  $records
     */
    private static function saveRecords(string $date, array $records): void
    {
        $prefix    = config('thinkorm.connections.mysql.prefix', 'aa_');
        $duplicate = [
            'game_flow_box', 'game_flow_battle', 'game_flow_contract', 'game_flow_upgrade', 'game_flow',
            'recharge_amount', 'bag_coin_amount', 'bag_goods_amount', 'bag_amount',
            'pickup_amount', 'cancel_pickup_amount', 'withdrawable_amount',
            'total_asset', 'prev_total_asset',
            'total_profit_loss', 'lottery_cost', 'lottery_income', 'lottery_profit_loss',
        ];

        Db::transaction(function () use ($date, $records, $prefix, $duplicate) {
            // 清理注册日期已不属于当日（或已不是普通用户）的残留行
            Db::execute(
                "DELETE s FROM `{$prefix}new_user_daily_statistics` s
                 LEFT JOIN `{$prefix}user` u
                   ON u.id = s.user_id AND u.type = 1 AND DATE(u.join_time) = s.date
                 WHERE s.date = ? AND u.id IS NULL",
                [$date]
            );

            // 分批写入，每批 500 条
            foreach (array_chunk($records, 500) as $chunk) {
                Db::name('new_user_daily_statistics')->duplicate($duplicate)->insertAll($chunk);
            }
        });
    }
}
