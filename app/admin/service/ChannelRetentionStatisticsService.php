<?php

namespace app\admin\service;

/**
 * 渠道每日留存统计（逻辑与 RetentionStatisticsService 一致，仅按注册渠道 channel_code 拆分维度）
 * 存储过程带基准日参数 p_date：
 *   1) 注册当天落行：以 p_date 为注册日，按渠道写入 register_date=p_date 各渠道行的新增注册数（四档默认 0）；
 *   2) 四个留存档：以 p_date 为观测基准向前推 1/3/7/30 天得到查询日期，按渠道统计「查询日期注册 且 p_date 当天登录」
 *      的用户数为 retention_Nd_count，UPDATE 到 register_date=查询日期 对应渠道的行上。
 * 留存率不入库，由前端/导出用 留存数/新增注册数 实时计算；仅统计有渠道码（channel_code 非空非 NULL）的注册用户，
 * 无渠道码（自然注册）不建行、不参与统计。
 * 登录行为复用现有登录记录表 aa_user_login（user_id + date 唯一）。
 */
class ChannelRetentionStatisticsService
{
    /**
     * 渠道留存统计存储过程名称（含表前缀，保证同库唯一）
     */
    public static function procedureName(): string
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        return $prefix . 'sp_user_channel_retention_statistics';
    }

    /**
     * 按基准日期构建渠道留存统计（写入/更新 p_date 前 1/3/7/30 天各注册渠道队列的对应留存档）
     * @param string|null $date 基准(观测)日期 Y-m-d，默认今天
     */
    public static function build(?string $date = null): void
    {
        self::ensureTable();
        RetentionStatisticsService::ensureLoginTable();
        self::ensureProcedure();

        $date = $date ?: date('Y-m-d');
        \think\facade\Db::execute('CALL `' . self::procedureName() . '`(?)', [$date]);
    }

    /**
     * 全量回填：从最早注册日到今天，逐个基准日调用存储过程
     * 使每个渠道注册队列先落注册数行，1/3/7/30 日留存再按已到达的观测日逐日补齐
     */
    public static function rebuildAll(): void
    {
        self::ensureTable();
        RetentionStatisticsService::ensureLoginTable();
        self::ensureProcedure();

        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $rows   = \think\facade\Db::query("SELECT MIN(DATE(join_time)) AS d FROM `{$prefix}user` WHERE type = 1");
        $min    = $rows[0]['d'] ?? null;
        if (empty($min) || $min === 'NULL') {
            return;
        }

        $proc  = self::procedureName();
        $start = strtotime($min);
        $end   = strtotime(date('Y-m-d'));
        for ($ts = $start; $ts <= $end; $ts += 86400) {
            \think\facade\Db::execute('CALL `' . $proc . '`(?)', [date('Y-m-d', $ts)]);
        }
    }

    /**
     * 确保渠道留存统计表存在
     */
    public static function ensureTable(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}user_channel_retention_statistics` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `register_date` date NOT NULL COMMENT '注册日期',
            `channel_code` varchar(200) NOT NULL COMMENT '注册渠道码(仅统计有渠道码的注册)',
            `new_user_count` int unsigned NOT NULL DEFAULT '0' COMMENT '新增注册用户数',
            `retention_1d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '次日留存用户数(注册次日有登陆)',
            `retention_3d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '3日留存用户数(注册后第4天有登陆)',
            `retention_7d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '7日留存用户数(注册后第8天有登陆)',
            `retention_30d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '30日留存用户数(注册后第31天有登陆)',
            `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_register_date_channel` (`register_date`,`channel_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户渠道每日留存统计(按注册日期+渠道)'";
        \think\facade\Db::execute($sql);
    }

    /**
     * 重建渠道留存统计存储过程（带基准日期参数 p_date），口径同留存统计，全部按 channel_code 分组：
     *   ① 注册当天落行：各渠道 register_date=p_date 行写入当天该渠道新增注册数（四档默认 0，行已存在则只刷新注册数）；
     *   ② N ∈ {1,3,7,30}：查询日期 = p_date - N 天，「基准日登录且在查询日期注册」的该渠道用户数 = retention_Nd_count，
     *      将该值更新到 register_date=查询日期 对应渠道的记录上（留存率不入库，前端/导出现算），
     *      行不存在时仅当该渠道当日确有注册才兜底插入完整行（登录数 LEFT JOIN 兜 0）。
     * 两段均限定 channel_code 非空非 NULL：无渠道码（自然注册）的用户不处理。
     */
    private static function ensureProcedure(): void
    {
        $prefix  = config('thinkorm.connections.mysql.prefix', 'aa_');
        $table   = $prefix . 'user_channel_retention_statistics';
        $login   = RetentionStatisticsService::loginTableName();
        $user    = $prefix . 'user';
        $proc    = self::procedureName();
        \think\facade\Db::execute("DROP PROCEDURE IF EXISTS `{$proc}`");

        // ① 注册当天落行：按渠道分组，仅统计有渠道码的注册，当日无注册的渠道不建行
        $regDay = "
        INSERT INTO `{$table}` (`register_date`, `channel_code`, `new_user_count`)
        SELECT p_date, channel_code, COUNT(*)
        FROM `{$user}`
        WHERE type = 1 AND DATE(join_time) = p_date
          AND channel_code IS NOT NULL AND channel_code <> ''
        GROUP BY channel_code
        ON DUPLICATE KEY UPDATE
            `new_user_count` = VALUES(`new_user_count`);";

        // ② 四个留存档：基准日登录且查询日注册的用户数按渠道 UPDATE（登录数 LEFT JOIN 兜 0），同样排除无渠道码注册
        $body = static function (int $n) use ($table, $user, $login) {
            $col = "retention_{$n}d_count";
            return "
        INSERT INTO `{$table}` (`register_date`, `channel_code`, `new_user_count`, `{$col}`)
        SELECT
            (p_date - INTERVAL {$n} DAY),
            s.channel_code,
            s.reg_count,
            IFNULL(t.rt_count, 0)
        FROM
            (SELECT channel_code, COUNT(*) AS reg_count
               FROM `{$user}`
              WHERE type = 1 AND DATE(join_time) = (p_date - INTERVAL {$n} DAY)
                AND channel_code IS NOT NULL AND channel_code <> ''
              GROUP BY channel_code) s
            LEFT JOIN
            (SELECT u.channel_code, COUNT(*) AS rt_count
               FROM `{$user}` u
              INNER JOIN `{$login}` l ON l.user_id = u.id AND l.date = p_date
              WHERE u.type = 1 AND DATE(u.join_time) = (p_date - INTERVAL {$n} DAY)
                AND u.channel_code IS NOT NULL AND u.channel_code <> ''
              GROUP BY u.channel_code) t ON t.channel_code = s.channel_code
        WHERE s.reg_count > 0
        ON DUPLICATE KEY UPDATE
            `{$col}` = VALUES(`{$col}`);";
        };

        $sql = "CREATE PROCEDURE `{$proc}`(IN p_date DATE)
        BEGIN" . $regDay . $body(1) . $body(3) . $body(7) . $body(30) . "
        END";
        \think\facade\Db::execute($sql);
    }
}
