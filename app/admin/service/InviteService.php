<?php

namespace app\admin\service;

use app\common\ConstDefined\UserBusinessConst;
use app\common\model\user\UserBusiness;
use think\facade\Db;

class InviteService
{
    /**
     * 充值的推广统计
     * @param $user_id int 充值用户ID
     * @param $amount  int 充值JKB
     * @return void
     */
    public static function recharge($user_id, $amount)
    {
        $parent_id = Db::name('user')
            ->where('id', $user_id)
            ->value('parent_id');
        if (!$parent_id) {
            return;
        }
        $level = Db::name('user_business')
            ->where('id', $parent_id)
            ->value('promotion_level');
        if (!$level) {
            return;
        }
        $give_ratio = Db::name('invite_level')
            ->where('status', 1)
            ->where('level', $level)
            ->value('give_ratio');
        $reward_amount = bcdiv($give_ratio * $amount, 100, 2);
        $sel = Db::name('invite')
            ->where(['user_id' => $parent_id, 'sub_user_id' => $user_id])
            ->find();
        if ($sel) {
            Db::name('invite')->where(['user_id' => $parent_id, 'sub_user_id' => $user_id])
                ->inc('recharge_amount', $amount)
                ->inc('recharge_times')
                ->inc('reward_amount', $reward_amount)
                ->update();
        } else {
            Db::name('invite')->insert([
                'user_id'         => $parent_id,
                'sub_user_id'     => $user_id,
                'reward_amount'   => $reward_amount,
                'recharge_amount' => $amount,
                'recharge_times'  => 1
            ]);
        }

//        UserBusiness::change($parent_id, 'amount', $reward_amount, 1, 11, '邀请充值提成');
                UserBusiness::incr($parent_id,'amount',$reward_amount,UserBusinessConst::FROM_INVITE,false,'邀请充值提成');

        //上级的推广统计更新
        Db::name('user_business')->where('id', $parent_id)
            ->inc('total_promotion', $amount)
            ->inc('total_invite_reward', $reward_amount)
            ->update();

        //上级当前应该拥有的等级
        $promotion_level = Db::name('invite_level')
            ->where('accumulate_num', '<=', $level['total_promotion'] + $amount)
            ->order('level', 'desc')
            ->value('level');

        //上级的推广等级升级
        if ($level['promotion_level'] < $promotion_level) {
            db('user_business')
                ->where('id', $parent_id)
                ->update(['promotion_level' => $promotion_level]);
        }
    }
}
