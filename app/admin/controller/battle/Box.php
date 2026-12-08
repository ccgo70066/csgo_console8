<?php

namespace app\admin\controller\battle;

use app\AdminController;
use app\common\ConstDefined\BoxConst;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\model\battle\BattlesLoserGoods;
use app\common\model\box\BoxGoods;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use support\Response;
use util\minio\Minio;
use Webman\Http\Request;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxCategory as BoxCategoryModel;
use app\common\model\box\BoxOrder as BoxOrderModel;
use think\facade\Db;

/**
 * Box
 * 箱子管理
 * Class Goods
 * @package app\admin\controller
 */
class Box extends AdminController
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
            $status = input('status', 999);

//            $where = $this->buildSelectParams();
            $where = [];
            $where[] = ['play_type', '=', 3];
            $all = \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', $all['name'] . '%'];
            }
            // 按箱内饰品中文名称搜索：goods.name 即中文名，经 box_goods 换算为箱子 id
            if (isset($all['goods_name']) && $all['goods_name'] !== '') {
                $_goodsIds = GoodsModel::where('name', 'like', '%' . $all['goods_name'] . '%')->column('id');
                $_boxIds   = $_goodsIds ? BoxGoodsModel::where('goods_id', 'in', $_goodsIds)->column('box_id') : [];
                $where[] = ['id', 'in', array_unique($_boxIds) ?: [0]];
            }
            if ($status <> 999) {
                $where[] = ['status', '=', $status];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'sort asc,status desc,id desc';
                $order = '';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['profit_margin'] = '--';
                if ($item['suggested_price'] > 0 && $item['discount_price'] > 0) {
                    $item['profit_margin'] = round($item['suggested_price'] / $item['discount_price'] * 100, 2) . '%';
                }
                $item['discount_price'] = CommonConst::displayPrice($item['discount_price']);
                $item['is_has_order'] = BoxOrderModel::where('box_id', $item['id'])->count();
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/battle/box/index',
            [
                'categoryArray' => BoxCategoryModel::list(2),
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
            $post['play_type'] = BoxConst::PLAY_TYPE_BATTLE;
            $post['discount_price'] = round($post['price'] * $post['discount_ratio'] / 100, 2);
            $post['user_rate_limit'] = ($post['user_rate_limit'] ?? '') !== '' ? $post['user_rate_limit'] : null;
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        $data = $this->getTableFields();
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        return $this->view(
            '/battle/box/add',
            [
                'data'           => $data,
                'categoryArray'  => BoxCategoryModel::list(2),
                'openTypeArray'  => $this->model::getOpenType(),
                'coverTypeArray' => $this->model::getCoverTypeArray(),
                'statusList'     => $this->model::getStatusList(),
                'gameModeArray'  => $this->model::getGameModeArray(),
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
            $post['user_rate_limit'] = ($post['user_rate_limit'] ?? '') !== '' ? $post['user_rate_limit'] : null;
//            if ($post['price'] <> $data->price || $post['discount_ratio'] <> $data->discount_ratio) {
//                if ($post['price'] > 0) {
//                    $post['discount_price'] = round($post['price'] * $data->discount_ratio / 100, 2);
//                }
//            }
            if ($post['status'] == 1) {
                $goods_num = BoxGoodsModel::where('box_id', $data['id'])->count();
                if ($goods_num < 3) {
                    return $this->error('请添加箱子饰品，不少于3件');
                }
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        // 解析 name_json 为键值对供表单回显（并补齐 langArr 语言 key）
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        $data['discount_price'] = CommonConst::displayPrice($data['discount_price']);
        return $this->view('/battle/box/add', [
            'data'           => $data,
            'categoryArray'  => BoxCategoryModel::list(2),
            'openTypeArray'  => $this->model::getOpenType(),
            'coverTypeArray' => $this->model::getCoverTypeArray(),
            'statusList'     => $this->model::getStatusList(),
            'gameModeArray'  => $this->model::getGameModeArray(),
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
        $log = Db::name('battles_log')->where('box_id', $post['id'])->find();
        if ($log) {
            return $this->error('该箱子已被使用，暂时无法删除');
        }
        //$minio = new Minio();
        //$minio->deleteObject($data['image']);
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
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
            $boxGoodsModel = new BoxGoodsModel();
            $goods = $boxGoodsModel->where('box_id', $data['id'])->select()->toArray();
            unset($data['id'], $data['create_time'], $data['update_time'], $data['status']);

            $data['name'] = $data['name'] . '-复制';
            $data['is_calculate'] = 0;
            $data['status'] = 0;
            $boxId = $this->model->insertGetId($data);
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

            $model = new BoxGoodsModel();
            $count = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'goods.show_price';
                $order = 'desc';
            }
            $list = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->field(
                    'bg.id,bg.goods_id,bg.box_id,bg.percentage,bg.rate,bg.is_bottom_times,bg.bottom_times,
                bg.price_type,bg.is_cover,bg.goods_color as color,bg.goods_price,goods.original_price,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.on_sale_stock,
                goods.show_price'
                )
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['percentage'] = (double)$item['percentage'] > 0 ? round($item['percentage'], 3) : 0;
                $item['goods_image'] = cdnurl($item['goods_image']);
                $item['price_change'] = 0;
                if ($item['original_price'] <> $item['goods_price']) {
                    $item['price_change'] = 1;
                }
                $item['show_price'] = CommonConst::displayPrice($item['show_price']);
                $item['goods_price'] = CommonConst::displayPrice($item['goods_price']);
                $item['color_str'] = GoodsConst::getColorText($item['color']);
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
            ->field('bg.goods_color as color,bg.percentage')
            ->select()
            ->toArray();
        $percent = [];;
        $total_percent = 0;
        foreach ($list as &$item) {
            $item['color_str'] = GoodsConst::getColorText($item['color']);
            if (!isset($percent[$item['color']])) {
                $percent[$item['color']] = 0;
            }
            $percent[$item['color']] = bcadd($item['percentage'], $percent[$item['color']], 2);
            $total_percent = bcadd($total_percent, $item['percentage'], 2);
        }
        return $this->view(
            '/battle/box/goods',
            [
                'box_id'          => (int)input('box_id') ?? '',
                'box'             => $box,
                'profit_margin'   => $profit_margin ?? '',
                'red_percent'     => $percent[1] ?? 0,
                'high_percent'    => $percent[2] ?? 0,
                'middle_percent'  => $percent[3] ?? 0,
                'general_percent' => $percent[4] ?? 0,
                'white_percent'   => $percent[5] ?? 0,
                'total_percent'   => $total_percent,

            ]
        );
    }

    /**
     * 对战安慰饰品
     * @return Response
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function loserGoods()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $where = $this->buildSelectParams();


            $model = new BattlesLoserGoods();
            $count = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'goods.on_sale_stock';
                $order = 'desc';
            }
            $list = $model->alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where($where)
                ->field(
                    'bg.id,bg.goods_id,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.on_sale_stock'
                )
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
            '/battle/box/loserGoods',
            []
        );
    }


    /**
     * 赠送饰品-添加列表
     */
    public function loserGoods_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
//            $where = $this->buildSelectParams();

            $where = [];
            //排除已禁用分类下的饰品
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $all = \request()->all();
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

            $goodsIds = BattlesLoserGoods::column('goods_id');
            $count = $model->where($where)
                ->where('status', 1)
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
            '/battle/box/loserGoods_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray'  => $model::getQuality(),
                'colorArray'    => $model::getColor(),
            ]
        );
    }

    /**
     * 赠送饰品-添加
     */
    public function loserGoods_add()
    {
        $post = \request()->post();
        $goods_ids = $post['goods_ids'];
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        try {
            Db::startTrans();
            $model = new BattlesLoserGoods();
            $_goods = GoodsModel::where('status', 1)->column('show_price', 'id');
            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                $updateGoods[] = [
                    'goods_id'    => $goods_id,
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
    public function loserGoods_del()
    {
        $post = \request()->post();
        $model = new BattlesLoserGoods();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $log = Db::name('battles_log')->where('goods_id', $data['goods_id'])->find();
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


    /**
     * 失败方Ⓖ币奖励
     * @return Response|void
     */
    public function loserMallAmountGoods()
    {
        $data = Db::name('battles_loser_goods')->where('is_jkb', 1)->find();
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $amount = $post['goods_price'];
            $goods_id = add_amount_goods($amount);
            if ($data) {
                Db::name('battles_loser_goods')->where('is_jkb', 1)->update(['goods_id' => $goods_id, 'goods_price' => $amount]);
            } else {
                Db::name('battles_loser_goods')->insert(['goods_id' => $goods_id, 'goods_price' => $amount, 'is_jkb' => 1]);
            }
            return $this->success();
        }
        return $this->view('/battle/box/loserJkbGoods', [
            'goods_price' => $data['goods_price'] ?? 0,
        ]);
    }

}
