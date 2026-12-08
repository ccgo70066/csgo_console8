<?php

namespace app\admin\service;

use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxPriceConfig;
use extend\util\Notice;
use think\facade\Db;

class BoxService
{
    /**
     * 全量同步价格后：按新饰品价格重算含变动饰品箱子的玩家利润率（新建议价/箱子售价），
     * 利润率高于期望阈值 user_rate_limit 的箱子禁用，并将被禁用箱子 id 发送到 telegram 通知群
     * @param array $changedIds 本次价格有变动的饰品 id
     */
    public static function checkProfitRateAndDisable(array $changedIds)
    {
        try {
            $boxIds = BoxGoodsModel::whereIn('goods_id', $changedIds)->column('box_id');
            $boxIds = array_values(array_unique($boxIds));
            debugLog('auto sync', 'box change', $boxIds);
            // 仅处理启用中、已配置期望阈值且有售价的箱子，阈值未配置的不管控
            $boxes = BoxModel::whereIn('id', $boxIds)
                ->where('status', 1)
                ->whereNotNull('user_rate_limit')
                ->where('discount_price', '>', 0)
                ->column('user_rate_limit,discount_price', 'id');
            $disabledIds = [];
            foreach ($boxes as $boxId => $box) {
                $goods = BoxGoodsModel::alias('bg')
                    ->leftJoin('goods', 'goods.id = bg.goods_id')
                    ->where('bg.box_id', $boxId)
                    ->field('bg.percentage,bg.num,goods.show_price')
                    ->select()
                    ->toArray();
                // 与 calcBoxPriceInfo 统一口径：小计取整4位、概率价取整4位、0兜底0.0001
                $suggestedPrice = 0;
                foreach ($goods as $item) {
                    $totalPrice = round($item['show_price'] * $item['num'], 4);
                    $percentage = $item['percentage'] == 0 ? 0.0001 : $item['percentage'];
                    $price = round($percentage / 100 * $totalPrice, 4);
                    if ($price == 0) {
                        $price = 0.0001;
                    }
                    $suggestedPrice += $price;
                }
                if ($suggestedPrice / $box['discount_price'] > $box['user_rate_limit']) {
                    BoxModel::where('id', $boxId)->update(['status' => 0]);
                    $disabledIds[] = $boxId;
                }
            }
            debugLog('auto sync', 'box disable', $disabledIds);
            if ($disabledIds) {
                Notice::sendTelegramBox('玩家利润率超出期望阈值，已自动禁用以下箱子：' . implode(',', $disabledIds));
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    /*
     * 同步饰品价格
     */
    public static function syncGoodsPrice($boxId)
    {
        try {
            Db::startTrans();
            BoxModel::where('id', $boxId)->update([
                      'is_price_change' => 1,
                  ]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
        }
    }

    /**
     * 开箱统计
     * @param int $boxId
     * @param int $day
     * @param int $type
     * @return string|void|null
     */
    public static function boxStatistics(int $boxId, int $day = 0, int $type = 1)
    {
        try {
            $where = [];
            if ($day > 0) {
                if ($day == 1) {
                    $time = date('Y-m-d 00:00:00', strtotime(datetime()));
                    $where[] = ['box.create_time', '>=', $time];
                } else {
                    $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                    $where[] = ['box.create_time', '>=', $time];
                }
            }
            $income = Db::name('box_order')->alias('box')
                ->leftJoin('user', 'box.user_id=user.id')
                ->where('box_id', $boxId)
                ->where('user.type', 1)
                ->where($where)
                ->sum('pay_price');

            $cost = Db::name('box_order')->alias('box')
                ->leftJoin('user', 'box.user_id=user.id')
                ->leftJoin('user_bag', 'box.id=user_bag.relation_id')
                ->where('box_id', $boxId)
                ->where('user.type', 1)
                ->where('user_bag.type', $type)
                ->where($where)
                ->sum('goods_price');
            $profit = round($income - $cost, 2);
            return $profit;
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    /**
     * 开箱次数
     * @param int $boxId
     * @param int $day
     * @return int|void
     */
    public static function boxOpenTimes(int $boxId, int $day = 0)
    {
        try {
            $where = [];
            if ($day > 0) {
                if ($day == 1) {
                    $time = date('Y-m-d 00:00:00', strtotime(datetime()));
                    $where[] = ['box.create_time', '>=', $time];
                } else {
                    $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                    $where[] = ['box.create_time', '>=', $time];
                }
            }
            $times = Db::name('box_order')->alias('box')
                ->leftJoin('user', 'box.user_id=user.id')
                ->where('box_id', $boxId)
                ->where('user.type', 1)
                ->where($where)
                ->sum('times');
            return (int)$times;
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }
}
