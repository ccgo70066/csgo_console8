<?php

declare(strict_types=1);

namespace app\admin\controller\box;

use app\admin\service\BoxService;
use app\AdminController;
use app\common\service\Common;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxCategory as BoxCategoryModel;
use think\facade\Db;

/**
 * Box
 * 箱子管理
 * Class Goods
 * @package app\admin\controller
 */
class BoxStatistics extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new BoxModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */
    public function index()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $status = input('status', 1);

//            $where = $this->buildSelectParams();
            $where = [];
            $where[] = ['play_type', 'in', [1, 4]];
            $all =  \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['box_name', 'like', $all['name'] . '%'];
            }
            if (!empty($all['category_id'])) {
                $where[] = ['category_id', '=', $all['category_id']];
            }
            if ($status <> 999) {
                $where[] = ['box_status', '=', $status];
            }
            if (!empty($all['play_type'])) {
                $where[] = ['play_type', '=', $all['play_type']];
            }

            $count = Db::name('view_box_statistics')->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'asc';
            }
            $list = Db::name('view_box_statistics')
                ->where($where)
                ->field('id,box_name,image,category_id,box_status,sort,play_type,game_mode,suggested_price,
                discount_price,discount_ratio,price,open_1day_times,open_times,profit_1day,profit_7day,profit_total')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            $categoryArray = BoxCategoryModel::getCategoryArray();
            $openTypeArray = $this->model::getOpenType();
            foreach ($list as &$item) {
                $item['play_type'] = $openTypeArray[$item['play_type']];
                if ($item['category_id']) {
                    $item['category_name'] = $categoryArray[$item['category_id']] ?? '--';
                } else {
                    $item['category_name'] = '--';
                }

                $item['image'] = cdnurl($item['image']);
                $item['profit_margin'] = '--';
                if ($item['suggested_price'] > 0 && $item['discount_price'] > 0) {
                    $item['profit_margin'] = round($item['suggested_price'] / $item['discount_price'] * 100, 2) . '%';
                }
//                $item['open_1day_times'] = BoxService::boxOpenTimes($item['id'], 1) ?? 0;
//                $item['open_times'] = BoxService::boxOpenTimes($item['id']) ?? 0;
//                $item['profit_1day'] = BoxService::boxStatistics($item['id'], 1) ?? '--';
//                $item['profit_7day'] = BoxService::boxStatistics($item['id'], 7) ?? '--';
//                $item['profit_total'] = BoxService::boxStatistics($item['id']) ?? '--';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/box/boxStatistics/index',
            [
                'categoryArray' => BoxCategoryModel::list(),
                'openTypeArray' => $this->model::getOpenType(),
            ]
        );
    }

    // 导出
    public function export_all()
    {
        $status = input('status', 1);

        $where = [];
        $where[] = ['play_type', 'in', [1, 4]];
        $all =  \request()->all();
        if (!empty($all['name'])) {
            $where[] = ['box_name', 'like', $all['name'] . '%'];
        }
        if (!empty($all['category_id'])) {
            $where[] = ['category_id', '=', $all['category_id']];
        }
        if ($status <> 999) {
            $where[] = ['box_status', '=', $status];
        }
        if (!empty($all['play_type'])) {
            $where[] = ['play_type', '=', $all['play_type']];
        }

        $categoryArray = BoxCategoryModel::getCategoryArray();
        $openTypeArray = $this->model::getOpenType();

        //导出逻辑字段和数据
        $title = [
            '箱子名称',
            '类别',
            '盒子类型',
            '市场建议价格',
            '价格',
            '玩家利润率',
            '折扣',
            '折扣价',
            '开箱次数',
            '排序',
            '状态',
            '当日开箱数',
            '当日利润',
            '近7天利润',
            '总利润'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'box_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        Db::name('view_box_statistics')
            ->where($where)
            ->field('id,box_name,category_id,box_status,sort,play_type,game_mode,suggested_price,discount_price,
            discount_ratio,price,open_1day_times,open_times,profit_1day,profit_7day,profit_total')
            ->chunk(100, function ($items) use ($myfile, $categoryArray, $openTypeArray) {
                $statusMaps = [
                    1 => '启用',
                    0 => '禁用',
                ];
                foreach ($items as $key => $value) {
                    $items[$key]['play_type'] = $openTypeArray[$items[$key]['play_type']];
                    $items[$key]['category_name'] = $categoryArray[$items[$key]['category_id']];
                    $items[$key]['image'] = cdnurl($items[$key]['image']);
                    $items[$key]['profit_margin'] = '--';
                    if ($items[$key]['suggested_price'] > 0) {
                        $items[$key]['profit_margin'] = round($items[$key]['suggested_price'] / $items[$key]['discount_price'] * 100, 2) . '%';
                    }
//                    $items[$key]['open_1day_times'] = BoxService::boxOpenTimes($items[$key]['id'], 1) ?? 0;
//                    $items[$key]['open_times'] = BoxService::boxOpenTimes($items[$key]['id']) ?? 0;
//                    $items[$key]['profit_1day'] = BoxService::boxStatistics($items[$key]['id'], 1) ?? '--';
//                    $items[$key]['profit_7day'] = BoxService::boxStatistics($items[$key]['id'], 7) ?? '--';
//                    $items[$key]['profit_total'] = BoxService::boxStatistics($items[$key]['id']) ?? '--';
                    $items[$key]['status_str'] = $statusMaps[$items[$key]['box_status']];

                    $i = $items[$key];
//
                    $data = [
                        $i['box_name'],
                        $i['category_name'],
                        $i['play_type'],
                        $i['suggested_price'],
                        $i['price'],
                        $i['profit_margin'],
                        $i['discount_ratio'],
                        $i['discount_price'],
                        $i['open_times'],
                        $i['sort'],
                        $i['status_str'],
                        $i['open_1day_times'],
                        $i['profit_1day'],
                        $i['profit_7day'],
                        $i['profit_total']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'sort', 'asc');
        fclose($myfile);

        return response()->download($file_name, '开箱利润' . date('Y-m-d') . '.csv');
    }
}
