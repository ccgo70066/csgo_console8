<?php

namespace app\admin\service;

use app\Constant\BattleConstant;
use think\facade\Db;

/**
 * 活动详情统计（按箱子）每日快照服务
 *
 * 口径说明：
 *  - 统计范围：仅普通用户（user.type = 1），主播/后台账号等其它类型用户的流水一律排除
 *  - 每天每个箱子每个活动类型一行（activity_type：1=开盒，2=对战）
 *  - 开盒：
 *      收入 = box_order.pay_price（按 box_id 汇总）
 *      产出 = box_order_log.goods_price（按 box_id 汇总）
 *      开出物品 = box_order_log 条数；消费人数 = box_order 去重 user_id
 *  - 对战：
 *      以当日有普通用户开箱记录(battles_log)且已结束（battle.status=3）的对战房间为准
 *      收入 = 房间内普通用户投入(battles_user.battles_amount 之和)，按房间内各箱子
 *             (box_price × box_num) 权重均摊到每个箱子
 *      产出 = 房间内普通用户赢家所得(battles_user.winner_income 之和)，按同一箱权重均摊
 *             （与活动统计 winner_income 口径一致，非开出饰品市场价 goods_price）
 *      开出物品 = battles_log 条数；消费人数 = battles_log 去重 user_id
 *  - 收益 = 收入 - 产出，收益率 = 收益 / 收入 × 100
 */
class ActivityDetailStatisticsService
{
    /** 活动类型：开盒 */
    const TYPE_BOX = 1;
    /** 活动类型：对战 */
    const TYPE_BATTLE = 2;

    public static array $activityTypes = [
        self::TYPE_BOX    => '开盒',
        self::TYPE_BATTLE => '对战',
    ];

    /**
     * 确保统计表存在
     */
    public static function ensureTable(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $sql    = "CREATE TABLE IF NOT EXISTS `{$prefix}activity_box_daily_statistics` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `date` date NOT NULL COMMENT '统计日期',
            `activity_type` tinyint NOT NULL DEFAULT '1' COMMENT '活动类型:1=开盒,2=对战',
            `box_id` int NOT NULL DEFAULT '0' COMMENT '箱子ID',
            `box_name` varchar(200) NOT NULL DEFAULT '' COMMENT '箱子名称',
            `category_id` int NOT NULL DEFAULT '0' COMMENT '箱子分类ID',
            `category_name` varchar(100) NOT NULL DEFAULT '' COMMENT '箱子分类名称',
            `consumer_count` int NOT NULL DEFAULT '0' COMMENT '消费人数',
            `open_goods_count` int NOT NULL DEFAULT '0' COMMENT '开出物品总计',
            `income_total` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '收入总计',
            `output_total` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '产出总计',
            `profit` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '收益(收入-产出)',
            `profit_rate` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '收益率(%)',
            `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_date_type_box` (`date`, `activity_type`, `box_id`),
            KEY `idx_date` (`date`),
            KEY `idx_box` (`box_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动详情统计(按箱子每日)'";
        Db::execute($sql);
    }

    /**
     * 构建指定日期的活动详情统计数据
     * 调用约定：指标均按流水时间聚合、可重复回算，当日数据由定时任务每 10 分钟重跑，
     * 前一日由凌晨任务做一次最终重建后即为固定数据。
     * @param string $date Y-m-d 格式日期
     */
    public static function buildDailyStatistics(string $date): void
    {
        self::ensureTable();

        $dateStart = $date . ' 00:00:00';
        $dateEnd   = $date . ' 23:59:59';

        // 首日基准：本表无早于当日的历史数据时，当日作为第一天基准，聚合范围覆盖当日及之前的全部流水
        $hasPrevDay = Db::name('activity_box_daily_statistics')->where('date', '<', $date)->count() > 0;
        $flowStart  = $hasPrevDay ? $dateStart : '1970-01-01 00:00:00';

        $boxStats    = self::buildBoxStats($flowStart, $dateEnd);
        $battleStats = self::buildBattleStats($flowStart, $dateEnd);

        // 收集所有箱子ID，统一补充名称与分类
        $boxIds = array_unique(array_merge(array_keys($boxStats), array_keys($battleStats)));
        $boxInfo = self::getBoxInfo($boxIds);

        $records = [];
        foreach ([self::TYPE_BOX => $boxStats, self::TYPE_BATTLE => $battleStats] as $type => $stats) {
            foreach ($stats as $boxId => $row) {
                $info          = $boxInfo[$boxId] ?? ['name' => '', 'category_id' => 0, 'category_name' => ''];
                $income        = round($row['income'], 2);
                $output        = round($row['output'], 2);
                $profit        = round($income - $output, 2);
                $rate          = $income > 0 ? round($profit / $income * 100, 2) : 0.00;
                $records[]     = [
                    'date'             => $date,
                    'activity_type'    => $type,
                    'box_id'           => $boxId,
                    'box_name'         => $info['name'],
                    'category_id'      => $info['category_id'],
                    'category_name'    => $info['category_name'],
                    'consumer_count'   => (int)$row['consumer'],
                    'open_goods_count' => (int)$row['goods_num'],
                    'income_total'     => $income,
                    'output_total'     => $output,
                    'profit'           => $profit,
                    'profit_rate'      => $rate,
                ];
            }
        }

        self::saveRecords($date, $records);
    }

    /**
     * 写入指定日期的活动详情统计
     * 唯一键 uk_date_type_box 冲突时整行覆盖，避免先删后插造成查询空窗；
     * 流水被删除导致箱子不再属于当日的残留行，在同一次事务内清理。
     * @param string $date
     * @param array  $records
     */
    private static function saveRecords(string $date, array $records): void
    {
        $prefix    = config('thinkorm.connections.mysql.prefix', 'aa_');
        $duplicate = [
            'box_name', 'category_id', 'category_name', 'consumer_count',
            'open_goods_count', 'income_total', 'output_total', 'profit', 'profit_rate',
        ];

        Db::transaction(function () use ($date, $records, $prefix, $duplicate) {
            if (empty($records)) {
                Db::name('activity_box_daily_statistics')->where('date', $date)->delete();
                return;
            }

            $tuples = [];
            $bind   = [$date];
            foreach ($records as $record) {
                $tuples[] = '(?, ?)';
                $bind[]   = $record['activity_type'];
                $bind[]   = $record['box_id'];
            }
            Db::execute(
                "DELETE FROM `{$prefix}activity_box_daily_statistics`
                 WHERE `date` = ? AND (`activity_type`, `box_id`) NOT IN (" . implode(', ', $tuples) . ")",
                $bind
            );

            foreach (array_chunk($records, 500) as $chunk) {
                Db::name('activity_box_daily_statistics')->duplicate($duplicate)->insertAll($chunk);
            }
        });
    }

    /**
     * 开盒：按箱子聚合
     * @return array [box_id => ['consumer','goods_num','income','output']]
     */
    private static function buildBoxStats(string $dateStart, string $dateEnd): array
    {
        $stats = [];

        // 收入 + 消费人数：box_order（仅普通用户）
        $orders = Db::name('box_order')->alias('o')
            ->join('user u', 'u.id = o.user_id AND u.type = 1')
            ->whereTime('o.create_time', 'between', [$dateStart, $dateEnd])
            ->group('o.box_id')
            ->column('o.box_id, COUNT(DISTINCT o.user_id) AS consumer, SUM(o.pay_price) AS income', 'o.box_id');
        foreach ($orders as $boxId => $row) {
            $stats[$boxId] = self::emptyRow();
            $stats[$boxId]['consumer'] = (int)$row['consumer'];
            $stats[$boxId]['income']   = (float)$row['income'];
        }

        // 产出 + 开出物品：box_order_log（仅普通用户）
        $logs = Db::name('box_order_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->whereTime('l.create_time', 'between', [$dateStart, $dateEnd])
            ->group('l.box_id')
            ->column('l.box_id, COUNT(*) AS goods_num, SUM(l.goods_price) AS output', 'l.box_id');
        foreach ($logs as $boxId => $row) {
            if (!isset($stats[$boxId])) {
                $stats[$boxId] = self::emptyRow();
            }
            $stats[$boxId]['goods_num'] = (int)$row['goods_num'];
            $stats[$boxId]['output']    = (float)$row['output'];
        }

        return $stats;
    }

    /**
     * 对战：按箱子聚合（收入、产出均按房间内箱子权重均摊）
     * @return array [box_id => ['consumer','goods_num','income','output']]
     */
    private static function buildBattleStats(string $dateStart, string $dateEnd): array
    {
        $stats = [];

        // 开出物品 + 消费人数：battles_log（仅普通用户、仅已结束的房间）；产出改按赢家所得均摊，不再取 goods_price
        $logs = Db::name('battles_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->join('battle b', 'b.id = l.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('l.create_time', 'between', [$dateStart, $dateEnd])
            ->group('l.box_id')
            ->column('l.box_id, COUNT(*) AS goods_num, COUNT(DISTINCT l.user_id) AS consumer', 'l.box_id');
        foreach ($logs as $boxId => $row) {
            $stats[$boxId]                 = self::emptyRow();
            $stats[$boxId]['goods_num']    = (int)$row['goods_num'];
            $stats[$boxId]['consumer']     = (int)$row['consumer'];
        }

        // 收入/产出均摊：以当日有普通用户开箱记录且已结束的对战房间为准
        $battlesIds = Db::name('battles_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->join('battle b', 'b.id = l.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('l.create_time', 'between', [$dateStart, $dateEnd])
            ->distinct(true)
            ->column('l.battles_id');
        if (!empty($battlesIds)) {
            $incomeByBox = self::allocateBattleAmount($battlesIds, 'battles_amount');
            $outputByBox = self::allocateBattleAmount($battlesIds, 'winner_income');
            foreach ($incomeByBox as $boxId => $income) {
                if (!isset($stats[$boxId])) {
                    $stats[$boxId] = self::emptyRow();
                }
                $stats[$boxId]['income'] = $income;
            }
            foreach ($outputByBox as $boxId => $output) {
                if (!isset($stats[$boxId])) {
                    $stats[$boxId] = self::emptyRow();
                }
                $stats[$boxId]['output'] = $output;
            }
        }

        return $stats;
    }

    /**
     * 将每个对战房间普通用户的指定字段(battles_user 聚合值)按房间内箱子权重(box_price×box_num)均摊
     * @param array  $battlesIds
     * @param string $field 仅支持 battles_amount(收入) / winner_income(产出)
     * @return array [box_id => 累计均摊值]
     */
    private static function allocateBattleAmount(array $battlesIds, string $field): array
    {
        if (!in_array($field, ['battles_amount', 'winner_income'], true)) {
            throw new \InvalidArgumentException('不支持的均摊字段: ' . $field);
        }

        // 每个房间的字段合计（仅普通用户、仅已结束的房间）
        $roomAmount = Db::name('battles_user')->alias('bu')
            ->join('user u', 'u.id = bu.user_id AND u.type = 1')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereIn('bu.battles_id', $battlesIds)
            ->group('bu.battles_id')
            ->column('SUM(bu.' . $field . ') AS room_amount', 'bu.battles_id');

        // 房间内箱子权重
        $roomBoxes = Db::name('battles_box')
            ->whereIn('battles_id', $battlesIds)
            ->field('battles_id, box_id, box_price, box_num')
            ->select()
            ->toArray();

        $weightByRoom = [];
        foreach ($roomBoxes as $b) {
            $weight            = (float)$b['box_price'] * max((int)$b['box_num'], 0);
            $weightByRoom[$b['battles_id']][] = ['box_id' => (int)$b['box_id'], 'weight' => $weight];
        }

        $amountByBox = [];
        foreach ($weightByRoom as $battlesId => $boxes) {
            $amount = (float)($roomAmount[$battlesId] ?? 0);
            $total  = array_sum(array_column($boxes, 'weight'));
            if ($amount <= 0 || $total <= 0) {
                continue;
            }
            foreach ($boxes as $box) {
                $share = $amount * ($box['weight'] / $total);
                $amountByBox[$box['box_id']] = ($amountByBox[$box['box_id']] ?? 0) + $share;
            }
        }

        return $amountByBox;
    }

    /**
     * 批量获取箱子名称与分类名称
     * @param array $boxIds
     * @return array [box_id => ['name','category_id','category_name']]
     */
    private static function getBoxInfo(array $boxIds): array
    {
        if (empty($boxIds)) {
            return [];
        }
        $boxes = Db::name('box')
            ->whereIn('id', $boxIds)
            ->column('id, name, category_id', 'id');

        $categoryIds = array_unique(array_filter(array_column($boxes, 'category_id')));
        $categories  = $categoryIds
            ? Db::name('box_category')->whereIn('id', $categoryIds)->column('name', 'id')
            : [];

        $info = [];
        foreach ($boxes as $boxId => $box) {
            $info[$boxId] = [
                'name'          => $box['name'] ?? '',
                'category_id'   => (int)($box['category_id'] ?? 0),
                'category_name' => $categories[$box['category_id']] ?? '',
            ];
        }
        return $info;
    }

    /**
     * 空统计行
     */
    private static function emptyRow(): array
    {
        return ['consumer' => 0, 'goods_num' => 0, 'income' => 0.0, 'output' => 0.0];
    }
}
