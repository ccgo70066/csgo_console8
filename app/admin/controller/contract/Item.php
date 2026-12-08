<?php

namespace app\admin\controller\contract;

use app\AdminController;
use app\common\model\contract\ContractItem as ContractItemModel;
use app\common\model\goods\Goods;
use support\Response;

/**
 * 投入饰品
 * Class Item
 */
class Item extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new ContractItemModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['log_id'])) {
                $where[] = ['contract_item.log_id', '=', (int) $all['log_id']];
            }
            if (!empty($all['goods_name'])) {
                $goodsIds = Goods::where('name', 'like', '%' . $all['goods_name'] . '%')->column('id');
                $where[] = ['contract_item.good_id', 'in', array_unique($goodsIds)];
            }

            $with  = ['goods'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('contract_item.log_id', 'desc')
                ->order('contract_item.seq', 'asc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['goods_name']  = $item['goods']['name'] ?? '--';
                $item['goods_image'] = !empty($item['goods']['image']) ? cdnurl($item['goods']['image']) : '';
                unset($item['goods']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/contract/item/index',
            [
                'log_id' => input('log_id', ''),
            ]
        );
    }
}
