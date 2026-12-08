<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\admin\service\RetentionStatisticsService;
use app\common\service\Common;
use think\facade\Db;

/**
 * 用户留存统计（按注册日期）：注册当天落行，1/3/7/30 日留存 = 该日注册且观测日当天有登陆的用户数；
 * 留存率不入库，列表/导出由 留存数/新增注册数 现算。登陆明细取自现有登录记录表 aa_user_login
 */
class RetentionStatistics extends AdminController
{
    /**
     * 留存率现算（%，保留两位）
     */
    private static function rate(int $count, int $newUserCount): string
    {
        return $newUserCount > 0 ? number_format($count * 100 / $newUserCount, 2, '.', '') : '0.00';
    }

    public function index()
    {
        if (request()->isAjax()) {
            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 20);
            $all   = request()->all();

            $where = [];
            if (!empty($all['date'])) {
                $dates   = explode(' - ', $all['date']);
                $where[] = ['register_date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
            }

            $count = Db::name('user_retention_statistics')->where($where)->count();

            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = Db::name('user_retention_statistics')
                ->where($where)
                ->order('register_date desc')
                ->page($page)
                ->limit($limit)
                ->select()
                ->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view();
    }

    /**
     * 手动触发重建留存统计
     * 传 date(Y-m-d) 仅重建该观测日对应的四个注册队列；不传则从最早注册日逐观测日全量回填
     */
    public function build()
    {
        if (!request()->isPost()) {
            return $this->error('请求方式错误');
        }

        $date = input('date');

        try {
            if (!empty($date)) {
                RetentionStatisticsService::build($date);
            } else {
                RetentionStatisticsService::rebuildAll();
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
        $all   = request()->all();
        $where = [];

        if (!empty($all['date'])) {
            $dates   = explode(' - ', $all['date']);
            $where[] = ['register_date', 'between', [$dates[0], $dates[1] ?? $dates[0]]];
        }

        $title = [
            '注册日期', '新增注册用户数',
            '次日留存用户数', '次日留存率(%)',
            '3日留存用户数', '3日留存率(%)',
            '7日留存用户数', '7日留存率(%)',
            '30日留存用户数', '30日留存率(%)',
        ];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'user_retention_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('user_retention_statistics')
            ->where($where)
            ->order('register_date desc')
            ->chunk(5000, function ($items) use ($myfile) {
                foreach ($items as $item) {
                    $data = [
                        '`' . $item['register_date'],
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
        return response()->download($file_name, '留存统计_' . date('Y-m-d') . '.csv');
    }
}
