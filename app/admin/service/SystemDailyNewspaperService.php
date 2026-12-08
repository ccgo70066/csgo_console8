<?php

namespace app\admin\service;

use app\common\ConstDefined\UserBusinessConst;
use support\Log;
use think\facade\Db;

class SystemDailyNewspaperService
{
    public static $recharge = 'recharge:';

    /** Microsoft Clarity 数据导出 API */
    public const CLARITY_API_URL = 'https://www.clarity.ms/export-data/api/v1/project-live-insights';
    private const CLARITY_TOKEN = 'eyJhbGciOiJSUzI1NiIsImtpZCI6IjQ4M0FCMDhFNUYwRDMxNjdEOTRFMTQ3M0FEQTk2RTcyRDkwRUYwRkYiLCJ0eXAiOiJKV1QifQ.eyJqdGkiOiIxYzdmZmM5ZC02YmEyLTQyNmMtYTQzZi1iNjhiODQwNGJkNTciLCJzdWIiOiIzNTE0Mzc4OTc2NjI4NTQ4Iiwic2NvcGUiOiJEYXRhLkV4cG9ydCIsIm5iZiI6MTc5MzI1MjQyNSwiZXhwIjo0OTQ2ODUyNDI1LCJpYXQiOjE3OTMyNTI0MjUsImlzcyI6ImNsYXJpdHkiLCJhdWQiOiJjbGFyaXR5LmRhdGEtZXhwb3J0ZXIifQ.M6TFamW_DnkNvlQbwQBShRa0lngACSuqV7zq3GBpNtLIeP4LWLb52baSIPyzeGcZ550xvx76dUXCBuJCLH4BJeH8fSnFKX_53H-b0azMGZRMewM-c6ND8UeLAjmX86T0UpB6E9Oy4HPM4p9K1hzZiGqGPyN-J0cX56CBFeetb5dN72oaWJAAkw1BR8B3zA6FgrgbFOw7qJhUYbmKQxpQJYUi34DES5MVUVmQJ6iIlkiVfgI44ijF0TCWYAQUnvfZaAwFdtY1qOkgtL54Antx-j4Nl4UMbWTVt-x3xDzFxf-Qfdlv2ppLsHndFbvVOAuCfL9d7k8zwNYWyVlSlP2MGQ';

    /** 导出接口只接受 numOfDays=1|2|3（最近 24/48/72 小时滚动窗口） */
    public const CLARITY_MAX_DAYS = 3;

    /**
     * @deprecated 实时累加已停用：注册/充值/取回等日报字段改为每日 00:05 定时任务按源表聚合重建
     *             （见 buildFlowStatistics / rebuildRetrieveStatistics）。保留本方法仅为兼容历史 MQ 消费者，
     *             生产者已断开，不会再有消息进入。
     */
    public static function entrance($data)
    {
        return false;
    }

    /**
     * 构建指定日的流水统计（注册人数/充值笔数/充值金额/首充金额）
     * 原实时经 RabbitMQ 逐笔累加的字段改为按源表聚合，可重复回算、幂等
     * 口径：均仅普通用户(type=1)；充值按支付时间归日（未回写 paid_at 兼容下单时间）
     * @param string $date Y-m-d
     */
    public static function buildFlowStatistics(string $date): void
    {
        $start = $date . ' 00:00:00';
        $end   = $date . ' 23:59:59';

        // 注册人数：按注册时间归日
        $daily_register = Db::name('user')
            ->where('type', 1)
            ->whereBetween('join_time', [$start, $end])
            ->count();

        // 充值笔数与充值金额：成功单，按支付时间归日
        $recharge = Db::name('payx_order')->alias('p')
            ->join('user u', 'u.id = p.user_id AND u.type = 1')
            ->where('p.status', 1)
            ->whereRaw('IFNULL(p.paid_at, p.created_at) BETWEEN ? AND ?', [$start, $end])
            ->field('COUNT(*) AS cnt, IFNULL(SUM(p.amount), 0) AS amt')
            ->find();

        // 首充金额：每位普通用户的第一笔成功充值落在当日，其金额之和
        $prefix   = config('thinkorm.connections.mysql.prefix', 'aa_');
        $firstSql = "SELECT IFNULL(SUM(o.amount), 0) AS first_amount"
            . " FROM `{$prefix}payx_order` o"
            . " JOIN `{$prefix}user` u ON u.id = o.user_id AND u.type = 1"
            . " WHERE o.status = 1 AND DATE(IFNULL(o.paid_at, o.created_at)) = ?"
            . " AND NOT EXISTS ("
            . "   SELECT 1 FROM `{$prefix}payx_order` o2"
            . "   WHERE o2.user_id = o.user_id AND o2.status = 1"
            . "     AND (IFNULL(o2.paid_at, o2.created_at), o2.id) < (IFNULL(o.paid_at, o.created_at), o.id)"
            . " )";
        $firstRow      = Db::query($firstSql, [$date]);
        $daily_first    = (float)($firstRow[0]['first_amount'] ?? 0);

        if (!Db::name('system_daily_newspaper')->where('date', $date)->value('id')) {
            Db::name('system_daily_newspaper')->insert(['date' => $date]);
        }

        Db::name('system_daily_newspaper')->where('date', $date)->update([
            'daily_register'        => $daily_register,
            'daily_recharge'        => (int)($recharge['cnt'] ?? 0),
            'daily_recharge_amount' => (float)($recharge['amt'] ?? 0),
            'daily_first_amount'    => $daily_first,
        ]);
    }

    /**
     * 重建取回金额统计（daily_retrieve_amount / daily_retrieve_amount_v5）
     * 原实时在订单完成时按申请日逐笔累加，改为按 goods_recovery(status=3 已取回) 的申请日全量聚合，幂等
     * 口径：归日按申请日 DATE(create_time)，与历史实时累加保持一致；仅普通用户(type=1)
     */
    public static function rebuildRetrieveStatistics(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $rows = Db::query(
            "SELECT DATE(gr.create_time) AS d,"
            . " IFNULL(SUM(gr.recovery_price), 0) AS retrieve,"
            . " IFNULL(SUM(gr.purchase_price), 0) AS retrieve_v5"
            . " FROM `{$prefix}goods_recovery` gr"
            . " JOIN `{$prefix}user` u ON u.id = gr.user_id AND u.type = 1"
            . " WHERE gr.status = 3"
            . " GROUP BY DATE(gr.create_time)"
        );
        if (empty($rows)) {
            return;
        }

        // 日报行缺失时补齐（取回单存在但当日尚未生成日报行的情况）
        $dates   = array_column($rows, 'd');
        $exists  = Db::name('system_daily_newspaper')->whereIn('date', $dates)->column('date');
        $missing = array_values(array_diff($dates, $exists));
        if ($missing) {
            Db::name('system_daily_newspaper')->insertAll(
                array_map(static fn ($d) => ['date' => $d], $missing)
            );
        }

        foreach ($rows as $row) {
            Db::name('system_daily_newspaper')
                ->where('date', $row['d'])
                ->update([
                    'daily_retrieve_amount'    => $row['retrieve'],
                    'daily_retrieve_amount_v5' => $row['retrieve_v5'],
                ]);
        }
    }

    /**
     * 确保日报表新增统计字段存在
     */
    public static function ensureColumns(): void
    {
        $prefix = config('thinkorm.connections.mysql.prefix', 'aa_');
        $table = $prefix . 'system_daily_newspaper';
        $columns = array_column(Db::query("SHOW COLUMNS FROM `{$table}`"), 'Field');
        $adds = [
            'daily_uv'                  => "ADD COLUMN `daily_uv` int unsigned NOT NULL DEFAULT 0 COMMENT '访客数UV(Microsoft Clarity)'",
            'daily_pv'                  => "ADD COLUMN `daily_pv` int unsigned NOT NULL DEFAULT 0 COMMENT '浏览量PV(平均页数/会话×会话总数推算)'",
            'platform_stagnation_asset' => "ADD COLUMN `platform_stagnation_asset` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '平台滞留资产(所有用户背包+平台币)'",
            'platform_profit'           => "ADD COLUMN `platform_profit` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '平台利润(平台总充值-平台滞留资产-分佣奖励)'",
            'daily_retrieving_amount'   => "ADD COLUMN `daily_retrieving_amount` decimal(22,2) NOT NULL DEFAULT '0.00' COMMENT '取回中饰品金额(平台价快照，排除已完成/已取消/审核不通过)'",
        ];
        foreach ($adds as $column => $definition) {
            if (!in_array($column, $columns, true)) {
                Db::execute("ALTER TABLE `{$table}` {$definition}");
            }
        }
    }

    /**
     * 构建指定日期的平台每日统计（UV/PV/平台滞留资产/平台利润）
     * @param string $date  Y-m-d 格式日期
     * @param bool   $force 是否强制重新拉取 Clarity 数据（接口每日限 10 次调用）
     */
    public static function buildPlatformStatistics(string $date, bool $force = false): void
    {
        self::ensureColumns();

        $row = Db::name('system_daily_newspaper')->where('date', $date)->find();
        if (empty($row)) {
            Db::name('system_daily_newspaper')->insert(['date' => $date]);
            $row = Db::name('system_daily_newspaper')->where('date', $date)->find();
        }

        $updateData = [];

        // UV/PV 来自 Clarity，接口每日限 10 次，已有数据时不重复拉取
        if ($force || (empty($row['daily_uv']) && empty($row['daily_pv']))) {
            $traffic = self::fetchClarityTraffic($date);
            if ($traffic !== null) {
                $updateData['daily_uv'] = $traffic['uv'];
                $updateData['daily_pv'] = $traffic['pv'];
            }
        }

        // 平台利润 = 平台总充值(累计) - 平台滞留资产(快照) - 分佣奖励(累计)
        $stagnationAsset = self::getStagnationAsset();
        $totalRecharge = self::getTotalRecharge($date . ' 23:59:59');
        $commission = self::getCommissionReward($date . ' 23:59:59');
        $updateData['platform_stagnation_asset'] = $stagnationAsset;
        $updateData['platform_profit'] = round($totalRecharge - $stagnationAsset - $commission, 2);

        // 取回中饰品金额（当日 00:05 构建前一日，当前状态即近似当日日终状态）
        $updateData['daily_retrieving_amount'] = self::getRetrievingAmount($date . ' 23:59:59');

        Db::name('system_daily_newspaper')->where('date', $date)->update($updateData);
    }

    /**
     * 从 Microsoft Clarity 获取指定日期的访客数(UV)与浏览量(PV)
     * 取值口径：UV = Traffic.distinctUserCount；接口无 PV 字段，PV = round(pagesPerSessionPercentage × totalSessionCount)
     * 注：官方导出 API 仅支持 numOfDays=1|2|3 拉取最近 1~3 天（自调用时刻起滚动 24/48/72 小时，UTC，非自然日），不支持指定历史日期；
     * 超出范围或调用失败均返回 null，由调用方保留库内旧值
     * @return array|null ['uv'=>int,'pv'=>int,'sessions'=>int,'bot_sessions'=>int,'pages_per_session'=>float]，失败返回 null
     */
    public static function fetchClarityTraffic(string $date): ?array
    {
        $token = self::CLARITY_TOKEN;
        if (empty($token)) {
            Log::error('Clarity 取数失败: 未配置 CLARITY_TOKEN');
            return null;
        }
        $dayDiff = (int)floor((strtotime(date('Y-m-d')) - strtotime($date)) / 86400);
        if ($dayDiff < 1 || $dayDiff > self::CLARITY_MAX_DAYS) {
            Log::error("Clarity 取数失败: 日期 {$date} 超出接口支持的最近 1~" . self::CLARITY_MAX_DAYS . " 天滚动窗口");
            return null;
        }
        [$httpCode, $body] = self::requestClarity(self::CLARITY_API_URL, $dayDiff, $token);
        if ($httpCode !== 200) {
            Log::error(sprintf('Clarity 接口返回 HTTP %d(%s): %s', $httpCode, self::clarityErrorText($httpCode), mb_substr($body, 0, 500)));
            return null;
        }
        $traffic = self::parseClarityTraffic($body);
        if ($traffic === null) {
            Log::error('Clarity 接口返回内容无法解析: ' . mb_substr($body, 0, 500));
            return null;
        }
        // 滚动窗口与统计日期只能近似对应，记录窗口天数便于事后核对
        return $traffic;
    }

    /**
     * 状态码含义（与参考实现 clarity.js 的提示保持一致）
     * 403 除了令牌无权限，更常见的是令牌内容被改动过：JWT 任一字符变化都会导致签名校验失败
     */
    private static function clarityErrorText(int $httpCode): string
    {
        switch ($httpCode) {
            case 0:
                return '网络请求失败';
            case 400:
                return '参数错误，numOfDays 仅支持 1/2/3';
            case 401:
                return '令牌无效或已过期';
            case 403:
                return '令牌无权限（或令牌内容被改动过，需从 Clarity 后台原样复制）';
            case 404:
                return '接口地址错误';
            case 429:
                return '超出当日配额（10 次/项目/天）';
            default:
                return '请求失败';
        }
    }

    /**
     * 接口字段数值化：非数值一律按 0 处理，防止脏值把 PV 推算成 NaN
     * @param mixed $value
     */
    private static function clarityNumber($value): float
    {
        if (!is_numeric($value)) {
            return 0.0;
        }
        $number = (float)$value;
        return is_finite($number) ? $number : 0.0;
    }

    /**
     * 请求 Clarity 导出接口，返回 [HTTP 状态码, 响应体]
     * fast\Http::get 拿不到状态码(失败与空响应体都返回空串)，故此处直接用 cURL 记录失败原因
     * 注：日志不得输出 token
     * @return array{0: int, 1: string}
     */
    private static function requestClarity(string $url, int $numOfDays, string $token): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url . '?numOfDays=' . $numOfDays,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
                // 实时指标接口，禁缓存
                'Cache-Control: no-store',
                'Expect:',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (false === $body) {
            Log::error('Clarity 接口请求失败: ' . curl_error($ch));
            $body = '';
        }
        curl_close($ch);
        return [$httpCode, (string)$body];
    }

    /**
     * 解析 Clarity 接口返回的 JSON，提取 Traffic 指标的 UV/PV
     * 字段名兼容官方文档示例中的 distantUserCount/PagesPerSessionPercentage 拼写
     * 接口只返回指标数组，无 Traffic 块（或响应为对象/错误体）时返回 null，调用方保留旧值
     * @return array|null ['uv'=>int,'pv'=>int,'sessions'=>int,'bot_sessions'=>int,'pages_per_session'=>float]
     */
    public static function parseClarityTraffic(string $json): ?array
    {
        $list = json_decode($json, true);
        // 正常响应是指标数组；错误体解码成关联数组，同样按解析失败处理
        if (!is_array($list) || array_values($list) !== $list) {
            return null;
        }
        foreach ($list as $item) {
            if (!is_array($item) || ($item['metricName'] ?? '') !== 'Traffic') {
                continue;
            }
            $information = $item['information'] ?? [];
            if (!is_array($information) || !isset($information[0]) || !is_array($information[0])) {
                continue;
            }
            $info = $information[0];
            $uv = self::clarityNumber($info['distinctUserCount'] ?? ($info['distantUserCount'] ?? 0));
            $sessions = self::clarityNumber($info['totalSessionCount'] ?? 0);
            $pps = self::clarityNumber($info['pagesPerSessionPercentage'] ?? ($info['PagesPerSessionPercentage'] ?? 0));
            return [
                'uv'                => (int)$uv,
                // 平均页数/会话 × 会话总数，还原总浏览量
                'pv'                => (int)round($pps * $sessions),
                'sessions'          => (int)$sessions,
                // Bot 会话也计入 UV/PV，与 Clarity 面板口径一致，单独留档便于解释数据异常
                'bot_sessions'      => (int)self::clarityNumber($info['totalBotSessionCount'] ?? 0),
                'pages_per_session' => $pps,
            ];
        }
        return null;
    }

    /**
     * 平台滞留资产 = 所有用户背包饰品(未售出、未取货) + 平台币余额
     */
    public static function getStagnationAsset(): float
    {
        $platformCoin = Db::name('user')->alias('u')
            ->join('user_business ub', 'ub.id = u.id')
            ->where('u.type', 1)
            ->sum('ub.amount');

        $bagAmount = Db::name('user_bag')->alias('ub')
            ->join('user u', 'u.id = ub.user_id')
            ->where('u.type', 1)
            ->where('ub.is_sell', 0)
            ->whereIn('ub.take_delivery', [0, 1, 3])
            ->sum('ub.goods_price');

        return round((float)$platformCoin + (float)$bagAmount, 2);
    }

    /**
     * 取回中饰品金额（平台价快照）
     * 口径：截至指定时间已发起、当前仍处于取回流程中（排除 已完成3/已取消4/审核不通过-1）的取回单，仅普通用户
     * 注：goods_recovery 无状态变更时间，重建历史日期时以当前状态近似当日日终状态
     */
    public static function getRetrievingAmount(string $endTime): float
    {
        return round((float)Db::name('goods_recovery')->alias('gr')
            ->join('user u', 'u.id = gr.user_id AND u.type = 1')
            ->whereNotIn('gr.status', [-1, 3, 4])
            ->where('gr.create_time', '<=', $endTime)
            ->sum('gr.recovery_price'), 2);
    }

    /**
     * 平台总充值（累计，截至指定时间，仅普通用户）
     */
    public static function getTotalRecharge(string $endTime): float
    {
        return (float)Db::name('payx_order')->alias('p')
            ->join('user u', 'u.id = p.user_id AND u.type = 1')
            ->where('p.status', 1)
            ->where('p.created_at', '<=', $endTime)
            ->sum('p.amount');
    }

    /**
     * 分佣奖励（邀请提成，累计，截至指定时间）
     * 注：收款方是推广者（含主播），属于平台支出口径，不按普通用户过滤
     * 流水实际写入 user_business_log_v2（旧表 user_business_log 自 2025-03 已停写），
     * cate=1 时 change_amount 等价于 amount − origin_amount
     */
    public static function getCommissionReward(string $endTime): float
    {
        $total = Db::name('user_business_log_v2')
            ->where('cate', 1)
            ->where('from', UserBusinessConst::FROM_INVITE)
            ->where('create_time', '<=', $endTime)
            ->sum('change_amount');
        return (float)$total;
    }
}
