<?php

declare(strict_types=1);

namespace app\admin\controller\battle;

use app\AdminController;
use app\common\library\Lottery;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use think\facade\Db;

/**
 * box
 * 盒子测试
 * Class BoxTest
 * @package app\admin\controller
 */
class BoxTest extends AdminController
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        if (request()->isAjax()) {
            $post = request()->post();
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            $times = $post['times'];
            $boxId = $post['box_id'];
            $box = BoxModel::find($boxId);
            if (!$box) {
                return $this->error('该箱子不存在或者已被删除');
            }

            $redis = cache_handler();
            $userId = 999999999;
            $redis->del("box_bottom:$boxId:$userId");

            $_goods = Db::name('box_goods')->alias('bg')
                ->cache(false, 600, "box_goods_info:$boxId")
                ->where(['bg.box_id' => $boxId])
                ->field('bg.goods_id,bg.percentage,bg.is_bottom_times,bg.bottom_times,bg.price_type')
                ->select();
            $goodsIdArr = [];
            for ($i = 1; $i <= $times; $i++) {
                [$goods_id, $is_has_bottom] = Lottery::open($userId, (int)$boxId, $_goods);
                $goodsIdArr[] = $goods_id;
            }

            $boxPrice = round($box['discount_price'] * get_site_config('usd_to_cny'), 2);
            $boxGoodsPrice = BoxGoodsModel::alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('bg.box_id', $boxId)
                ->column('goods.pay_price', 'bg.goods_id');
            $boxGoodsName = BoxGoodsModel::alias('bg')
                ->leftJoin('goods', 'goods.id = bg.goods_id')
                ->where('bg.box_id', $boxId)
                ->column('goods.name', 'bg.goods_id');

            $goodsArr = array_count_values($goodsIdArr);
            $goodsData = [];
            foreach ($goodsArr as $key => $goods) {
                $goodsData[$key]['goods_name'] = $boxGoodsName[$key];
                $goodsData[$key]['goods_cost'] = round($boxGoodsPrice[$key] * $goods, 2);
                $goodsData[$key]['goods_num'] = $goods;
            }

            $goods_cost = 0;
            foreach ($goodsData as $goods) {
                $goods_cost += $goods['goods_cost'];
            }

            $data['times'] = $times;
            $data['get_amount'] = round($boxPrice * $times, 2);
            $data['cost_amount'] = $goods_cost;
            $data['win_loss'] = round(($data['get_amount'] - $data['cost_amount']), 2);
            $data['goods'] = array_values(array_merge($goodsData));
            $data['box_name'] = $box['name'];

            return $this->success('查询成功', null, $data);
        }

        return $this->view('/battle/boxTest/index', ['box_id' => input('box_id') ?? '']);
    }
}
