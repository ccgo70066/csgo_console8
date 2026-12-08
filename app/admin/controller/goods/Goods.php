<?php

namespace app\admin\controller\goods;

use app\admin\service\GoodsService;
use app\admin\service\RecoveryPurchaseService;
use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\UserBagConst;
use app\common\exception\ApiException;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use app\common\model\goods\GoodsRecovery as GoodsRecoveryModel;
use app\common\model\goods\GoodsRecoveryOrder;
use app\common\model\log\UserBag;
use app\common\service\V5Service;
use app\Constant\GoodsConstant;
use support\exception\BusinessException;
use support\Response;
use think\facade\Db;
use util\minio\Minio;

/**
 * goods
 * 饰品管理
 * Class Goods
 * @package app\admin\controller
 */
class Goods extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new GoodsModel();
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
            //            $where = $this->buildSelectParams();
            $where = [['is_jkb', '=', 0], ['is_del', '=', 0]];

            $all = \request()->all();
            if (!empty($all['id'])) {
                $where[] = ['id', '=', $all['id']];
            }
            if (!empty($all['name'])) {
                // 同时模糊匹配 name 和 market_hash_name
                $where[] = ['name|market_hash_name', 'like', '%' . $all['name'] . '%'];
            }
            if (!empty($all['category_id'])) {
                $where[] = ['category_id', '=', $all['category_id']];
            }
            if (!empty($all['exterior'])) {
                $where[] = ['exterior', '=', $all['exterior']];
            }
            if (!empty($all['quality'])) {
                $where[] = ['quality', '=', $all['quality']];
            }
            if (!empty($all['color'])) {
                $where[] = ['color', '=', $all['color']];
            }
            if (isset($all['status'])) {
                $where[] = ['status', '=', $all['status']];
            }
            if (!empty($all['price_min']) && empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (!isset($all['price_min']) && !empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (isset($all['price_min']) && isset($all['price_max'])) {
                if ($all['price_min'] > $all['price_max']) {
                    return $this->error('最小价不能大于最大价');
                }
                $where[] = ['show_price', 'between', [$all['price_min'], $all['price_max']]];
            }
            if (isset($all['is_price_change'])) {
                $where[] = ['is_price_change', '=', $all['is_price_change']];
            }
            if (isset($all['is_loss'])) {
                $where[] = ['is_loss', '=', $all['is_loss']];
            }


            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }
            $list = $this->model
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $categoryArray = GoodsCategoryModel::getCategoryArray();
            $exteriorArray = $this->model::getExterior();
            $qualityArray = $this->model::getQuality();
            $colorArray = $this->model::getColor();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['category_name'] = $categoryArray[$item['category_id']] ?? '';
                $item['exterior_str'] = $exteriorArray[$item['exterior']] ?? '';
                $item['quality_str'] = $qualityArray[$item['quality']] ?? '';
                $item['color_str'] = $colorArray[$item['color']] ?? '';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/goods/goods/index',
            [
                'categoryArray'         => GoodsCategoryModel::list(),
                'categoryArrayDisabled' => GoodsCategoryModel::listWithDisabled(),
                'exteriorArray'         => $this->model::getExterior(),
                'qualityArray'          => $this->model::getQuality(),
                'colorArray'            => $this->model::getColor(),
            ]
        );
    }

    /**
     * 添加
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
//            $post = $this->insert_before($post);

            $goodIds = $this->model->column('decorations_id');
            if (in_array($post['decorations_id'], $goodIds)) {
                return $this->error('饰品已存在');
            }
            if ($this->dataLimit) {
                $post[$this->dataLimitField] = request()->adminInfo['id'];
            }

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            $post['show_price'] = CommonConst::displayPrice($post['show_price']);
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        return $this->view(
            '/goods/goods/add',
            [
                'data'          => $this->getTableFields(),
                'statusList'    => $this->model::getStatusList(),
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $this->model::getExterior(),
                'qualityArray'  => $this->model::getQuality(),
                'colorArray'    => $this->model::getColor(),
                'rarityArray'   => $this->model::getRarity(),
            ]
        );
    }


    /**
     * 编辑资源
     * @return Response|void
     */
    public function edit()
    {
        $id = input('id');
        $data = $this->model->find($id);

        // 限制数据调用
        if (
            !$this->auth->SuperAdmin() && $this->dataLimit
            && in_array($this->dataLimitField, $this->model->getFields())
        ) {
            if ($data[$this->dataLimitField] != request()->adminInfo['id']) {
                return $this->error('没有权限');
            }
        }

        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if ($post['show_price'] <> $data['show_price']) {
                $post['is_price_change'] = 1;
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        // 解析 name_json 为键值对供表单回显
        if (!empty($data['name_json'])) {
            $data['name_json'] = json_decode($data['name_json'], true) ?: [];
        }
        $data['show_price'] = CommonConst::displayPrice($data['show_price']);
        return $this->view('/goods/goods/add', [
            'data'          => $data,
            'statusList'    => $this->model::getStatusList(),
            'categoryArray' => GoodsCategoryModel::list(),
            'exteriorArray' => $this->model::getExterior(),
            'qualityArray'  => $this->model::getQuality(),
            'colorArray'    => $this->model::getColor(),
            'rarityArray'   => $this->model::getRarity(),
        ]);
    }

    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $boxGoods = Db::name('box_goods')->where('goods_id', $post['id'])->count();
        $rollGoods = Db::name('roll_goods')->where('goods_id', $post['id'])->count();
        if ($boxGoods || $rollGoods) {
            return $this->error('该饰品已被使用，暂时无法删除');
        }
        $minio = new Minio();
        $minio->deleteObject($data['image']);
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    /*
     * 取回列表
     */
    public function recovery()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

            //  $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['order_no'])) {
                $where[] = ['order_no', '=', $all['order_no']];
            }
            if (!empty($all['user_id'])) {
                // 列表展示的「用户ID」是 user.id（数字），user.uid 是短码，按数字ID查 uid 会查不到
                if (is_numeric($all['user_id'])) {
                    $where[] = ['user.id', '=', (int)$all['user_id']];
                } else {
                    $where[] = ['user.uid', '=', $all['user_id']];
                }
            }
            if (!empty($all['user_type'])) {
                $where[] = ['user.type', '=', $all['user_type']];
            }
            // 空串会被 MySQL 隐式转成 0，必须跳过，否则列表只剩待审核数据（采购价必然为0）
            if (isset($all['status']) && $all['status'] !== '') {
                $where[] = ['goods_recovery.status', '=', (int)$all['status']];
            }
            // 与背包记录同源：0=全部不筛选，空值会被 MySQL 隐式转成 0，必须跳过
            if (!empty($all['bag_type'])) {
                $where[] = ['userbag.type', '=', $all['bag_type']];
            }

            $with = [
                'goods',
                'user',
                'userbag',
            ];

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $model = new GoodsRecoveryModel();
            $count = $model
                ->withJoin($with, 'left')
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $list = $model
                ->withJoin($with, 'left')
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
//            $logs = Db::getDbLog();
            // 采购方式记在 goods_recovery_order（0=即时采购、1=预约采购），一次性批量查本页取回申请的订单，避免逐行查
            $purchaseTypeMap = [];
            $recoveryIds = array_column($list, 'id');
            if (!empty($recoveryIds)) {
                $orderList = GoodsRecoveryOrder::where('goods_recovery_id', 'in', $recoveryIds)
                    ->field('goods_recovery_id,purchase_type')
                    ->order('id', 'desc')
                    ->select()
                    ->toArray();
                foreach ($orderList as $order) {
                    // 同一取回申请历史上若有多条，id 倒序后首次赋值即为最新一条
                    if (!isset($purchaseTypeMap[$order['goods_recovery_id']])) {
                        $purchaseTypeMap[$order['goods_recovery_id']] = (int)$order['purchase_type'];
                    }
                }
            }
            foreach ($list as &$item) {
                $item['goods_name'] = $item['goods']['name'] ?? '--';
                $item['user_uid'] = $item['user']['uid'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['user_type'] = $item['user']['type'] ?? 1;
                // 代理用户判定口径与用户管理一致：parent_id=0 且 agent_id>0，列表用户ID显示橘色
                $item['is_agent'] = (empty($item['user']['parent_id']) && ($item['user']['agent_id'] ?? 0) > 0) ? 1 : 0;
                $item['bag_type'] = $item['userbag']['type'] ?? 1;
                $item['bag_create_time'] = $item['userbag']['create_time'] ?? '';
                unset($item['goods'], $item['user'], $item['userbag']);

                $item['purchase_price'] = $item['purchase_price'] ?? '--';
                $item['profit_amount'] = $item['profit_amount'] ?? '--';
                // 未创建V5采购单（待审核、主播模拟取回）时无从判断采购方式，置空由列表展示为 --
                $item['purchase_type'] = $purchaseTypeMap[$item['id']] ?? null;
            }

            // 订单统计与列表同一套筛选条件：已取回=订单已完成(3)，取回中=排除 审核不通过(-1)/已完成(3)/已取消(4)
            $summary = [
                'recovered_platform_price' => number_format((float)$model->withJoin($with, 'left')
                    ->where($where)->where('goods_recovery.status', 3)->sum('recovery_price'), 2),
                'recovered_purchase_price' => number_format((float)$model->withJoin($with, 'left')
                    ->where($where)->where('goods_recovery.status', 3)->sum('purchase_price'), 2),
                'retrieving_platform_price' => number_format((float)$model->withJoin($with, 'left')
                    ->where($where)->whereNotIn('goods_recovery.status', [-1, 3, 4])->sum('recovery_price'), 2),
            ];
            $reData = [
                'summary_info' => $summary,
                'list_info'    => $list,
            ];
            return $this->success('查询成功', null, $reData, $count);
        }

        return $this->view(
            '/goods/goods/recovery',
            [
                // 饰品类型即背包记录的饰品来源，与背包记录页共用同一份映射
                'resourceTypeList' => UserBagConst::getResourceType(),
            ]
        );
    }

    public function getGoodsData()
    {
        $post = \request()->post();
        $price = $post['price'];
        $type = $post['type'] ?: '其他';
        $rarity = $post['rarity'];
        $exterior = $post['exterior'] ?: '无涂装';
        $quality = $post['quality'] ?: '普通';


        $categoryArray = GoodsCategoryModel::getCategoryArray();
        $rarityArray = $this->model::getRarity();
        $exteriorArray = $this->model::getExterior();
        $qualityArray = $this->model::getQuality();

        $categoryArray = array_flip($categoryArray);
        $rarityArray = array_flip($rarityArray);
        $exteriorArray = array_flip($exteriorArray);
        $qualityArray = array_flip($qualityArray);

        $_rarity = $rarityArray[$rarity];
        $data = [
            'show_price'  => bcmul($price, 1.2, 2),
            'category_id' => $categoryArray[$type],
            'color'       => $this->model::rarityToColor()[$_rarity],
            'rarity'      => $_rarity,
            'exterior'    => $exteriorArray[$exterior],
            'quality'     => $qualityArray[$quality],
        ];

        return $this->success('获取成功！', '', $data);
    }


    /*
     * 取回详情
     */
    public function recovery_info()
    {
        $id = input('id');
        $with = [
            'goods',
            'user',
        ];
        $model = new GoodsRecoveryModel();
        $data = $model->with($with)->find($id);
        $goodsService = new GoodsService();

        //$recoveryOrder = GoodsRecoveryOrder::where('order_no', $data['order_no'])->find();
//        if (!empty($recoveryOrder['v5_order_no'])) {
//            $goodsService::queryOrderStatus($recoveryOrder['v5_order_no'], $recoveryOrder['order_no2']);
//        }
        $recoveryOrder = GoodsRecoveryOrder::where('v5_order_no', $data['v5_order_no'])->find();
        $data['goods_name'] = $data['goods']['name'];
        $data['user_name'] = $data['user']['nickname'] ?? '';
        unset($data['goods'], $data['user']);
        $data['purchase_price'] = $data['purchase_price'] ?? '--';
        $data['profit_amount'] = $data['profit_amount'] ?? '--';

        // 未创建 V5 采购单（如模拟取回）时，补全视图所需的兜底字段
        $hasV5Order = !empty($recoveryOrder);
        if (!$recoveryOrder) {
            $recoveryOrder = [
                'order_no2'   => '--',
                'status_msg'  => '--',
                'deliver_msg' => '--',
            ];
        }
        // 采购方式（0=即时采购、1=预约采购）：无V5采购单时无从判断，历史数据无该字段时按即时采购展示
        $data['purchase_type_text'] = $hasV5Order
            ? RecoveryPurchaseService::getPurchaseTypeText(
                $recoveryOrder['purchase_type'] ?? RecoveryPurchaseService::PURCHASE_TYPE_NORMAL
            )
            : '--';

        return $this->view(
            '/goods/goods/recovery_info',
            [
                'data'          => $data,
                'statusMaps'    => GoodsRecoveryModel::getStatusMaps(),
                'recoveryOrder' => $recoveryOrder,
            ]
        );
    }

    public function sync_v5_order()
    {
        $goodsService = new GoodsService();
        $v5_order_no = input('v5_order_no');
        $recoveryOrder = GoodsRecoveryOrder::where('v5_order_no', $v5_order_no)->find();

        if (!empty($recoveryOrder['v5_order_no'])) {
            $goodsService::queryOrderStatus($recoveryOrder['v5_order_no'], $recoveryOrder['order_no2']);
        } else {
            return $this->success('参数错误', '');
        }
        return $this->success('同步成功');
    }

    /*
     * 取回详情
     */
    public function recovery_operate()
    {
        $id = input('id');
        $with = [
            'goods',
            'user',
        ];
        $model = new GoodsRecoveryModel();
        $data = $model->with($with)->find($id)->toArray();

        $data['goods_name'] = $data['goods']['name'];
        $data['marketHashName'] = $data['goods']['market_hash_name'];
        $data['user_name'] = $data['user']['nickname'] ?? '';
        $goodsId = $data['goods']['id'];
        unset($data['goods'], $data['user']);

        $data['purchase_price'] = $data['purchase_price'] ?? '--';
        $data['profit_amount'] = $data['profit_amount'] ?? '--';

        $v5Service = new V5Service();
        // marketHashNames 为列表入参，需传数组（与 syncGoodsPrice 口径一致），无在售数据时兜底为 0
        $baseGoods = $v5Service->queryOnSaleInfo([$data['marketHashName']]);
        $v5Goods['minSellPrice'] = $baseGoods[0]['minSellPrice'] ?? 0; // 人民币（¥）
        $v5Goods['onSaleStock'] = $baseGoods[0]['onSaleStock'] ?? 0;
        unset($baseGoods);
        // 无在售库存时即时采购无法成交，审核页默认选中预约采购
        $purchaseTypeDefault = intval($v5Goods['onSaleStock']) < 1
            ? RecoveryPurchaseService::PURCHASE_TYPE_RESERVE : RecoveryPurchaseService::PURCHASE_TYPE_NORMAL;
        // 采购价默认取 V5 最低价（人民币¥），同时换算成美元($)用于展示与同币种利润计算
        $data['purchase_price'] = $v5Goods['minSellPrice'];
        $data['purchase_price_usd'] = GoodsService::rmbToUsd($v5Goods['minSellPrice']);

        $data['profit_amount'] = round(($data['recovery_price'] - $data['purchase_price_usd']), 2);

        if (request()->isPost()) {
            $post = \request()->post();
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if (!in_array($post['status'], [-1, 1, 9])) {
                return $this->error('审核状态错误');
            }
            // 采购方式：0=即时采购、1=预约采购（V5无在售库存时走预约采购下单）
            $purchaseType = (int)($post['purchase_type'] ?? RecoveryPurchaseService::PURCHASE_TYPE_NORMAL);
            if (!in_array($purchaseType, [RecoveryPurchaseService::PURCHASE_TYPE_NORMAL,
                    RecoveryPurchaseService::PURCHASE_TYPE_RESERVE], true)) {
                return $this->error('采购方式错误');
            }
            unset($post['purchase_type']);
            if ($post['status'] == -1) {
                $is_operate = $this->check_operate('recovery_operate_pass', 3, '禁止多次提交');
            } else {
                $is_operate = $this->check_operate('recovery_operate_pass', 10, '禁止多次提交');
            }
            if (!is_bool($is_operate)) {
                return $this->error($is_operate);
            }
            if ($post['status'] == -1) {
                if (empty($post['reason'])) {
                    return $this->error('拒绝理由不能为空');
                }
            }
            if ($data['status'] <> 0) {
                return $this->error('非待审核状态，禁止操作');
            }
            try {
                if ($post['status'] == -1) {
                    GoodsService::refuseRecoveryOrder($data);
                } else {
                    // 预约采购允许不录入采购价（V5 无实时报价），留空时由服务层按饰品成本估算
                    if ($purchaseType == RecoveryPurchaseService::PURCHASE_TYPE_NORMAL
                        && (empty($post['purchase_price']) || $post['purchase_price'] < 0.01)) {
                        throw new ApiException('采购价不能为空');
                    }
                    // 采购价以人民币（¥）提交，服务层换算成美元（$）并计算取回利润
                    // 即时采购校验V5商户余额并创建采购订单；预约采购仅下单预约，不校验余额与亏损
                    // 采购价（美元）大于平台价（美元）的亏损确认已前移到审核页弹框，此处允许亏损继续发货
                    $post = array_merge($post, RecoveryPurchaseService::passRecoveryOrder(
                        $data, $post['purchase_price'] ?? 0, $purchaseType
                    ));
                }
            } catch (\Exception|BusinessException $exception) {
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }

            $post['is_process'] = 2;
            $this->status = $model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        $recoveryOrder = GoodsRecoveryOrder::where('v5_order_no', $data['v5_order_no'])->find();
        if (!$recoveryOrder) {
            $recoveryOrder['status_msg'] = '--';
            $recoveryOrder['deliver_msg'] = '--';
        }
        return $this->view(
            '/goods/goods/recovery_operate',
            [
                'data'                => $data,
                'v5Goods'             => $v5Goods,
                'statusMaps'          => GoodsRecoveryModel::getStatusMaps(),
                'recoveryOrder'       => $recoveryOrder,
                'rate'                => GoodsService::CNY_TO_USD_RATE,
                'purchaseTypeDefault' => $purchaseTypeDefault,
            ]
        );
    }

    /**
     * 模拟取回（仅主播角色的取回申请）
     * 只将取回状态标记为已发货/已完成，不走真实的 V5 采购发货逻辑
     */
    public function recovery_operate_anchor()
    {
        $id = (int)input('id');
        $model = new GoodsRecoveryModel();
        $data = $model->find($id);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        if ($data['status'] <> 0) {
            return $this->error('非待审核状态，禁止操作');
        }
        // 仅主播（user.type=2）的取回申请允许模拟取回
        $userType = Db::name('user')->where('id', $data['user_id'])->value('type');
        if ($userType <> 2) {
            return $this->error('仅主播角色的取回申请可以模拟取回');
        }
        // 模拟取回：状态置为订单已完成（已发货），背包置为取回成功，不创建真实V5采购订单
        $model->where('id', $id)->update(['status' => 3, 'is_process' => 2]);
        UserBag::where('id', $data['bag_id'])->update(['take_delivery' => 2, 'retrieval_time' => datetime()]);
        return $this->success('模拟取回成功！');
    }

    /**
     * 更新平台价格
     * @return Response
     */
    public function changeGoodsPrice()
    {
        $post = \request()->post();
        try {
            GoodsService::changeGoodsPrice($post['ids']);
        } catch (\Exception $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }

        return $this->success('获取成功！', '');
    }

    /**
     * 同步饰品价格
     * @return Response
     */
    public function syncGoodsPrice()
    {
        $post = \request()->post();
        try {
            GoodsService::syncGoodsPrice($post['ids']);
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }

        return $this->success('获取成功！', '');
    }

    /**
     * 按分类批量同步市场价格（计划任务分批执行，支持禁用分类）
     * @return Response
     */
    public function batchSyncMarketPrice()
    {
        $categoryId = (int)input('category_id');
        if (!$categoryId) {
            return $this->error('请选择分类');
        }
        if (!GoodsCategoryModel::where('id', $categoryId)->value('name')) {
            return $this->error('分类不存在');
        }
        try {
            GoodsService::pushBatchSyncTask($categoryId);
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }

        return $this->success('同步任务已提交，将在后台分批执行');
    }

    /**
     * 一键取回
     */
    public function batchRecovery()
    {
        if (request()->isPost()) {
            if ('prod' != getenv('app_server')) {
                return $this->error('一键取回功能，暂不对测试环境开发');
            }
            $post = \request()->post();
            $ids = $post['ids'];
            if (!count($ids)) {
                return $this->error('请选择，需要取回的饰品');
            }
            $recoveryIds = Db::name('user')->alias('u')
                ->leftJoin('goods_recovery gr', 'gr.user_id=u.id')
                ->where('u.type', 1)
                ->where('gr.is_process', 0)
                ->whereIn('gr.id', $ids)
                ->where('gr.status', 0)
                ->column('gr.id');
            if (!$recoveryIds) {
                return $this->error('饰品取回更新已完成或者正在执行中，暂无需要取回的饰品');
            }
            try {
                GoodsRecoveryModel::whereIn('id', $recoveryIds)->update(['is_process' => 1]);
            } catch (\Exception $exception) {
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }

            return $this->success('操作成功！');
        }
    }

    /**
     * 一键更新平台价格
     * @return Response|void
     */
    public function batchSyncPrice()
    {
        if (request()->isPost()) {
            if (get_site_config('batch_sync_goods_price') == 1) {
                return $this->error('饰品价格正在更新中……');
            }
            $hasGoods = GoodsModel::where('status', GoodsConstant::STATUS_ON)
                ->where('is_price_change', GoodsConstant::PRICE_CHANGE_YES)
                ->where('is_jkb', 0)
                ->count();
            if (!$hasGoods) {
                return $this->error('饰品价格更新已完成，暂无需要更新的饰品');
            }
            try {
                Db::name('config')->where('name', 'batch_sync_goods_price')->update(['value' => 1]);
            } catch (\Exception $exception) {
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }

            return $this->success('操作成功！');
        }
    }

    public function getBaseGoods()
    {
        $post = \request()->post();
        $where = [];
        if (isset($post['keywords']) && $post['keywords']) {
            $where[] = ['name', 'like', '%' . $post['keywords'] . '%'];
        }
        $goods = GoodsModel::where($where)
            ->where('status', 1)
            ->where('is_jkb', 0)
            ->order('on_sale_stock desc')
            ->limit(100)
            ->select()
            ->toArray();

        return $this->success('获取成功！', '', $goods);
    }
}
