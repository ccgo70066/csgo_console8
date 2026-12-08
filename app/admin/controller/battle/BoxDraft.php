<?php

namespace app\admin\controller\battle;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\model\box\BoxDraft as BoxDraftModel;
use app\common\model\box\BoxGoodsDraft;
use app\common\model\box\BoxPriceConfig;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use app\common\service\Common;
use support\exception\BusinessException;
use support\Response;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use think\facade\Db;

/**
 * Box
 * 箱子-草稿
 * Class Goods
 * @package app\admin\controller
 */
class BoxDraft extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new BoxModel();
    }

    public function index()
    {
        $boxId = input('box_id') ?? 0;
        $boxDraft = BoxDraftModel::where('box_id', $boxId)->find();
        if (!$boxDraft) {
            $boxGoods = BoxGoodsModel::where('box_id', $boxId)->select()->toArray();
            if (count($boxGoods) > 0) {
                $boxDraftGoods = [];
                foreach ($boxGoods as $goods) {
                    $boxDraftGoods[] = [
                        'box_id'          => $goods['box_id'],
                        'box_goods_id'    => $goods['id'],
                        'goods_id'        => $goods['goods_id'],
                        'goods_price'     => $goods['goods_price'],
                        'goods_color'     => $goods['goods_color'],
                        'num'             => $goods['num'],
                        'percentage'      => $goods['percentage'],
                        'rate'            => $goods['rate'],
                        'is_bottom_times' => $goods['is_bottom_times'],
                        'bottom_times'    => $goods['bottom_times'],
                        'price_type'      => $goods['price_type'],
                        'is_cover'        => $goods['is_cover']
                    ];
                }
                $boxGoodsDraft = new BoxGoodsDraft();
                $boxGoodsDraft->insertAll($boxDraftGoods);
            }

            $box = $this->model->find($boxId);
            if ($box) {
                $insertData = [
                    'box_id'          => $box['id'],
                    'suggested_price' => $box['suggested_price'],
                    'price'           => $box['price'],
                    'discount_ratio'  => $box['discount_ratio'],
                    'discount_price'  => $box['discount_price'],
                    'goods_num'       => $box['goods_num'],
                ];
                BoxDraftModel::create($insertData);
            }
        }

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

            $model = new BoxGoodsDraft();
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
                bg.price_type,bg.is_cover,bg.goods_color,bg.goods_price,goods.original_price,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.on_sale_stock,goods.color,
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
                $item['color_str'] = GoodsConst::getColorText($item['goods_color']);
                $item['goods_price'] = CommonConst::displayPrice($item['goods_price']);
                $item['show_price'] = CommonConst::displayPrice($item['show_price']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $boxDraft = BoxDraftModel::where('box_id', $boxId)->find();
        if ($boxDraft['suggested_price'] > 0 && $boxDraft['discount_price'] > 0) {
            $profit_margin = round($boxDraft['suggested_price'] / $boxDraft['discount_price'] * 100, 2) . '%';
        }
        $boxDraft['discount_price'] = CommonConst::displayPrice($boxDraft['discount_price']);
        //箱子现价：box 表线上销售价，草稿未发布时与线上价可能不一致，仅供对照不可编辑
        $currentPrice = CommonConst::displayPrice($this->model->where('id', $boxId)->value('discount_price'));

        //统计取草稿表数据（页面编辑的就是 box_goods_draft），并按调整颜色 bg.goods_color 分组，
        //与 goods_edit 口径一致；若按饰品默认颜色 goods.color 分组，调整成红色的饰品不会被计入
        $percent = [];
        $total_percent = 0;
        $list = BoxGoodsDraft::alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('bg.box_id', $boxId)
            ->field('bg.goods_color,bg.percentage')
            ->select()
            ->toArray();

        foreach ($list as $item) {
            if (!isset($percent[$item['goods_color']])) {
                $percent[$item['goods_color']] = 0;
            }
            $percent[$item['goods_color']] = bcadd($item['percentage'], $percent[$item['goods_color']], 4);
            $total_percent = bcadd($total_percent, $item['percentage'], 4);
        }
        foreach ($percent as &$colorPercent) {
            $colorPercent = (float)$colorPercent;
        }
        unset($colorPercent);
        $total_percent = (float)$total_percent;

        return $this->view(
            '/battle/boxDraft/index',
            [
                'box_id'          => $boxId,
                'box'             => $boxDraft,
                'current_price'   => $currentPrice,
                'profit_margin'   => $profit_margin ?? '',
                'general_percent' => $percent[4] ?? 0,
                'red_percent'     => $percent[1] ?? 0,
                'middle_percent'  => $percent[3] ?? 0,
                'high_percent'    => $percent[2] ?? 0,
                'white_percent'   => $percent[5] ?? 0,
                'total_percent'   => round($total_percent, 4),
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
            $model = new BoxGoodsDraft();
            $updateGoods = [];
            foreach ($goods_ids as $goods_id) {
                $goods = GoodsModel::where('id', $goods_id)->field('show_price,color')->find();
                $updateGoods[] = [
                    'box_id'       => $post['box_id'],
                    'goods_id'     => $goods_id,
                    'goods_price'  => $goods['show_price'],
                    'goods_color'  => $goods['color'],
                    'bottom_times' => $box['bottom_times'],
                ];
            }
            $model->insertAll($updateGoods);

            $goods_num = $model->where('box_id', $post['box_id'])->count();
            //重置盒子状态
            BoxDraftModel::where(['box_id' => $post['box_id'],])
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
        $model = new BoxGoodsDraft();
        $goods = $model::find($post['id']);
        if (!$goods) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $_field = ['goods_color', 'percentage', 'is_bottom_times', 'bottom_times', 'price_type', 'is_cover', 'rate'];
        if (!in_array($post['field'], $_field)) {
            return $this->error('更新参数错误');
        }
        if (!is_numeric($post['value'])) {
            return $this->error('非法更新参数错误');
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

        $boxId = $goods['box_id'];
        $list = BoxGoodsDraft::alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('bg.box_id', $boxId)
            ->field('bg.goods_color,bg.percentage')
            ->select()
            ->toArray();
        $percent = [];
        $total_percent = 0;
        foreach ($list as $item) {
            if (!isset($percent[$item['goods_color']])) {
                $percent[$item['goods_color']] = 0;
            }
            $percent[$item['goods_color']] = bcadd($item['percentage'], $percent[$item['goods_color']], 4);
            $total_percent = bcadd($total_percent, $item['percentage'], 4);
        }
        foreach ($percent as &$colorPercent) {
            $colorPercent = (float)$colorPercent;
        }
        unset($colorPercent);
        return $this->success(
            '操作成功！',
            '',
            [
                'general_percent' => $percent[4] ?? 0,
                'red_percent'     => $percent[1] ?? 0,
                'middle_percent'  => $percent[3] ?? 0,
                'high_percent'    => $percent[2] ?? 0,
                'white_percent'   => $percent[5] ?? 0,
                'totalPercentage' => (float)$total_percent,
            ]
        );
    }

    /**
     * 盒子的饰品-删除
     */
    public function goods_del()
    {
        $post = \request()->post();
        $model = new BoxGoodsDraft();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        try {
            Db::startTrans();
            $model->where(['id' => $post['id'],])->delete();

            $goods_num = $model->where('box_id', $data['box_id'])->count();
            //重置盒子状态
            BoxDraftModel::where(['box_id' => $data['box_id'],])
                ->update([
                    'goods_num' => $goods_num,
                ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }

        $goods = $model->alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('box_id', $data['box_id'])
            ->field('bg.id,bg.percentage,bg.num,goods.show_price')
            ->select()
            ->toArray();

        $suggestedPrice = 0;
        $boxPrice = 0;
        $discountPrice = 0;
        if ($goods) {
            foreach ($goods as &$item) {
                $item['percent_price'] = round($item['percentage'] / 100 * $item['show_price'], 3);
            }
            //得到市场建议价格
            $suggestedPrice = array_sum(array_column($goods, 'percent_price'));
            //根据盒子价格管控-得到盒子价格
            $boxPrice = BoxPriceConfig::getBoxPrice($suggestedPrice);
            $discountPrice = round($boxPrice * $data['discount_ratio'] / 100, 2);
        }
        BoxDraftModel::where('box_id', $data['box_id'])
            ->update([
                'suggested_price' => round($suggestedPrice, 2),
                'price'           => round($boxPrice, 2),
                'discount_price'  => round($discountPrice, 2),
            ]);
        return $this->success('操作成功，请重新核算盒子的概率！');
    }

    /**
     * 盒子计算概率
     */
    public function goods_calculate()
    {
        $post = \request()->post();
        $boxId = $post['box_id'] ?? 0;
        $box = BoxDraftModel::where('box_id', $post['box_id'])->find();
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }

        $model = new BoxGoodsDraft();
        $goodsNum = $model->where('box_id', $boxId)->group('goods_id')->count();
        if ($goodsNum <= 1) {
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
                $item['total_price'] = round($item['show_price'] * $item['num'], 4);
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
                    $item['factor'] = round($maxGoods / $item['total_price'], 6);
                }
            }
            //得到-因素之和；根据因素之和求计算概率、价格
            //概率 = 因素/因素之和
            //价格 = 售价*概率
            $total_factor = array_sum(array_column($goods, 'factor'));
            foreach ($goods as &$item) {
                $item['percentage'] = round($item['factor'] / $total_factor * 100, 4);
                if ($item['percentage'] == 0) {
                    $item['percentage'] = 0.0001;
                }
                $item['_price'] = round($item['percentage'] / 100 * $item['total_price'], 4);
                if ($item['_price'] == 0) {
                    $item['_price'] = 0.0001;
                }
            }
            //得到市场建议价格
            $suggestedPrice = array_sum(array_column($goods, '_price'));
            $updateArray = [];
            foreach ($goods as $value) {
                $updateArray[] = [
                    'id'         => $value['id'],
                    'percentage' => sprintf('%.4f', $value['percentage']),
                ];
            }
            $model->saveAll($updateArray);
//            $boxPrice = round($suggestedPrice*get_site_config('box_sell_price_multiple'), 2);
            //根据盒子价格管控-得到盒子价格
            $boxPrice = BoxPriceConfig::getBoxPrice($suggestedPrice);

            $discountPrice = CommonConst::displayPrice($boxPrice * $box->discount_ratio / 100);
            if ($discountPrice == 0) {
                $discountPrice = 0.01;
            }
            BoxDraftModel::where('box_id', $boxId)->update([
                'suggested_price' => $suggestedPrice,
                'price'           => $boxPrice,
                'discount_price'  => $discountPrice,
            ]);

            $totalPercentage = array_sum(array_column($goods, 'percentage'));

            $show = [
                'suggested_price' => $suggestedPrice,
                'price'           => $boxPrice,
                'discount_price'  => CommonConst::displayPrice($discountPrice),
                'profit_margin'   => round($suggestedPrice / $discountPrice * 100, 2) . '%',
                'totalPercentage' => round($totalPercentage, 4),
            ];
            Db::commit();
        } catch (\Throwable $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }

        return $this->success('操作成功', '', $show);
    }

    public function goods_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $box_id = input('box_id');
//            $where = $this->buildSelectParams();

            $where = [['is_jkb', '=', 0], ['is_del', '=', 0]];
            //排除已禁用分类下的饰品
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $all = \request()->all();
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
            if (!isset($all['price_min']) && !empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (isset($all['price_min']) && isset($all['price_max'])) {
                if ($all['price_min'] > $all['price_max']) {
                    return $this->error('最小价不能大于最大价');
                }
                $where[] = ['show_price', 'between', [$all['price_min'], $all['price_max']]];
            }

            $goodsIds1 = BoxGoodsDraft::where('box_id', $box_id)->column('goods_id');
            $goodsIds2 = BoxGoodsModel::where('box_id', $box_id)->column('goods_id');
            $goodsIds = array_unique(array_merge($goodsIds1, $goodsIds2));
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

        $boxId = input('box_id') ?? 0;
        return $this->view(
            '/battle/boxDraft/goods_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray'  => $model::getQuality(),
                'colorArray'    => $model::getColor(),
                'box_id'        => $boxId,
            ]
        );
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
        $model = new BoxGoodsDraft();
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
        try {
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

            //设置-概率
            foreach ($goods as &$item) {
                if ($item['id'] == $_goods['id']) {
                    $item['percentage'] = $post['value'];
                }
            }
            unset($item);

            //概率之和（基于真实概率统计，不受下方价格计算兜底值影响）
            $totalPercentage = array_sum(array_column($goods, 'percentage'));

            foreach ($goods as &$item) {
                //价格计算时对 0 概率做兜底，避免 _price 为 0，但不修改真实 percentage
                $calcPercentage   = $item['percentage'] == 0 ? 0.001 : $item['percentage'];
                $item['_price'] = round((double)$calcPercentage / 100 * (double)$item['total_price'], 3);
                if ($item['_price'] == 0) {
                    $item['_price'] = 0.001;
                }
            }
            unset($item);

            //得到市场建议价格
            $suggestedPrice = array_sum(array_column($goods, '_price'));
            //根据盒子价格管控-得到盒子价格
            $boxPrice = BoxPriceConfig::getBoxPrice($suggestedPrice);

            $discountPrice = round($boxPrice * $box->discount_ratio / 100, 2);
            if ($discountPrice == 0) {
                $discountPrice = 0.01;
            }

//            if ($totalPercentage > 100.1 || $totalPercentage < 99.9) {
//                return $this->error('该盒子概率设置不合理（允许范围99.9%~100.1%），当前总概率(' . $totalPercentage . '%),请调整后再发布');
//            }

            $model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);

            $show = [
                'suggested_price' => round($suggestedPrice, 2),
                'price'           => round($boxPrice, 2),
                'discount_price'  => round($discountPrice, 2),
                'profit_margin'   => round($suggestedPrice / $discountPrice * 100, 2) . '%',
                'totalPercentage' => round($totalPercentage, 3),
            ];
        } catch (\Exception $exception) {
            error_log_out($exception);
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
        $discount_ratio = $post['discount_ratio'];
        $discountPrice = CommonConst::displayPrice($post['discount_price']);

        $model = new BoxGoodsDraft();
        $goods = $model->alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('box_id', $boxId)
            ->field('bg.id,bg.percentage,bg.num,goods.show_price')
            ->select()
            ->toArray();
        if (isset($post['goods'])) {
            $_goods = $post['goods'];
            //设置-概率
            foreach ($goods as &$item) {
                foreach ($_goods as &$_good) {
                    if ($item['id'] == $_good['id'] && isset($_good['percentage'])) {
                        $item['percentage'] = $_good['percentage'];
                    }
                }
            }
        }
        //概率之和
        $total_percentage = array_sum(array_column($goods, 'percentage'));
        if ($total_percentage > 100.1 || $total_percentage < 99.9) {
            return $this->error('该盒子概率设置不合理（允许范围99.9%~100.1%），当前总概率(' . $total_percentage . '%),请调整后再发布');
        }

        try {
            Db::startTrans();
            if (isset($post['goods'])) {
                $model->saveAll($_goods);
            }
            BoxDraftModel::where('box_id', $boxId)
                ->update([
                    'suggested_price' => $suggestedPrice,
                    'price'           => $boxPrice ?? 0,
                    'discount_ratio'  => $discount_ratio ?? 0,
                    'discount_price'  => $discountPrice ?? 0,
                ]);
            $draftGoods = $model->where('box_id', $boxId)->select()->toArray();
            $baseGoodsIds = BoxGoodsModel::where('box_id', $boxId)->column('goods_id');
            $updateData = [];
            $insertData = [];
            if (count($baseGoodsIds) > 0) {
                foreach ($draftGoods as $draftGood) {
                    if (in_array($draftGood['goods_id'], $baseGoodsIds)) {
                        $updateData[] = [
                            'id'              => $draftGood['box_goods_id'],
                            'box_id'          => $draftGood['box_id'],
                            'goods_id'        => $draftGood['goods_id'],
                            'goods_color'     => $draftGood['goods_color'],
                            'goods_price'     => $draftGood['goods_price'],
                            'num'             => $draftGood['num'],
                            'percentage'      => $draftGood['percentage'],
                            'rate'            => $draftGood['rate'],
                            'is_bottom_times' => $draftGood['is_bottom_times'],
                            'bottom_times'    => $draftGood['bottom_times'],
                            'price_type'      => $draftGood['price_type'],
                            'is_cover'        => $draftGood['is_cover']
                        ];
                    } else {
                        $insertData[] = [
                            'box_id'          => $draftGood['box_id'],
                            'goods_id'        => $draftGood['goods_id'],
                            'goods_color'     => $draftGood['goods_color'],
                            'goods_price'     => $draftGood['goods_price'],
                            'num'             => $draftGood['num'],
                            'percentage'      => $draftGood['percentage'],
                            'rate'            => $draftGood['rate'],
                            'is_bottom_times' => $draftGood['is_bottom_times'],
                            'bottom_times'    => $draftGood['bottom_times'],
                            'price_type'      => $draftGood['price_type'],
                            'is_cover'        => $draftGood['is_cover']
                        ];
                    }
                }
            } else {
                foreach ($draftGoods as $draftGood) {
                    $insertData[] = [
                        'box_id'          => $draftGood['box_id'],
                        'goods_id'        => $draftGood['goods_id'],
                        'goods_price'     => $draftGood['goods_price'],
                        'goods_color'     => $draftGood['goods_color'],
                        'num'             => $draftGood['num'],
                        'percentage'      => $draftGood['percentage'],
                        'rate'            => $draftGood['rate'],
                        'is_bottom_times' => $draftGood['is_bottom_times'],
                        'bottom_times'    => $draftGood['bottom_times'],
                        'price_type'      => $draftGood['price_type'],
                        'is_cover'        => $draftGood['is_cover']
                    ];
                }
            }

            $boxGoods = new BoxGoodsModel();
            //草稿中饰品被删除-处理-start
            $draftGoodsIds = array_column($draftGoods, 'goods_id');
            $delBaseGoodsIds = [];
            foreach ($baseGoodsIds as $baseGoodsId) {
                if (!in_array($baseGoodsId, $draftGoodsIds)) {
                    array_push($delBaseGoodsIds, $baseGoodsId);
                }
            }
            if (count($delBaseGoodsIds) > 0) {
                $boxGoods->whereIn('goods_id', $delBaseGoodsIds)->delete();
            }

            if (count($updateData) + count($insertData) < 3) {
                throw new BusinessException(__('发布失败，箱子饰品数量必需不少于3件'));
            }

            //草稿中饰品被删除-处理-end
            if (count($updateData) > 0) {
                $boxGoods->saveAll($updateData);
            }
            if (count($insertData) > 0) {
                $boxGoods->insertAll($insertData);
            }

            BoxModel::where('id', $boxId)
                ->update([
                    'suggested_price' => $suggestedPrice,
                    'price'           => $boxPrice ?? 0,
                    'discount_ratio'  => $discount_ratio ?? 0,
                    'discount_price'  => $discountPrice ?? 0,
                    'goods_num'       => count($updateData) + count($insertData),
                    'is_calculate'    => 1,
                    'is_price_change' => 0,
                ]);

            BoxDraftModel::where('box_id', $boxId)->delete();
            BoxGoodsDraft::where('box_id', $boxId)->delete();
            Db::commit();
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('发布操作成功', '');
    }

    /**
     * 箱子编辑饰品-保存草稿
     * @return Response
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function goods_save_draft()
    {
        $post = \request()->post();
        $boxId = $post['box_id'] ?? 0;
        $box = $this->model->find($post['box_id']);
        if (!$box) {
            return $this->error('该盒子不存在或者已被删除');
        }
        $suggestedPrice = $post['suggested_price'];
        $boxPrice = $post['price'];
        $discount_ratio = $post['discount_ratio'];
        $discountPrice = $post['discount_price'];

        $model = new BoxGoodsDraft();
        $goods = $model->alias('bg')
            ->leftJoin('goods', 'goods.id = bg.goods_id')
            ->where('box_id', $boxId)
            ->field('bg.id,bg.percentage,bg.num,goods.show_price')
            ->select()
            ->toArray();
        if (isset($post['goods'])) {
            $_goods = $post['goods'];
            //设置-概率
            foreach ($goods as &$item) {
                foreach ($_goods as &$_good) {
                    if ($item['id'] == $_good['id'] && isset($_good['percentage'])) {
                        $item['percentage'] = $_good['percentage'];
                    }
                }
            }
        }

        //概率之和
        $total_percentage = array_sum(array_column($goods, 'percentage'));
        if ($total_percentage > 100.1 || $total_percentage < 99.9) {
            return $this->error('该盒子概率设置不合理（允许范围99.9%~100.1%），当前总概率(' . $total_percentage . '%),请调整后再发布');
        }

        try {
            Db::startTrans();
            if (isset($post['goods'])) {
                $model->saveAll($_goods);
            }
            //TODO::箱子折扣率被修改
            BoxDraftModel::where('box_id', $boxId)
                ->update([
                    'suggested_price' => $suggestedPrice,
                    'price'           => $boxPrice,
                    'discount_ratio'  => $discount_ratio,
                    'discount_price'  => $discountPrice,
                ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('保存操作成功', '');
    }
}
