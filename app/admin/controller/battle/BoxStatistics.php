<?php

declare(strict_types=1);

namespace app\admin\controller\battle;

use app\admin\service\BattleBoxService;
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
        $gameModeArray = $this->model::getGameModeArray();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $status = input('status', 1);

//            $where = $this->buildSelectParams();
            $where = [];
            $where[] = ['play_type', '=', 3];
            $all =  \request()->all();
            $all =  \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', $all['name'] . '%'];
            }
            if ($status <> 999) {
                $where[] = ['status', '=', $status];
            }
            if (!empty($all['game_mode'])) {
                $where[] = ['game_mode', '=', $all['game_mode']];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $sort = 'sort asc, id desc';
            $order = '';

            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)
                ->field('id,name,image,status,sort,game_mode,suggested_price,discount_price,discount_ratio,price')
                ->order($sort, $order)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['game_mode'] = $gameModeArray[$item['game_mode']] ?? '--';

                $item['image'] = cdnurl($item['image']);
                $item['profit_margin'] = '--';
                if ($item['suggested_price'] > 0 && $item['discount_price'] > 0) {
                    $item['profit_margin'] = round($item['suggested_price'] / $item['discount_price'] * 100, 2) . '%';
                }
                $item['open_1day_times'] = BattleBoxService::boxOpenTimes($item['id'], 1) ?? 0;
                $item['open_times'] = BattleBoxService::boxOpenTimes($item['id']) ?? 0;
                $item['profit_1day'] = BattleBoxService::boxStatistics($item['id'], 1) ?? '--';
                $item['profit_7day'] = BattleBoxService::boxStatistics($item['id'], 7) ?? '--';
                $item['profit_total'] = BattleBoxService::boxStatistics($item['id']) ?? '--';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/battle/boxStatistics/index',
            [
                'gameModeArray' => $gameModeArray,
            ]
        );
    }

    // 导出
    public function export_all()
    {
        $status = input('status', 1);
        $where = [];
        $where[] = ['play_type', '=', 3];
        $all =  \request()->all();
        if (!empty($all['name'])) {
            $where[] = ['box_name', 'like', $all['name'] . '%'];
        }
        if ($status <> 999) {
            $where[] = ['box_status', '=', $status];
        }
        if (!empty($all['game_mode'])) {
            $where[] = ['game_mode', '=', $all['game_mode']];
        }

        //导出逻辑字段和数据
        $title = [
            '箱子名称',
            '游戏模式',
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

        $gameModeArray = $this->model::getGameModeArray();
        $this->model->alias('box')
            ->where($where)
            ->field('id,name,status,sort,game_mode,suggested_price,discount_price,discount_ratio,price')
            ->chunk(100, function ($items) use ($myfile, $gameModeArray) {
                $statusMaps = [
                    1 => '启用',
                    0 => '禁用',
                ];
                foreach ($items as $key => $value) {
                    $items[$key]['game_mode'] = $gameModeArray[$items[$key]['game_mode']] ?? '--';
                    $items[$key]['profit_margin'] = '--';
                    if ($items[$key]['suggested_price'] > 0 && $items[$key]['discount_price'] > 0) {
                        $items[$key]['profit_margin'] = round($items[$key]['suggested_price'] / $items[$key]['discount_price'] * 100, 2) . '%';
                    }
                    $items[$key]['open_1day_times'] = BattleBoxService::boxOpenTimes($items[$key]['id'], 1) ?? 0;
                    $items[$key]['open_times'] = BattleBoxService::boxOpenTimes($items[$key]['id']) ?? 0;
                    $items[$key]['profit_1day'] = BattleBoxService::boxStatistics($items[$key]['id']) ?? '--';
                    $items[$key]['profit_7day'] = BattleBoxService::boxStatistics($items[$key]['id']) ?? '--';
                    $items[$key]['profit_total'] = BattleBoxService::boxStatistics($items[$key]['id']) ?? '--';
                    $items[$key]['status_str'] = $statusMaps[$items[$key]['status']];

                    $i = $items[$key];
//
                    $data = [
                        $i['name'],
                        $i['game_mode'],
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
            }, ['sort asc', 'id desc']);
        fclose($myfile);

        return response()->download($file_name, '开箱利润' . date('Y-m-d') . '.csv');
    }
}
