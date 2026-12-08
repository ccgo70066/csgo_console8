<?php

namespace app\common\service;

use app\common\model\user\UserCommission;
use think\facade\Db;

class InviteService
{
    /**
     * 充值的推广统计
     * @param $user_id int 充值用户ID
     * @param $amount  int 充值JKB
     * @return void
     */
    public static function recharge($user_id, $amount, $order_no = '')
    {
        $parent_id = Db::name('user')->where('id', $user_id)->value('parent_id');
        if (!$parent_id) {
            return;
        }

        $pUser = Db::name('user')->where('id', $parent_id)->find();
        if ($pUser['parent_id'] == 0 && $pUser['agent_id'] > 0) {
            return;
        }

        $level = Db::name('user_business')->where('id', $parent_id)->field('total_promotion,promotion_level')->find();
        if (!$level) {
            return;
        }
        //上级当前应该拥有的等级
        $promotion_level = Db::name('invite_level')
            ->where('accumulate_num', '<=', $level['total_promotion'] + $amount)
            ->order('level', 'desc')
            ->value('level');


        $level = Db::name('user_business')->where('id', $parent_id)->field('total_promotion,promotion_level')->find();
        $give_ratio = Db::name('invite_level')
            ->where('status', 1)
            ->where('level', $level['promotion_level'])
            ->value('give_ratio');
        $reward_amount = bcmul($give_ratio / 100, $amount, 4);
        $sel = Db::name('invite')->where(['user_id' => $parent_id, 'sub_user_id' => $user_id])->find();
        $date = date('Y-m-d', time());
        $sel_detail = Db::name('invite_detail')->where(['user_id' => $parent_id, 'sub_user_id' => $user_id, 'date' => $date])->find();
        Db::name('invite_recharge_log')->insert([
            'order_no'        => $order_no,
            'user_id'         => $parent_id,
            'sub_user_id'     => $user_id,
            'recharge_amount' => $amount,
            'reward_amount'   => $reward_amount,
            'give_ratio'      => $give_ratio,
        ]);
        if ($sel_detail) {
            Db::name('invite_detail')->where(['user_id' => $parent_id, 'sub_user_id' => $user_id, 'date' => $date])
                ->inc('recharge_amount', $amount)
                ->inc('recharge_times')
                ->inc('reward_amount', $reward_amount)
                ->update();
        } else {
            Db::name('invite_detail')->insert([
                'user_id'         => $parent_id,
                'sub_user_id'     => $user_id,
                'reward_amount'   => $reward_amount,
                'recharge_amount' => $amount,
                'recharge_times'  => 1,
                'date'            => $date,
            ]);
        }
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
        if ($reward_amount > 0) {
            UserCommission::addReward($parent_id, $reward_amount, $user_id, $order_no, '邀请充值返佣');
        }

        Db::name('user_business')->where('id', $parent_id)
            ->inc('total_promotion', $amount)
            ->inc('total_invite_reward', $reward_amount)
            ->update(['promotion_level' => $promotion_level]);
    }
}
