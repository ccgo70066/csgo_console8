<?php

namespace app\admin\service;

use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxPriceConfig;
use think\facade\Db;

class BattleBoxService
{

    /**
     * 开箱统计
     * @param int $boxId
     * @param int $day
     * @param int $type
     * @return string|void|null
     */
    public static function boxStatistics(int $boxId, int $day = 0)
    {
        try {
            $where = [];
            if ($day > 0) {
                if ($day == 1) {
                    $time = date('Y-m-d 00:00:00', strtotime(datetime()));
                    $where[] = ['log.create_time', '>=', $time];
                } else {
                    $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                    $where[] = ['log.create_time', '>=', $time];
                }
            }
            $income = Db::name('battles_log')->alias('log')
                ->leftJoin('box', 'box.id=log.box_id')
                ->leftJoin('user', 'log.user_id=user.id')
                ->where('log.box_id', $boxId)
                ->where('user.type', 1)
                ->where($where)
                ->sum('discount_price');

            $cost_where = [];
            $battlesIds = Db::name('battles_box')->where('box_id', $boxId)->column('battles_id');
            if (count($battlesIds)) {
                $battlesIds = array_unique($battlesIds);
                $cost_where[] = ['log.battles_id', 'in', $battlesIds];
            }
            $cost = Db::name('battles_user')->alias('log')
                ->leftJoin('user', 'log.user_id=user.id')
                ->whereIn('is_winner', [1, 2, 3])
                ->where($cost_where)
                ->where('user.type', 1)
                ->where($where)
                ->sum('winner_income');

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
                    $where[] = ['log.create_time', '>=', $time];
                } else {
                    $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                    $where[] = ['log.create_time', '>=', $time];
                }
            }
            $times = Db::name('battles_log')->alias('log')
                ->leftJoin('user', 'log.user_id=user.id')
                ->where('log.box_id', $boxId)
                ->where('user.type', 1)
                ->where($where)
                ->count();
            return $times;
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }
}
