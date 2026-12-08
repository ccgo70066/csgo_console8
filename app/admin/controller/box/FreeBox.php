<?php

namespace app\admin\controller\box;

use app\admin\controller\set\RechargeLevel;
use app\AdminController;
use app\common\ConstDefined\BoxConst;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\library\Lottery;
use app\common\model\box\BoxGoods;
use app\common\model\box\BoxOrderLog;
use app\common\model\box\BoxPriceConfig;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use app\common\model\user\User;
use support\Response;
use util\minio\Minio;
use Webman\Http\Request;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxCategory as BoxCategoryModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\box\BoxOrder as BoxOrderModel;
use think\facade\Db;

/**
 * Box
 * 箱子管理
 * Class Goods
 * @package app\admin\controller
 */
class FreeBox extends AdminController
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
        $openTypeArray = $this->model::getOpenType();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $status = input('status', 999);

//            $where = $this->buildSelectParams();
            $where = [];
            $where[] = ['play_type', '=', BoxConst::PLAY_TYPE_FREE];
            $all =  \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', $all['name'] . '%'];
            }
            if (!empty($all['category_id'])) {
                $where[] = ['category_id', '=', $all['category_id']];
            }
            if ($status <> 999) {
                $where[] = ['status', '=', $status];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'need_recharge_level asc,status desc,id desc';
                $order = '';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            $categoryArray = BoxCategoryModel::getCategoryArray();
                $rechargeLevel = \app\common\model\system\RechargeLevel::list();
            $rechargeLevel = array_column($rechargeLevel,'accumulate_num','level');
            foreach ($list as &$item) {
                $item['play_type_str'] = $openTypeArray[$item['play_type']] ?? '--';
                $item['category_name'] = $categoryArray[$item['category_id']] ?? '--';
                $item['image'] = cdnurl($item['image']);
                $item['profit_margin'] = '--';
                if ($item['suggested_price'] > 0 && $item['discount_price'] > 0) {
                    $item['profit_margin'] = round($item['suggested_price'] / $item['discount_price'] * 100, 2) . '%';
                }
                $item['is_has_order'] = BoxOrderModel::where('box_id', $item['id'])->count();
                $item['discount_price'] = CommonConst::displayPrice($item['discount_price']);
                $item['need_recharge_level_text'] = isset($rechargeLevel[$item['need_recharge_level']]) ? $item['need_recharge_level'] .'级 (经验值:'.$rechargeLevel[$item['need_recharge_level']].')':'未配置';
                
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/box/freeBox/index',
            [
                'rechargeLevel' => \app\common\model\system\RechargeLevel::list(),
                'openTypeArray' => $openTypeArray,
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
            if ($this->dataLimit) {
                $post[$this->dataLimitField] = request()->adminInfo['id'];
            }

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            

            if ($post['status']) {
                return $this->error('请先添加饰品，价格核算后再设置【启用】上架');
            }

            $post['discount_price'] = $post['price'] = 0;
            $post['play_type'] = BoxConst::PLAY_TYPE_FREE;
            unset($post['file']);
            $boxId = $this->model->insertGetId($post);
            return $boxId ? $this->success() : $this->error();
        }
        $data = $this->getTableFields();
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        return $this->view(
            '/box/freeBox/add',
            [
                'data' => $data,
                'categoryArray' => BoxCategoryModel::list(),
                'openTypeArray' => $this->model::getOpenType(),
                'coverTypeArray' => $this->model::getCoverTypeArray(),
                'statusList' => $this->model::getStatusList(),
                'gameModeArray' => $this->model::getGameModeArray(),
                'rechargeLevel' => \app\common\model\system\RechargeLevel::list(),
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

            if (!$data['is_calculate'] && $post['status']) {
                return $this->error('盒子未进行价格核算，请核算后再设置【上架】');
            }
            $post['is_price_change'] = 0;
//            if ($post['price'] <> $data->price || $post['discount_ratio'] <> $data->discount_ratio) {
//                if ($post['price'] > 0) {
//                    $post['discount_price'] = round($post['price'] * $data->discount_ratio / 100, 2);
//                }
//            }
            if ($post['status'] == 1) {
                $goods_num = BoxGoods::where('box_id', $data['id'])->count();
                if ($goods_num < 3) {
                    return $this->error('请添加箱子饰品，不少于3件');
                }
            }
            unset($post['file']);
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        $data['discount_price'] = CommonConst::displayPrice($data['discount_price']);
        // 解析 name_json 为键值对供表单回显（并补齐 langArr 语言 key）
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        return $this->view('/box/freeBox/add', [
            'data' => $data,
            'categoryArray' => BoxCategoryModel::list(),
            'openTypeArray' => $this->model::getOpenType(),
            'coverTypeArray' => $this->model::getCoverTypeArray(),
            'statusList' => $this->model::getStatusList(),
            'gameModeArray' => $this->model::getGameModeArray(),
            'rechargeLevel' => \app\common\model\system\RechargeLevel::list(),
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
            return $this->error('该箱子不存在或者已被删除');
        }
        $boxOrder = Db::name('box_order')->where('box_id', $post['id'])->find();
        if ($boxOrder) {
            return $this->error('该箱子已被使用，暂时无法删除');
        }
//        $boxGoods = BoxGoodsModel::where('box_id', $post['id'])->count();
//        if ($boxGoods) {
//            return $this->error('该箱子有饰品，请先删除饰品，再删除');
//        }
        $minio = new Minio();
        $minio->deleteObject($data['image']);
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    public function goods()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $box_id = input('box_id', '');
            $where = $this->buildSelectParams();

            if (!empty($box_id)) {
                if (!is_numeric($box_id)) {
                    return $this->error('盒子ID请输入数字');
                }
                $where[] = ['bg.box_id', '=', $box_id];
            }

            $model = new BoxGoods();
            $count = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'goods.show_price';
                $order = 'desc';
            }
            $list = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->field('bg.id,bg.goods_id,bg.box_id,bg.percentage,bg.is_bottom_times,bg.bottom_times,
                bg.price_type,bg.is_cover,bg.goods_color,bg.goods_price,goods.original_price,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.on_sale_stock,goods.color,
                goods.show_price')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            $percent = [1=>0,2=>0,3=>0,4=>0];
            foreach ($list as &$item) {
                $item['color_str'] = GoodsConst::getColorText($item['color']);
                $percent[$item['color']] += $item['percentage'];
                $item['percentage'] = (double)$item['percentage'] > 0 ? round($item['percentage'], 3) : 0;
                $item['goods_image'] = cdnurl($item['goods_image']);
                $item['price_change'] = 0;
                if ($item['original_price'] <> $item['goods_price']) {
                    $item['price_change'] = 1;
                }
                $item['show_price'] = CommonConst::displayPrice($item['show_price']);
                $item['goods_price'] = CommonConst::displayPrice($item['goods_price']);
                
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $box = $this->model->find(input('box_id'));
        if ($box->is_calculate && $box->suggested_price > 0 && $box->discount_price > 0) {
            $profit_margin = round($box->suggested_price / $box->discount_price * 100, 2) . '%';
        }
        $box['discount_price'] = CommonConst::displayPrice($box['discount_price']);

        $boxId = input('box_id') ?? 0;
        $list = BoxGoods::alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('bg.box_id', $boxId)
            ->field('goods.color,bg.percentage')
            ->select()
            ->toArray();
        $percent                    = [];;
        $total_percent = 0;
        foreach ($list as &$item) {
            $item['color_str'] = GoodsConst::getColorText($item['color']);
            if (!isset($percent[$item['color']])) {
                $percent[$item['color']] = 0;
            }
            $percent[$item['color']] = bcadd($item['percentage'],$percent[$item['color']],2);
            $total_percent           = bcadd($total_percent,$item['percentage'],2);
        }
        
        return $this->view(
            '/box/box/goods',
            [
                'box_id' => (int)input('box_id') ?? '',
                'box' => $box,
                'profit_margin' => $profit_margin ?? '',
                     'general_percent' => $percent[4] ?? 0,
                'red_percent'     => $percent[1] ?? 0,
                'middle_percent'  => $percent[3] ?? 0,
                'high_percent'    => $percent[2] ?? 0,
                'white_percent'  => $percent[5] ?? 0,
                'total_percent' => $total_percent,
            ]
        );
    }

    /**
     * 盒子的饰品-添加
     */
    public function goods_add()
    {
        $post = \request()->post();
        $goods_ids = $post['goods_ids'];
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        $box = $this->model->find($post['box_id']);
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }
        try {
            Db::startTrans();
            $model = new BoxGoods();
            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                $updateGoods[] = [
                    'box_id' => $post['box_id'],
                    'goods_id' => $goods_id,
                    'bottom_times' => $box['bottom_times'],
                ];
            }
            $model->insertAll($updateGoods);

            $goods_num = $model->where('box_id', $post['box_id'])->count();
            //重置盒子状态
            $this->model->where(['id' => $post['box_id'],])
                ->update([
                    'goods_num' => $goods_num,
                ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功，请重新核算盒子的概率！');
    }

    /**
     * 盒子的饰品-编辑
     */
    public function goods_edit()
    {
        $post = \request()->post();
        $model = new BoxGoods();
        $goods = $model::find($post['id']);
        if (!$goods) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $_field = ['goods_color', 'percentage', 'is_bottom_times', 'bottom_times', 'price_type', 'is_cover'];
        if (!in_array($post['field'], $_field)) {
            return $this->error('更新参数错误');
        }
        try {
            Db::startTrans();
            //设置为封面
            if ($post['field'] == 'is_cover') {
                $model->where(['box_id' => $goods['box_id'],])->update(['is_cover' => 0]);
            }
            $model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * 盒子的饰品-删除
     */
    public function goods_del()
    {
        $post = \request()->post();
        $model = new BoxGoods();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        try {
            Db::startTrans();
            $model->where(['id' => $post['id'],])->delete();

            $goods_num = $model->where('box_id', $data['box_id'])->count();
            //重置盒子状态
            $this->model->where(['id' => $data['box_id'],])
                ->update([
                     'goods_num' => $goods_num,
                 ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功，请重新核算盒子的概率！');
    }

    /**
     * 盒子计算概率
     */
    public function goods_calculate()
    {
        $post = \request()->post();
        $boxId = $post['box_id'] ?? 0;
        $box = $this->model->find($post['box_id']);
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }

        $model = new BoxGoods();
        $goodsNum = $model->where('box_id', $boxId)->group('goods_id')->count();
        if ($box->goods_num <= 1 || $goodsNum <= 1) {
            return $this->error('该盒子中的饰品至少有两种商品');
        }
        try {
            Db::startTrans();
            $goods = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('box_id', $boxId)
                ->field('bg.id,bg.percentage,bg.num,goods.show_price')
                ->select()
                ->toArray();
            foreach ($goods as &$item) {
                $item['total_price'] = round($item['show_price'] * $item['num'], 2);
                unset($item['show_price'], $item['num']);
            }
            //找到最高售价
            $maxGoods = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('box_id', $boxId)
                ->field('bg.id,bg.percentage,bg.num,goods.show_price')
                ->max('num*show_price');

            //设置-因素
            foreach ($goods as &$item) {
                if ($item['total_price'] == $maxGoods) {
                    $item['factor'] = 1;
                } else {
                    $item['factor'] = round($maxGoods / $item['total_price'], 4);
                }
            }
            //得到-因素之和；根据因素之和求计算概率、价格
            //概率 = 因素/因素之和
            //价格 = 售价*概率
            $total_factor = array_sum(array_column($goods, 'factor'));
            foreach ($goods as &$item) {
                $item['percentage'] = round($item['factor'] / $total_factor * 100, 3);
                if ($item['percentage'] == 0) {
                    $item['percentage'] = 0.001;
                }
                $item['_price'] = round($item['percentage'] / 100 * $item['total_price'], 3);
                if ($item['_price'] == 0) {
                    $item['_price'] = 0.001;
                }
            }
            //得到市场建议价格
            $suggestedPrice = array_sum(array_column($goods, '_price'));
            $updateArray = [];
            foreach ($goods as $value) {
                $updateArray[] = [
                    'id'   => $value['id'],
                    'percentage'   => sprintf('%.3f', $value['percentage']),
                ];
            }
            $model->saveAll($updateArray);
//            $boxPrice = round($suggestedPrice*get_site_config('box_sell_price_multiple'), 2);
            //根据盒子价格管控-得到盒子价格
            $boxPrice = BoxPriceConfig::getBoxPrice($suggestedPrice);

            $discountPrice = round($boxPrice * $box->discount_ratio / 100, 2);
            if ($discountPrice == 0) {
                $discountPrice = 0.01;
            }
            $this->model->where('id', $boxId)->update([
                'suggested_price' => $suggestedPrice,
                'price' => $boxPrice,
                'discount_price' => $discountPrice,
                'is_calculate' => 1,
            ]);

            $totalPercentage = array_sum(array_column($goods, 'percentage'));

            $show = [
                'suggested_price' => $suggestedPrice,
                'price' => $boxPrice,
                'discount_price' => $discountPrice,
                'profit_margin' => round($suggestedPrice / $discountPrice * 100, 2) . '%',
                'totalPercentage' => round($totalPercentage, 3),
            ];
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }

        return $this->success('操作成功', '', $show);
    }

    public function add_goods_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $box_id = input('box_id');
//            $where = $this->buildSelectParams();
            $where = [];
            //排除已禁用分类下的饰品
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];

            $all =  \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', $all['name'] . '%'];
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

            $goodsIds = BoxGoods::where('box_id', $box_id)->column('goods_id');
            $count = $model->where($where)
                ->where('status', 1)
                ->whereNotIn('id', $goodsIds)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'on_sale_stock';
                $order = 'desc';
            }
            $list = $model->where($where)
                ->where('status', 1)
                ->whereNotIn('id', $goodsIds)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $categoryArray = GoodsCategoryModel::getCategoryArray();
            $exteriorArray = $model::getExterior();
            $qualityArray = $model::getQuality();
            $colorArray = $model::getColor();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['category_name'] = $categoryArray[$item['category_id']];
                $item['exterior_str'] = $exteriorArray[$item['exterior']];
                $item['quality_str'] = $qualityArray[$item['quality']];
                $item['color_str'] = $colorArray[$item['color']];
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $boxId = input('box_id') ?? 0;
        return $this->view(
            '/box/box/add_goods_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray' => $model::getQuality(),
                'colorArray' => $model::getColor(),
                'box_id' => $boxId,
            ]
        );
    }

    public function orders()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $user_id = input('user_id', '');

            //  $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($user_id)) {
                $where[] = ['order.user_id', '=', $user_id];
            }
            if (!empty($all['box_id'])) {
                $where[] = ['order.box_id', '=', $all['box_id']];
            }

            if (isset($all['box_status'])) {
                $_status = $this->model->where('status', $all['box_status'])->column('id');
                $where[] = ['order.box_id', 'in', $_status];
            }

            if (isset($all['goods_name'])) {
                $_goodsIds = GoodsModel::where('name', 'like', $all['goods_name'] . '%')->column('id');
                $_boxOrderIds = BoxOrderLog::where('goods_id', 'in', $_goodsIds)->column('box_order_id');
                $where[] = ['order.id', 'in', array_unique($_boxOrderIds)];
            }

            if (!empty($all['uid'])) {
                $where[] = ['order.user_id', 'in', $all['uid']];
                //$where[] = ['order.user_id', '=', $all['user_id']];
            }

            $with = [
                'box',
                'user',
                'log',
                'log.goods',
                'userbag',
            ];
            $model = new BoxOrderModel();
            $count = $model->alias('order')
                ->with($with)
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $list = $model->alias('order')
                ->with($with)
                ->where($where)
                ->order('order.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['box_name'] = isset($item['box']) ? $item['box']['name'] : '--';
                $item['box_status'] = isset($item['box']) ? $item['box']['status'] : 0;
                $item['user_uid'] = isset($item['user']) ? $item['user']['uid'] : '--';
                $item['user_name'] = isset($item['user']) ? $item['user']['nickname'] : '--';
                unset($item['box'], $item['user']);
                foreach ($item['log'] as $value) {
                    $item['goods_name'][] = $value['goods']['name'];
                }

                if ($item['userbag']) {
                    foreach ($item['userbag'] as $key => $value) {
                        if ($value['user_id'] <> $item['user_id'] && $value['type']<>1) {
                            unset($item['userbag'][$key]);
                        }
                    }
                }
                $item['reward_total'] = isset($item['userbag']) ? round(array_sum(array_column($item['userbag'], 'goods_price')), 2) : 0;
                unset($item['log'], $item['userbag']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/box/box/orders',
            [
                'boxList' => BoxModel::list(),
                'user_id' => (int)input('user_id') ?? '',
            ]
        );
    }

    /**
     * 复制
     */
    public function copy()
    {
        $post = \request()->post();
        $data = $this->model->find($post['box_id'])->toArray();
        if (!$data) {
            return $this->error('该箱子不存在或者已被删除');
        }

        try {
            Db::startTrans();
            $boxGoodsModel = new BoxGoods();
            $goods = $boxGoodsModel->where('box_id', $data['id'])->select()->toArray();
            unset($data['id'], $data['create_time'], $data['update_time'], $data['status']);

            $data['name'] = $data['name'] . '-复制';
            $data['is_calculate'] = 0;
            $data['status'] = 0;
            $boxId = $this->model->insertGetId($data);

            //设置限额
            if ($boxId && $data['is_limit'] == 1) {
                $redis = cache_handler();
                $redis->set('BoxTotalLimitTimesKey:' . $boxId, $data['total_limit_times'], 3600*24);
            }
            foreach ($goods as &$good) {
                $good['box_id'] = $boxId;
                unset($good['id'], $good['create_time'], $good['update_time']);
            }
            $boxGoodsModel->insertAll($goods);

            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('复制成功！');
    }

    /**
     * 重置沉底次数
     */
    public function clearBottomData()
    {
        $post = \request()->post();
        $box_ids = $post['box_ids'];
        if (!count($box_ids)) {
            return $this->error('参数错误');
        }

        try {
            foreach ($box_ids as $box_id) {
                $pattern = "box_bottom:$box_id";
                cache_clear($pattern);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * 盒子-编辑
     */
    public function box_edit()
    {
        $post = \request()->post();
        $box = $this->model::find($post['id']);
        if (!$box) {
            return $this->error('该箱子不存在或者已被删除');
        }
        $_field = ['sort', 'status'];
        if (!in_array($post['field'], $_field)) {
            return $this->error('更新参数错误');
        }
        if ($post['field'] == 'sort' && !is_numeric($post['value'])) {
            return $this->error('排序输入错误，请输入正整数！');
        }
        try {
            Db::startTrans();
            $this->model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * 预编辑饰品概率
     * @return Response
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function pre_goods_edit()
    {
        $post = \request()->post();
        $model = new BoxGoods();
        $_goods = $model::find($post['id']);
        if (!$_goods) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $_field = ['percentage'];
        if (!in_array($post['field'], $_field)) {
            return $this->error('更新参数错误');
        }
        $boxId = $_goods['box_id'] ?? 0;
        $box = $this->model->find($boxId);
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }

        $model = new BoxGoods();
        try {
            $goods = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('box_id', $boxId)
                ->field('bg.id,bg.percentage,bg.num,goods.show_price,goods.original_price')
                ->select()
                ->toArray();
            foreach ($goods as &$item) {
                $item['total_price'] = round($item['show_price'] * $item['num'], 2);
                unset($item['show_price'], $item['num']);
            }

            //设置-概率
            foreach ($goods as &$item) {
                if ($item['id'] == $_goods['id']) {
                    $item['percentage'] = $post['value'];
                }
            }
            foreach ($goods as &$item) {
                if ($item['percentage'] == 0) {
                    $item['percentage'] = 0.001;
                }
                $item['_price'] = round($item['percentage'] / 100 * $item['total_price'], 3);
                if ($item['_price'] == 0) {
                    $item['_price'] = 0.001;
                }
            }

            //得到市场建议价格
            $suggestedPrice = array_sum(array_column($goods, '_price'));
//            $boxPrice = round($suggestedPrice*get_site_config('box_sell_price_multiple'), 2);
            //根据盒子价格管控-得到盒子价格
            $boxPrice = BoxPriceConfig::getBoxPrice($suggestedPrice);

            $discountPrice = round($boxPrice * $box->discount_ratio / 100, 2);
            if ($discountPrice == 0) {
                $discountPrice = 0.01;
            }

            $totalPercentage = array_sum(array_column($goods, 'percentage'));
            if ($totalPercentage > 100.1 || $totalPercentage < 99.9) {
                return $this->error('该盒子概率设置不合理（允许范围99.9%~100.1%），请调整后再发布');
            }

            $show = [
                'suggested_price' => round($suggestedPrice, 2),
                'price' => round($boxPrice, 2),
                'discount_price' => round($discountPrice, 2),
                'profit_margin' => round($suggestedPrice / $discountPrice * 100, 2) . '%',
                'totalPercentage' => round($totalPercentage, 3),
            ];
        } catch (\Exception $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }
        return $this->success('概率预操作成功', '', $show);
    }

    /**
     * 箱子编辑饰品发布
     * @return Response
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function goods_publish()
    {
        $post = \request()->post();
        $boxId = $post['box_id'] ?? 0;
        $box = $this->model->find($post['box_id']);
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }
        $suggestedPrice = $post['suggested_price'];
        $boxPrice = $post['price'];
        $discountPrice = $post['discount_price'];

        if (isset($post['goods'])) {
            $_goods = $post['goods'];
            $model = new BoxGoods();
            $goods = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('box_id', $boxId)
                ->field('bg.id,bg.percentage,bg.num,goods.show_price,goods.original_price')
                ->select()
                ->toArray();
            //设置-概率
            foreach ($goods as &$item) {
                foreach ($_goods as &$_good) {
                    if ($item['id'] == $_good['id'] && isset($_good['percentage'])) {
                        $item['percentage'] = $_good['percentage'];
                    }
                }
            }

            //概率之和
            $total_percentage = array_sum(array_column($goods, 'percentage'));
            if ($total_percentage > 100.1 || $total_percentage < 99.9) {
                return $this->error('该盒子概率设置不合理（允许范围99.9%~100.1%），请调整后再发布');
            }
        }

        try {
            Db::startTrans();
            if (isset($post['goods'])) {
                $model->saveAll($_goods);
            }

            $this->model->where('id', $boxId)
                ->update([
                          'suggested_price' => $suggestedPrice,
                          'price' => $boxPrice,
                          'discount_price' => $discountPrice,
                          'is_calculate' => 1,
                      ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('发布操作成功', '');
    }

    /**
     * 开箱记录
     */
    public function log()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $box_order_id = input('box_order_id', '');

            //$where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($box_order_id)) {
                if (!is_numeric($box_order_id)) {
                    return $this->error('箱子ID必需为数字');
                }
                $where[] = ['box_order_id', '=', $box_order_id];
            }

            if (!empty($all['uid'])) {
                $userIds = User::where('uid', $all['uid'])->column('id');
                $where[] = ['log.user_id', 'in', $userIds];
            }

            if (!empty($all['box_id'])) {
                $where[] = ['log.box_id', '=', $all['box_id']];
            }

            if (isset($all['goods_name'])) {
                $_goodsIds = GoodsModel::where('name', 'like', '%' . $all['goods_name'] . '%')->column('id');
                $where[] = ['log.goods_id', 'in', array_unique($_goodsIds)];
            }

            $with = [
                'user',
                'goods',
                'box',
            ];
            $model = new BoxOrderLog();
            $count = $model->alias('log')
                ->with($with)
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = 'log' . $field;
            } else {
                $sort = 'log.id';
                $order = 'desc';
            }

            $list = $model->alias('log')
                ->with($with)
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_uid'] = $item['user']['uid'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['user_avatar'] = isset($item['user']) ? cdnurl($item['user']['avatar']) : '';
                $item['user_type'] = $item['user']['type'] ?? 1;
                $item['goods_name'] = $item['goods']['name'] ?? '--';
                $item['goods_image'] = $item['goods']['image'] ? cdnurl($item['goods']['image']) : '';
                $item['box_name'] = $item['box']['name'] ?? '--';
                $item['box_price'] = $item['box']['discount_price'] ?? 0;
                $item['box_status'] = $item['box']['status'] ?? 1;
                $item['goods_price'] = $item['goods_price']>0 ? $item['goods_price'] : $item['goods']['show_price'];
                unset($item['user'], $item['goods'], $item['box']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/box/box/log',
            [
                'box_order_id' => (int)input('box_order_id') ?? '',
                'boxList' => BoxModel::list(),
            ]
        );
    }
}
