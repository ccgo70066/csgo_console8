<?php

declare(strict_types=1);

namespace app\admin\controller\luck;

use app\AdminController;
use app\common\model\luck\LuckGoodsComfort;
use app\common\model\luck\LuckGoodsCategory;
use app\common\model\user\User as UserModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use support\Response;
use Webman\Http\Request;
use app\common\model\luck\LuckGoods as LuckGoodsModel;
use app\common\model\luck\LuckGoodsOrder;
use think\facade\Db;

/**
 * Luck
 * 幸运饰品管理
 * Class Luck
 * @package app\admin\controller
 */
class Luck extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new LuckGoodsModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */
    public function index()
    {
        $exteriorArray = GoodsModel::getExterior();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($all['goods_id'])) {
                $where[] = ['goods_id', '=', $all['goods_id']];
            }
            if (!empty($all['name'])) {
                $goodsIds = GoodsModel::where('name', 'like', '%' . $all['name'] . '%')->column('id');
                $where[] = ['goods_id', 'in', $goodsIds];
            }
            if (!empty($all['category_id'])) {
                $goodsCategoryIds = LuckGoodsCategory::where('id', $all['category_id'])
                    ->whereNotNull('goods_category_ids')
                    ->value('goods_category_ids');
                if ($goodsCategoryIds) {
                    $categoryIds = explode(',', $goodsCategoryIds);
                    $goodsIds2 = GoodsModel::whereIn('category_id', $categoryIds)->column('id');
                    $where[] = ['goods_id', 'in', $goodsIds2];
                }
            }
            if (!empty($all['exterior'])) {
                $goodsIds3 = GoodsModel::where('exterior', $all['exterior'])->column('id');
                $where[] = ['goods_id', 'in', $goodsIds3];
            }
            if (isset($all['status'])) {
                $where[] = ['luck_goods.status', '=', $all['status']];
            }

            $with = [
                'goods',
            ];

            $count = $this->model->withJoin($with)->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'luck_goods.id';
                $order = 'asc';
            }

            $list = $this->model
                ->withJoin($with)
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            $categoryArray = LuckGoodsCategory::list();
            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods']['image']);
                $item['goods_name'] = $item['goods']['name'] ?? '--';
                $item['show_price'] = $item['goods']['show_price'] ?? '--';
                foreach ($categoryArray as $category) {
                    if ($category['goods_category_ids']) {
                        $mallCategoryIds = explode(',', $category['goods_category_ids']);
                        if (in_array($item['goods']['category_id'], $mallCategoryIds)) {
                            $item['category_name'] = $category['name'];
                            break;
                        }
                    } else {
                        $item['category_name'] = '--';
                    }
                }

                $item['goods_exterior'] = $exteriorArray[$item['goods']['exterior']];
                unset($item['goods']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/luck/luck/index', [
            'categoryArray' => LuckGoodsCategory::list(),
            'exteriorArray' => $exteriorArray,
        ]);
    }

    /**
     * 编辑资源
     * @return Response|void
     */
    public function edit()
    {
        $id = input('id');
        $data = $this->model->with('goods')->find($id);
        // 限制数据调用
        if (!$this->auth->SuperAdmin() && $this->dataLimit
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

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        return $this->view('/luck/luck/add', [
            'data' => $data,
            'categoryArray' => LuckGoodsCategory::list(),
            'exteriorArray' => GoodsModel::getExterior(),
            'statusList' => $this->model::getStatusList(),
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
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    public function goods_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
//            $where = $this->buildSelectParams();

            $where = [];
            $all = \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', '%' . $all['name'] . '%'];
            }
            if (!empty($all['category_id'])) {
                $goodsCategoryIds = LuckGoodsCategory::where('id', $all['category_id'])
                    ->whereNotNull('goods_category_ids')
                    ->value('goods_category_ids');
                if ($goodsCategoryIds) {
                    $categoryIds = explode(',', $goodsCategoryIds);
                    $where[] = ['category_id', 'in', $categoryIds];
                }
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

            $categoryIds = [];
            $goodsCategoryIdArr = LuckGoodsCategory::where('status', 1)
                ->whereNotNull('goods_category_ids')
                ->column('goods_category_ids');
            if ($goodsCategoryIdArr) {
                foreach ($goodsCategoryIdArr as $goodsCategoryIds) {
                    $goodsCategoryIds = explode(',', $goodsCategoryIds);
                    foreach ($goodsCategoryIds as $mallCategoryId) {
                        $categoryIds[] = $mallCategoryId;
                    }
                }
            }
            $goodsIds = $this->model->column('goods_id');
            $count = $model->where($where)
                ->where('status', 1)
                ->where('is_jkb', 0)
                ->whereIn('category_id', $categoryIds)
                ->whereNotIn('id', $goodsIds)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'on_sale_stock';
                $order = 'desc';
            }
            $list = $model->where($where)
                ->where('status', 1)
                ->where('is_jkb', 0)
                ->whereIn('category_id', $categoryIds)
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
        return $this->view(
            '/luck/luck/goods_list',
            [
                'categoryArray' => LuckGoodsCategory::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray'  => $model::getQuality(),
                'colorArray'    => $model::getColor(),
            ]
        );
    }

    /**
     * 幸运饰品-添加
     */
    public function goods_add()
    {
        $post = \request()->post();
        $goods_ids = $post['goods_ids'];
        $addTimes = $post['addTimes'];
        if (!count($goods_ids) || !$addTimes) {
            return $this->error('参数错误');
        }
        try {
            $goodsIds = $this->model->column('goods_id');

            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                if (in_array($goods_id, $goodsIds)) {
                    continue;
                }
                $updateGoods[] = [
                    'goods_id' => $goods_id,
                    'stock' => $addTimes ?? 100,
                ];
            }
            if (count($updateGoods)) {
                Db::startTrans();
                $this->model->insertAll($updateGoods);
                Db::commit();
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功！');
    }

    /**
     * 购买记录
     */
    public function order()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $luck_goods_id = input('luck_goods_id', '');
            $field = input('field', '');
            $order = input('order', '');
            //$where = $this->buildSelectParams();

            $where = [];
            $all =  \request()->all();
            if (!empty($luck_goods_id)) {
                if (!is_numeric($luck_goods_id)) {
                    return $this->error('饰品ID请输入数字');
                }
                $where[] = ['lgr.luck_goods_id', '=', $luck_goods_id];
            }

            if (!empty($all['uid'])) {
                $userIds = UserModel::where('id', $all['uid'])->column('id');
                $where[] = ['lgr.user_id', 'in', $userIds];
            }

            if (!empty($all['luck_no'])) {
                $where[] = ['lgr.luck_no', '=', $all['luck_no']];
            }

            if (!empty($all['user_type'])) {
                $where[] = ['u.type', '=', $all['user_type']];
            }

            if (isset($all['is_winning'])) {
                $where[] = ['is_winning', '=', $all['is_winning']];
            }

            if (!empty($all['create_time'])) {
                $create_time = explode(' - ', $all['create_time']);
                $where[] = ['lgr.create_time', 'between', [$create_time[0], $create_time[1]]];
            }

            $count= Db::name('luck_goods_order')->alias('lgr')
                ->join('goods goods', 'goods.id = lgr.goods_id')
                ->join('user u', 'u.id = lgr.user_id')
                ->where($where)
                ->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'lgr.id';
                $order = 'desc';
            }

            $list = Db::name('luck_goods_order')->alias('lgr')
                ->join('goods goods', 'goods.id = lgr.goods_id')
                ->join('goods goods2', 'goods2.id = lgr.comfort_goods_id')
                ->join('user u', 'u.id = lgr.user_id')
                ->where($where)
                ->field('goods.name as goods_name,goods.show_price as show_price,goods.image as goods_image,
                goods2.name as goods_name2,goods2.show_price as show_price2,goods2.image as goods_image2,
                u.uid,u.avatar,u.nickname as user_name,u.type as user_type,
                lgr.id,lgr.luck_no,lgr.pay_price,is_winning,bottom_times,curr_bottom_times,
                lgr.create_time,percent,exe_percent,play_percent')
                ->page($page)
                ->limit($limit)
                ->order($sort, $order)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods_image']);
                $item['goods_image2'] = cdnurl($item['goods_image2']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/luck/luck/order',
            [
                'luck_goods_id' => (int)input('luck_goods_id') ?? '',
            ]
        );
    }

    /**
     * 批量上架
     */
    public function batch_status()
    {
        $post = \request()->post();
        $goods_ids = $post['ids'];
        $status = $post['type'];
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        try {
            if ($status == 1) {
                $goodsIds = $this->model->where('status', 1)->column('id');
                $goodsIds2 = $this->model->where('stock', 0)->column('id');
            } else {
                $goodsIds = $this->model->where('status', 0)->column('id');
            }

            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                if (in_array($goods_id, $goodsIds)) {
                    continue;
                }
                if ($status && in_array($goods_id, $goodsIds2)) {
                    continue;
                }
                $updateGoods[] = [
                    'id' => $goods_id,
                    'status' => $status,
                ];
            }
            if (count($updateGoods)) {
                Db::startTrans();
                $this->model->saveAll($updateGoods);
                Db::commit();
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * 安慰饰品
     * @return Response
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function comfort()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $where = $this->buildSelectParams();


            $model = new LuckGoodsComfort();
            $count = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'goods.on_sale_stock';
                $order = 'desc';
            }
            $list = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->field('bg.id,bg.goods_id,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.on_sale_stock')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods_image']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/luck/luck/comfort',
            []
        );
    }

    /**
     * 安慰饰品-添加列表
     */
    public function comfort_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
//            $where = $this->buildSelectParams();

            $where = [];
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

            $goodsIds = LuckGoodsComfort::column('goods_id');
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

        return $this->view(
            '/luck/luck/comfort_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray' => $model::getQuality(),
                'colorArray' => $model::getColor(),
            ]
        );
    }

    /**
     * 赠送饰品-添加
     */
    public function comfort_add()
    {
        $post = \request()->post();
        $goods_ids = $post['goods_ids'];
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        try {
            Db::startTrans();
            $model = new LuckGoodsComfort();
            $_goods = GoodsModel::where('status', 1)->column('show_price', 'id');
            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                $updateGoods[] = [
                    'goods_id' => $goods_id,
                    'goods_price' => $_goods[$goods_id],
                ];
            }
            $model->insertAll($updateGoods);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功！');
    }

    /**
     * 赠送饰品-删除
     */
    public function comfort_del()
    {
        $post = \request()->post();
        $model = new LuckGoodsComfort();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $log = LuckGoodsOrder::where('comfort_goods_id', $data['goods_id'])->find();
        if ($log) {
            return $this->error('饰品已有赠送记录，暂时无法删除');
        }
        try {
            Db::startTrans();
            $model->where(['id' => $post['id'],])->delete();
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }
}
