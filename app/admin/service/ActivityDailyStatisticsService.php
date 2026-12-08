<?php

namespace app\admin\service;

use app\Constant\BattleConstant;
use think\facade\Db;

/**
 * 活动统计（开盒 / 对战 / 合约 / 升级）每日快照服务
 *
 * 口径说明：
 *  - 统计范围：仅普通用户（user.type = 1），主播/后台账号等其它类型用户的流水一律排除
 *  - 每天每个活动类型一行（activity_type：1=开盒，2=对战，3=合约，4=升级）
 *  - 开盒：收入=box_order.pay_price，产出=box_order_log.goods_price，开出物品=box_order_log 条数
 *  - 对战：收入=battles_user.battles_amount，产出=battles_user.winner_income（与活动详情逐箱均摊口径一致），开出物品=battles_log 条数
 *    且只统计已结束（battle.status=3）的对战房间
 *  - 合约：收入=contract_log.invest，产出=contract_log.price，开出物品=contract_log 条数
 *  - 升级：收入=upgrade_log.invest，产出=upgrade_log.price，开出物品=upgrade_log 条数
 *  - 收益=收入-产出，平台收益率=收益/收入*100
 */
class ActivityDailyStatisticsService
{
    /** 活动类型：开盒 */
    const TYPE_BOX = 1;
    /** 活动类型：对战 */
    const TYPE_BATTLE = 2;
    /** 活动类型：合约 */
    const TYPE_CONTRACT = 3;
    /** 活动类型：升级 */
    const TYPE_UPGRADE = 4;

    public static array $activityTypes = [
        self::TYPE_BOX      => '开盒',
        self::TYPE_BATTLE   => '对战',
        self::TYPE_CONTRACT => '合约',
        self::TYPE_UPGRADE  => '升级',
    ];

    /**
     * 确保统计表存在
     */
    public static function ensureTable(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $sql    = "CREATE TABLE IF NOT EXISTS `{$prefix}activity_daily_statistics` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `date` date NOT NULL COMMENT '统计日期',
            `activity_type` tinyint NOT NULL DEFAULT '1' COMMENT '活动类型:1=开盒,2=对战,3=合约,4=升级',
            `consumer_count` int NOT NULL DEFAULT '0' COMMENT '消费人数',
            `open_goods_count` int NOT NULL DEFAULT '0' COMMENT '开出物品数量',
            `income_total` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '收入共计',
            `output_total` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '产出共计',
            `profit` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '收益(收入-产出)',
            `profit_rate` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '平台收益率(%)',
            `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_date_type` (`date`, `activity_type`),
            KEY `idx_date` (`date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='活动每日数据统计'";
        Db::execute($sql);
    }

    /**
     * 存量表 activity_type 列注释对齐新增的合约/升级类型
     */
    public static function ensureColumns(): void
    {
        $prefix  = config('thinkorm.connections.mysql.prefix', 'aa_');
        $table   = $prefix . 'activity_daily_statistics';
        $comment = '活动类型:1=开盒,2=对战,3=合约,4=升级';
        $column  = Db::query("SHOW FULL COLUMNS FROM `{$table}` LIKE 'activity_type'");
        if (($column[0]['Comment'] ?? '') !== $comment) {
            Db::execute("ALTER TABLE `{$table}` MODIFY COLUMN `activity_type` tinyint NOT NULL DEFAULT '1' COMMENT '{$comment}'");
        }
    }

    /**
     * 构建指定日期的活动统计数据
     * 调用约定：指标均按流水时间聚合、可重复回算，当日数据由定时任务每 10 分钟重跑，
     * 前一日由凌晨任务做一次最终重建后即为固定数据。
     * @param string $date Y-m-d 格式日期
     */
    public static function buildDailyStatistics(string $date): void
    {
        self::ensureTable();
        self::ensureColumns();

        $dateStart = $date . ' 00:00:00';
        $dateEnd   = $date . ' 23:59:59';

        // 首日基准：本表无早于当日的历史数据时，当日作为第一天基准，聚合范围覆盖当日及之前的全部流水
        $hasPrevDay = Db::name('activity_daily_statistics')->where('date', '<', $date)->count() > 0;
        $flowStart  = $hasPrevDay ? $dateStart : '1970-01-01 00:00:00';

        // 开盒统计（仅普通用户）
        $boxConsumer = Db::name('box_order')->alias('o')
            ->join('user u', 'u.id = o.user_id AND u.type = 1')
            ->whereTime('o.create_time', 'between', [$flowStart, $dateEnd])
            ->count('DISTINCT o.user_id');
        $boxIncome   = (float)Db::name('box_order')->alias('o')
            ->join('user u', 'u.id = o.user_id AND u.type = 1')
            ->whereTime('o.create_time', 'between', [$flowStart, $dateEnd])
            ->sum('o.pay_price');
        $boxGoodsNum = Db::name('box_order_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->whereTime('l.create_time', 'between', [$flowStart, $dateEnd])
            ->count();
        $boxOutput   = (float)Db::name('box_order_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->whereTime('l.create_time', 'between', [$flowStart, $dateEnd])
            ->sum('l.goods_price');

        // 对战统计（仅普通用户，且只统计已结束的房间；进行中/等待加入/对战失败的不计入）
        $battleConsumer = Db::name('battles_user')->alias('bu')
            ->join('user u', 'u.id = bu.user_id AND u.type = 1')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('bu.create_time', 'between', [$flowStart, $dateEnd])
            ->count('DISTINCT bu.user_id');
        $battleIncome   = (float)Db::name('battles_user')->alias('bu')
            ->join('user u', 'u.id = bu.user_id AND u.type = 1')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('bu.create_time', 'between', [$flowStart, $dateEnd])
            ->sum('bu.battles_amount');
        $battleGoodsNum = Db::name('battles_log')->alias('l')
            ->join('user u', 'u.id = l.user_id AND u.type = 1')
            ->join('battle b', 'b.id = l.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('l.create_time', 'between', [$flowStart, $dateEnd])
            ->count();
        // 产出：普通用户赢家所得 winner_income（用户确认口径：产出按赢家所得计，活动详情逐箱按箱权重均摊同一值）
        $battleOutput   = (float)Db::name('battles_user')->alias('bu')
            ->join('user u', 'u.id = bu.user_id AND u.type = 1')
            ->join('battle b', 'b.id = bu.battles_id AND b.status = ' . BattleConstant::STATUS_ENDED)
            ->whereTime('bu.create_time', 'between', [$flowStart, $dateEnd])
            ->sum('bu.winner_income');

        // 合约统计（仅普通用户；收入=总投入 invest，产出=获得饰品价值 price）
        $contractConsumer = Db::name('contract_log')->alias('cl')
            ->join('user u', 'u.id = cl.user_id AND u.type = 1')
            ->whereTime('cl.created_at', 'between', [$flowStart, $dateEnd])
            ->count('DISTINCT cl.user_id');
        $contractIncome   = (float)Db::name('contract_log')->alias('cl')
            ->join('user u', 'u.id = cl.user_id AND u.type = 1')
            ->whereTime('cl.created_at', 'between', [$flowStart, $dateEnd])
            ->sum('cl.invest');
        $contractGoodsNum = Db::name('contract_log')->alias('cl')
            ->join('user u', 'u.id = cl.user_id AND u.type = 1')
            ->whereTime('cl.created_at', 'between', [$flowStart, $dateEnd])
            ->count();
        $contractOutput   = (float)Db::name('contract_log')->alias('cl')
            ->join('user u', 'u.id = cl.user_id AND u.type = 1')
            ->whereTime('cl.created_at', 'between', [$flowStart, $dateEnd])
            ->sum('cl.price');

        // 升级统计（仅普通用户；收入=总投入 invest，产出=获得饰品价值 price）
        $upgradeConsumer = Db::name('upgrade_log')->alias('ul')
            ->join('user u', 'u.id = ul.user_id AND u.type = 1')
            ->whereTime('ul.created_at', 'between', [$flowStart, $dateEnd])
            ->count('DISTINCT ul.user_id');
        $upgradeIncome   = (float)Db::name('upgrade_log')->alias('ul')
            ->join('user u', 'u.id = ul.user_id AND u.type = 1')
            ->whereTime('ul.created_at', 'between', [$flowStart, $dateEnd])
            ->sum('ul.invest');
        $upgradeGoodsNum = Db::name('upgrade_log')->alias('ul')
            ->join('user u', 'u.id = ul.user_id AND u.type = 1')
            ->whereTime('ul.created_at', 'between', [$flowStart, $dateEnd])
            ->count();
        $upgradeOutput   = (float)Db::name('upgrade_log')->alias('ul')
            ->join('user u', 'u.id = ul.user_id AND u.type = 1')
            ->whereTime('ul.created_at', 'between', [$flowStart, $dateEnd])
            ->sum('ul.price');

        $records = [
            self::makeRecord($date, self::TYPE_BOX, (int)$boxConsumer, (int)$boxGoodsNum, $boxIncome, $boxOutput),
            self::makeRecord($date, self::TYPE_BATTLE, (int)$battleConsumer, (int)$battleGoodsNum, $battleIncome, $battleOutput),
            self::makeRecord($date, self::TYPE_CONTRACT, (int)$contractConsumer, (int)$contractGoodsNum, $contractIncome, $contractOutput),
            self::makeRecord($date, self::TYPE_UPGRADE, (int)$upgradeConsumer, (int)$upgradeGoodsNum, $upgradeIncome, $upgradeOutput),
        ];

        self::saveRecords($records);
    }

    /**
     * 写入指定日期的活动统计
     * 唯一键 uk_date_type 冲突时整行覆盖，避免先删后插造成查询空窗
     * @param array $records
     */
    private static function saveRecords(array $records): void
    {
        $duplicate = [
            'consumer_count', 'open_goods_count', 'income_total',
            'output_total', 'profit', 'profit_rate',
        ];

        Db::transaction(function () use ($records, $duplicate) {
            foreach (array_chunk($records, 500) as $chunk) {
                Db::name('activity_daily_statistics')->duplicate($duplicate)->insertAll($chunk);
            }
        });
    }

    /**
     * 组装一行统计记录
     */
    private static function makeRecord(string $date, int $type, int $consumer, int $goodsNum, float $income, float $output): array
    {
        $income = round($income, 2);
        $output = round($output, 2);
        $profit = round($income - $output, 2);
        $rate   = $income > 0 ? round($profit / $income * 100, 2) : 0.00;

        return [
            'date'             => $date,
            'activity_type'    => $type,
            'consumer_count'   => $consumer,
            'open_goods_count' => $goodsNum,
            'income_total'     => $income,
            'output_total'     => $output,
            'profit'           => $profit,
            'profit_rate'      => $rate,
        ];
    }
}
