<?php

declare(strict_types=1);

namespace app\admin\controller\goods;

use app\admin\service\GoodsService;
use app\AdminController;
use app\common\model\goods\GoodsRecoveryOrder as GoodsRecoveryOrderModel;
use app\common\model\user\User;
use think\facade\Db;

/**
 * goods
 * 饰品管理
 * Class Goods
 * @package app\admin\controller
 */
class GoodsRecoveryOrder extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new GoodsRecoveryOrderModel();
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
            $v5_order_no = input('v5_order_no', '');

            //            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($v5_order_no)) {
                $where[] = ['v5_order_no', '=', $v5_order_no];
            }
            if (!empty($all['order_no'])) {
                $where[] = ['order_no', '=', $all['order_no']];
            }
            if (!empty($all['user_id'])) {
                $userIds = User::where('uid', $all['user_id'])->column('id');
                $where[] = ['user_id', 'in', $userIds];
            }

            $with = [
                'recovery',
                'recovery.goods',
                'user'
            ];

            $count = $this->model->with($with)->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            $list = $this->model
                ->with($with)
                ->where($where)
                ->order('id desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['goods_name'] = $item['recovery']['goods']['name'] ?? '--';
                $item['goods_image'] = isset($item['recovery']['goods']['name']) ? cdnurl($item['recovery']['goods']['name']) : '--';
                $item['goods_original_price'] = $item['recovery']['goods_original_price'] ?? 0;
                // 采购价优先取订单记录（V5采购价为人民币，换算成美元），兼容历史数据再取取回表
                $item['purchase_price'] = isset($item['purchasePrice']) && $item['purchasePrice'] > 0
                    ? GoodsService::rmbToUsd($item['purchasePrice'])
                    : ($item['recovery']['purchase_price'] ?? 0);
                $item['profit_amount'] = $item['recovery']['profit_amount'] ?? 0;
                $item['user_uid'] = $item['user']['uid'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                unset($item['recovery'], $item['user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/goods/goods/recoveryOrder',
            [
                'order_no' => input('order_no') ?? ''
            ]
        );
    }
}
