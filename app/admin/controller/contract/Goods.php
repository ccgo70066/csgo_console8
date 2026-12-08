<?php

namespace app\admin\controller\contract;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\model\contract\ContractGoods as ContractGoodsModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use support\Response;
use think\facade\Db;

/**
 * 合约饰品
 * 添加流程参考箱子列表的饰品维护（BoxDraft）：弹窗选择饰品 -> 批量添加
 * Class Goods
 */
class Goods extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new ContractGoodsModel();
    }

    /**
     * 合约饰品列表
     * @return Response
     */
    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['goods_name'])) {
                $where[] = ['goods.name', 'like', '%' . $all['goods_name'] . '%'];
            }

            $count = $this->model->alias('cg')
                ->leftJoin('goods', 'goods.id = cg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;
            $list  = $this->model->alias('cg')
                ->leftJoin('goods', 'goods.id = cg.goods_id')
                ->where($where)
                ->field('cg.id,cg.goods_id,cg.goods_price,cg.goods_color,goods.name as goods_name,
                goods.image as goods_image,goods.original_price,goods.show_price,goods.on_sale_stock')
                ->order('goods.show_price', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['color_str']    = GoodsConst::getColorText($item['goods_color']);
                $item['goods_image']  = cdnurl($item['goods_image']);
                $item['price_change'] = $item['goods_price'] <> $item['show_price'] ? 1 : 0;
                $item['goods_price']  = CommonConst::displayPrice($item['goods_price']);
                $item['show_price']   = CommonConst::displayPrice($item['show_price']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/contract/goods/index');
    }

    /**
     * 饰品-添加列表（排除已添加的饰品）
     * @return Response
     */
    public function goods_list(): Response
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

            $where = [['is_jkb', '=', 0], ['is_del', '=', 0]];
            //排除已禁用分类下的饰品
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $all     = \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', '%' . $all['name'] . '%'];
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
            if (empty($all['price_min']) && !empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (!empty($all['price_min']) && !empty($all['price_max'])) {
                if ($all['price_min'] > $all['price_max']) {
                    return $this->error('最小价不能大于最大价');
                }
                $where[] = ['show_price', 'between', [$all['price_min'], $all['price_max']]];
            }

            $goodsIds = $this->model->column('goods_id');
            $count    = $model->where($where)
                ->where('status', 1)
                ->whereNotIn('id', $goodsIds)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort  = 'on_sale_stock';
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
            $qualityArray  = $model::getQuality();
            $colorArray    = $model::getColor();
            foreach ($list as &$item) {
                $item['image']         = cdnurl($item['image']);
                $item['category_name'] = $categoryArray[$item['category_id']] ?? '';
                $item['exterior_str']  = $exteriorArray[$item['exterior']] ?? '';
                $item['quality_str']   = $qualityArray[$item['quality']] ?? '';
                $item['color_str']     = $colorArray[$item['color']] ?? '';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/contract/goods/goods_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray'  => $model::getQuality(),
                'colorArray'    => $model::getColor(),
            ]
        );
    }

    /**
     * 饰品-批量添加
     * @return Response
     */
    public function goods_add(): Response
    {
        $post      = \request()->post();
        $goods_ids = $post['goods_ids'] ?? [];
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        try {
            Db::startTrans();
            //过滤已添加的饰品
            $exists      = $this->model->whereIn('goods_id', $goods_ids)->column('goods_id');
            $updateGoods = [];
            foreach (array_diff($goods_ids, $exists) as $goods_id) {
                $goods         = GoodsModel::where('id', $goods_id)->field('show_price,color')->find();
                $updateGoods[] = [
                    'goods_id'    => $goods_id,
                    'goods_price' => $goods['show_price'],
                    'goods_color' => $goods['color'],
                ];
            }
            if (!count($updateGoods)) {
                Db::rollback();
                return $this->error('所选饰品均已添加');
            }
            $this->model->insertAll($updateGoods);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功！');
    }

    /**
     * 饰品-编辑（调整颜色、添加时价格）
     * @return Response
     */
    public function goods_edit(): Response
    {
        $post  = \request()->post();
        $goods = $this->model->find($post['id']);
        if (!$goods) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $_field = ['goods_color', 'goods_price'];
        if (!in_array($post['field'], $_field)) {
            return $this->error('更新参数错误');
        }
        $this->model->where('id', $post['id'])->update([$post['field'] => $post['value']]);
        return $this->success('操作成功！');
    }

    /**
     * 饰品-删除
     * @return Response
     */
    public function goods_del(): Response
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    /**
     * 饰品-批量删除
     * @return Response
     */
    public function goods_batch_del(): Response
    {
        $ids = array_values(array_filter((array)input('ids')));
        if (empty($ids)) {
            return $this->error('请选择要删除的饰品后再试');
        }
        try {
            Db::startTrans();
            $this->model->whereIn('id', $ids)->delete();
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('删除成功！');
    }
}
