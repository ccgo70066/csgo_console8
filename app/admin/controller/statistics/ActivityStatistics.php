<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\admin\service\ActivityDailyStatisticsService;
use app\common\service\Common;
use think\facade\Db;

/**
 * 活动统计（开盒 / 对战 / 合约 / 升级）
 */
class ActivityStatistics extends AdminController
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
                $where[] = ['date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
            }
            if (!empty($all['activity_type'])) {
                $where[] = ['activity_type', '=', (int)$all['activity_type']];
            }

            $count = Db::name('activity_daily_statistics')->where($where)->count();

            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = Db::name('activity_daily_statistics')
                ->where($where)
                ->order('date desc, activity_type asc')
                ->page($page)
                ->limit($limit)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['activity_type_str'] = ActivityDailyStatisticsService::$activityTypes[$item['activity_type']] ?? '--';
            }
            unset($item);

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view();
    }

    /**
     * 手动触发构建指定日期的统计数据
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
            ActivityDailyStatisticsService::buildDailyStatistics($date);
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
            $where[] = ['date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
        }
        if (!empty($all['activity_type'])) {
            $where[] = ['activity_type', '=', (int)$all['activity_type']];
        }

        $title = ['日期', '活动类型', '消费人数', '收入共计', '产出共计', '收益', '平台收益率(%)'];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'activity_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('activity_daily_statistics')
            ->where($where)
            ->order('date desc, activity_type asc')
            ->chunk(5000, function ($items) use ($myfile) {
                foreach ($items as $item) {
                    $data = [
                        $item['date'],
                        ActivityDailyStatisticsService::$activityTypes[$item['activity_type']] ?? '--',
                        $item['consumer_count'],
                        $item['income_total'],
                        $item['output_total'],
                        $item['profit'],
                        $item['profit_rate'],
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', (string)$value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'id', 'desc');

        fclose($myfile);
        return response()->download($file_name, '活动统计_' . date('Y-m-d') . '.csv');
    }
}
