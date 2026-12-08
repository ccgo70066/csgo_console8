<?php

namespace app\admin\service;

use app\common\model\log\Invite;
use app\common\model\log\UserBag;
use app\common\model\payx\PayxOrder;
use app\common\model\user\UserBusinessLogV2;

class UserService
{
    /**
     * 获取用户下级注册人数
     * @param $userId
     * @return int|\think\db\Query
     * @throws \think\db\exception\DbException
     */
    public static function getRegUserNum($userId)
    {
        $regNum = Invite::where('user_id', $userId)->count();
        return $regNum;
    }

    public static function getRechargeTotal($userId, $day = 0)
    {
        $where = [];
        if ($day > 0) {
            if ($day == 1) {
                $time = date('Y-m-d 00:00:00', strtotime(datetime()));
                $where[] = ['paid_at', '>=', $time];
            } else {
                $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                $where[] = ['paid_at', '>=', $time];
            }
        }
        return PayxOrder::where('user_id', $userId)
            ->where('status', 1)
            ->where($where)
            ->sum('amount');
    }

    public static function getBagTotal($userId)
    {
        return UserBag::where('user_id', $userId)
            ->where('take_delivery', '<>', 2)
            ->where('is_sell', 0)
            ->sum('goods_original_price');
    }

    public static function getGiveTotal($userId, $day = 0)
    {
        $where = [];
        if ($day > 0) {
            if ($day == 1) {
                $time = date('Y-m-d 00:00:00', strtotime(datetime()));
                $where[] = ['create_time', '>=', $time];
            } else {
                $time = date('Y-m-d H:i:s', strtotime(datetime() . ' -' . $day . ' day'));
                $where[] = ['create_time', '>=', $time];
            }
        }

        // 流水实际写在 user_business_log_v2（旧表 user_business_log 自 2025-03 已停写）
        // cate=1 入账、cate=0 扣减，取净增加额，与旧写法 sum(amount) − sum(origin_amount) 等价
        $cost1 = UserBusinessLogV2::where('user_id', $userId)
            ->whereIn('from', [11, 13, 14, 16, 18, 19, 26])
            ->where('cate', 1)
            ->where($where)
            ->sum('change_amount');
        $cost2 = UserBusinessLogV2::where('user_id', $userId)
            ->whereIn('from', [11, 13, 14, 16, 18, 19, 26])
            ->where('cate', 0)
            ->where($where)
            ->sum('change_amount');
        return bcsub($cost1, $cost2, 2);
    }
}
