<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\admin\service\ActivityDetailStatisticsService;
use app\common\service\Common;
use think\facade\Db;

/**
 * 活动详情统计（按箱子：开盒 / 对战）
 */
class ActivityDetailStatistics extends AdminController
{
    public function index()
    {
        if (request()->isAjax()) {
            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 20);
            $all   = request()->all();

            $where = $this->buildWhere($all);

            $count = Db::name('activity_box_daily_statistics')->where($where)->count();

            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = Db::name('activity_box_daily_statistics')
                ->where($where)
                ->order('date desc, activity_type asc, box_id asc')
                ->page($page)
                ->limit($limit)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['activity_type_str'] = ActivityDetailStatisticsService::$activityTypes[$item['activity_type']] ?? '--';
            }
            unset($item);

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('', [
            'activityTypes' => ActivityDetailStatisticsService::$activityTypes,
        ]);
    }

    /**
     * 组装查询条件
     */
    private function buildWhere(array $all): array
    {
        $where = [];
        if (!empty($all['date'])) {
            $dates   = explode(' - ', $all['date']);
            $where[] = ['date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
        }
        if (!empty($all['activity_type'])) {
            $where[] = ['activity_type', '=', (int)$all['activity_type']];
        }
        if (isset($all['box_id']) && $all['box_id'] !== '') {
            $where[] = ['box_id', '=', (int)$all['box_id']];
        }
        if (!empty($all['box_name'])) {
            $where[] = ['box_name', 'like', '%' . $all['box_name'] . '%'];
        }
        if (!empty($all['category_name'])) {
            $where[] = ['category_name', 'like', '%' . $all['category_name'] . '%'];
        }
        return $where;
    }

    /**
     * 手动触发构建指定日期的详情统计数据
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
            ActivityDetailStatisticsService::buildDailyStatistics($date);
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
        $where = $this->buildWhere($all);

        $title = ['日期', '活动类型', '箱子ID', '箱子名称', '箱子分类', '消费人数', '开出物品总计', '收入总计', '产出总计', '收益', '收益率(%)', '数据更新时间'];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'activity_detail_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('activity_box_daily_statistics')
            ->where($where)
            ->order('date desc, activity_type asc, box_id asc')
            ->chunk(5000, function ($items) use ($myfile) {
                foreach ($items as $item) {
                    $data = [
                        $item['date'],
                        ActivityDetailStatisticsService::$activityTypes[$item['activity_type']] ?? '--',
                        $item['box_id'],
                        $item['box_name'],
                        $item['category_name'],
                        $item['consumer_count'],
                        $item['open_goods_count'],
                        $item['income_total'],
                        $item['output_total'],
                        $item['profit'],
                        $item['profit_rate'],
                        $item['update_time'],
                    ];
                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', (string)$value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'id', 'desc');

        fclose($myfile);
        return response()->download($file_name, '活动详情统计_' . date('Y-m-d') . '.csv');
    }
}
