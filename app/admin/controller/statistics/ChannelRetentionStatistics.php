<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\admin\service\ChannelRetentionStatisticsService;
use app\common\service\Common;
use think\facade\Db;

/**
 * 渠道每日留存统计（逻辑同留存统计，按注册渠道 channel_code 拆分）：注册当天落行，
 * 1/3/7/30 日留存 = 该日该渠道注册且观测日当天有登陆的用户数；仅统计有渠道码的注册，无渠道码用户不处理；
 * 留存率不入库，列表/导出由 留存数/新增注册数 现算。登陆明细取自现有登录记录表 aa_user_login；
 * 渠道名称展示时取自 csgo_stats 库 promotion_channel.name（按 code 匹配，查不到回落显示渠道码）
 */
class ChannelRetentionStatistics extends AdminController
{
    /**
     * 留存率现算（%，保留两位）
     */
    private static function rate(int $count, int $newUserCount): string
    {
        return $newUserCount > 0 ? number_format($count * 100 / $newUserCount, 2, '.', '') : '0.00';
    }

    /**
     * 查询条件（注册日期区间 + 渠道码模糊）
     */
    private function buildWhere(array $all): array
    {
        $where = [];
        if (!empty($all['date'])) {
            $dates   = explode(' - ', $all['date']);
            $where[] = ['register_date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
        }
        if (!empty($all['channel_code'])) {
            $where[] = ['channel_code', 'like', '%' . $all['channel_code'] . '%'];
        }
        return $where;
    }

    /**
     * 渠道码 → 渠道名称映射（csgo_stats.promotion_channel，不区分渠道启用状态，保证历史数据可解释）
     * @param array $codes 非空渠道码集合
     */
    private static function channelNameMap(array $codes): array
    {
        if (empty($codes)) {
            return [];
        }
        return Db::connect('csgo_stats')->name('promotion_channel')
            ->whereIn('code', $codes)
            ->column('name', 'code');
    }

    /**
     * 渠道名称解析：字典表查不到回落显示渠道码（无渠道码的注册已不落库，此处无需处理空码）
     */
    private static function resolveChannelName(string $code, array $nameMap): string
    {
        return $nameMap[$code] ?? $code;
    }

    public function index()
    {
        if (request()->isAjax()) {
            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 20);
            $where = $this->buildWhere(request()->all());

            $count = Db::name('user_channel_retention_statistics')->where($where)->count();

            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = Db::name('user_channel_retention_statistics')
                ->where($where)
                ->order('register_date desc, channel_code asc')
                ->page($page)
                ->limit($limit)
                ->select()
                ->toArray();

            $nameMap = self::channelNameMap(array_unique(array_filter(array_column($list, 'channel_code'))));
            foreach ($list as &$item) {
                $item['channel_name'] = self::resolveChannelName((string)$item['channel_code'], $nameMap);
            }
            unset($item);

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view();
    }

    /**
     * 手动触发重建渠道留存统计
     * 传 date(Y-m-d) 仅重建该观测日对应的各渠道注册队列；不传则从最早注册日逐观测日全量回填
     */
    public function build()
    {
        if (!request()->isPost()) {
            return $this->error('请求方式错误');
        }

        $date = input('date');

        try {
            if (!empty($date)) {
                ChannelRetentionStatisticsService::build($date);
            } else {
                ChannelRetentionStatisticsService::rebuildAll();
            }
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
        $where = $this->buildWhere(request()->all());

        $title = [
            '注册日期', '渠道名称', '注册渠道码', '新增注册用户数',
            '次日留存用户数', '次日留存率(%)',
            '3日留存用户数', '3日留存率(%)',
            '7日留存用户数', '7日留存率(%)',
            '30日留存用户数', '30日留存率(%)',
        ];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'user_channel_retention_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('user_channel_retention_statistics')
            ->where($where)
            ->order('register_date desc, channel_code asc')
            ->chunk(5000, function ($items) use ($myfile) {
                $items = is_array($items) ? $items : $items->toArray();
                // 分块取名称映射，避免一次性把全表字典载入内存
                $nameMap = self::channelNameMap(array_unique(array_filter(array_column($items, 'channel_code'))));
                foreach ($items as $item) {
                    $data = [
                        $item['register_date'],
                        self::resolveChannelName((string)$item['channel_code'], $nameMap),
                        $item['channel_code'],
                        $item['new_user_count'],
                        $item['retention_1d_count'],
                        self::rate((int)$item['retention_1d_count'], (int)$item['new_user_count']),
                        $item['retention_3d_count'],
                        self::rate((int)$item['retention_3d_count'], (int)$item['new_user_count']),
                        $item['retention_7d_count'],
                        self::rate((int)$item['retention_7d_count'], (int)$item['new_user_count']),
                        $item['retention_30d_count'],
                        self::rate((int)$item['retention_30d_count'], (int)$item['new_user_count']),
                    ];
                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', (string)$value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'id', 'desc');

        fclose($myfile);
        return response()->download($file_name, '渠道每日留存统计_' . date('Y-m-d') . '.csv');
    }
}
