<?php

namespace app\admin\service;

use support\Log;
use think\facade\Db;

/**
 * 用户留存统计
 * 存储过程带基准日参数 p_date：
 *   1) 注册当天落行：以 p_date 为注册日写入 register_date=p_date 行的新增注册数（四档默认 0）；
 *   2) 四个留存档：以 p_date 为观测基准向前推 1/3/7/30 天得到查询日期，统计「查询日期注册 且 p_date 当天登录」
 *      的用户数为 retention_Nd_count，UPDATE 到 register_date=查询日期 的行上。
 * 留存率不入库，由前端/导出用 留存数/新增注册数 实时计算。
 * 登录行为取自现有登录记录表 aa_user_login（user_id + date 唯一）；依赖 register_date 唯一键逐观测日写入，不整表清空。
 */
class RetentionStatisticsService
{
    /**
     * 留存统计存储过程名称（含表前缀，保证同库唯一）
     */
    public static function procedureName(): string
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        return $prefix . 'sp_user_retention_statistics';
    }

    /**
     * 登录记录表名（含表前缀，现网已存在：user_id + date 唯一，一天一条）
     */
    public static function loginTableName(): string
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        return $prefix . 'user_login';
    }

    /**
     * 按基准日期构建留存统计（写入/更新 p_date 前 1/3/7/30 天四个注册队列的对应留存档）
     * @param string|null $date 基准(观测)日期 Y-m-d，默认今天
     */
    public static function build(?string $date = null): void
    {
        self::ensureTable();
        self::ensureLoginTable();
        self::ensureProcedure();

        $date = $date ?: date('Y-m-d');
        Db::execute('CALL `' . self::procedureName() . '`(?)', [$date]);
    }

    /**
     * 全量回填：从最早注册日到今天，逐个基准日调用存储过程
     * 使每个注册队列先落注册数行，1/3/7/30 日留存再按已到达的观测日逐日补齐
     */
    public static function rebuildAll(): void
    {
        self::ensureTable();
        self::ensureLoginTable();
        self::ensureProcedure();

        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $rows   = Db::query("SELECT MIN(DATE(join_time)) AS d FROM `{$prefix}user` WHERE type = 1");
        $min    = $rows[0]['d'] ?? null;
        if (empty($min) || $min === 'NULL') {
            return;
        }

        $proc  = self::procedureName();
        $start = strtotime($min);
        $end   = strtotime(date('Y-m-d'));
        for ($ts = $start; $ts <= $end; $ts += 86400) {
            Db::execute('CALL `' . $proc . '`(?)', [date('Y-m-d', $ts)]);
        }
    }

    /**
     * 记录一次用户登陆（登陆成功后调用，表内 user_id + date 唯一，同日重复写入自动忽略）
     * 建表由本方法兜底，写入失败不影响登陆主流程
     * @param int         $userId
     * @param string|null $loginDate 登陆日期(Y-m-d)，默认今天
     * @return void
     */
    public static function recordLogin(int $userId, ?string $loginDate = null): void
    {
        if ($userId <= 0) {
            return;
        }

        $table = self::loginTableName();
        $date  = $loginDate ?: date('Y-m-d');
        $sql   = "INSERT IGNORE INTO `{$table}` (`user_id`, `date`) VALUES (?, ?)";

        try {
            Db::execute($sql, [$userId, $date]);
        } catch (\Throwable $e) {
            // 首次部署时表不存在，兜底建表后重试一次
            try {
                self::ensureLoginTable();
                Db::execute($sql, [$userId, $date]);
            } catch (\Throwable $ex) {
                Log::error('写入用户登陆明细失败 user_id=' . $userId . '：' . $ex->getMessage());
            }
        }
    }

    /**
     * 确保登录记录表存在（与现网 aa_user_login 结构一致，已存在时不做任何变更）
     */
    public static function ensureLoginTable(): void
    {
        $table = self::loginTableName();
        $sql   = "CREATE TABLE IF NOT EXISTS `{$table}` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int DEFAULT '0' COMMENT '用户',
            `date` date DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `user_id` (`user_id`,`date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='登录记录'";
        Db::execute($sql);
    }

    /**
     * 确保留存统计表存在
     */
    private static function ensureTable(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $sql = "CREATE TABLE IF NOT EXISTS `{$prefix}user_retention_statistics` (
            `id` bigint unsigned NOT NULL AUTO_INCREMENT,
            `register_date` date NOT NULL COMMENT '注册日期',
            `new_user_count` int unsigned NOT NULL DEFAULT '0' COMMENT '新增注册用户数',
            `retention_1d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '次日留存用户数(注册次日有登陆)',
            `retention_3d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '3日留存用户数(注册后第4天有登陆)',
            `retention_7d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '7日留存用户数(注册后第8天有登陆)',
            `retention_30d_count` int unsigned NOT NULL DEFAULT '0' COMMENT '30日留存用户数(注册后第31天有登陆)',
            `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_register_date` (`register_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户留存统计(按注册日期)'";
        Db::execute($sql);
    }

    /**
     * 重建留存统计存储过程（带基准日期参数 p_date）
     * 口径：
     *   ① 注册当天落行：register_date=p_date 行写入当天新增注册数（四档默认 0，行已存在则只刷新注册数）；
     *   ② N ∈ {1,3,7,30}：查询日期 = p_date - N 天，「基准日登录且在查询日期注册」的用户数 = retention_Nd_count，
     *      将该值更新到 register_date=查询日期 的记录上（留存率不入库，前端/导出用 留存数/注册数 现算），
     *      行不存在时仅当该日确有注册才兜底插入完整行（不覆盖已存在行的 new_user_count，也不制造空行）。
     */
    private static function ensureProcedure(): void
    {
        $prefix  = config('thinkorm.connections.mysql.prefix', 'aa_');
        $table   = $prefix . 'user_retention_statistics';
        $login   = self::loginTableName();
        $user    = $prefix . 'user';
        $proc    = self::procedureName();
        Db::execute("DROP PROCEDURE IF EXISTS `{$proc}`");

        // ① 注册当天落行：只有新增注册数，四档默认 0（聚合 SELECT 恒返 1 行，无注册也建行）
        $regDay = "
        INSERT INTO `{$table}` (`register_date`, `new_user_count`)
        SELECT p_date, COUNT(*)
        FROM `{$user}`
        WHERE type = 1 AND DATE(join_time) = p_date
        ON DUPLICATE KEY UPDATE
            `new_user_count` = VALUES(`new_user_count`);";

        // ② 四个留存档：基准日登录且查询日注册的用户数，UPDATE 到 register_date=查询日 的行上（不含留存率）
        $body = static function (int $n) use ($table, $user, $login) {
            $col = "retention_{$n}d_count";
            return "
        INSERT INTO `{$table}` (`register_date`, `new_user_count`, `{$col}`)
        SELECT
            (p_date - INTERVAL {$n} DAY),
            s.reg_count,
            t.rt_count
        FROM
            (SELECT COUNT(*) AS reg_count
               FROM `{$user}`
              WHERE type = 1 AND DATE(join_time) = (p_date - INTERVAL {$n} DAY)) s,
            (SELECT COUNT(*) AS rt_count
               FROM `{$user}` u
              INNER JOIN `{$login}` l ON l.user_id = u.id AND l.date = p_date
              WHERE u.type = 1 AND DATE(u.join_time) = (p_date - INTERVAL {$n} DAY)) t
        WHERE s.reg_count > 0
        ON DUPLICATE KEY UPDATE
            `{$col}` = VALUES(`{$col}`);";
        };

        $sql = "CREATE PROCEDURE `{$proc}`(IN p_date DATE)
        BEGIN" . $regDay . $body(1) . $body(3) . $body(7) . $body(30) . "
        END";
        Db::execute($sql);
    }
}
