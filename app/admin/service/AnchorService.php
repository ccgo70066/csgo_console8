<?php

namespace app\admin\service;

use app\common\library\Message;
use GatewayClient\Gateway;
use think\Exception;
use think\facade\Db;

class AnchorService
{
    public function socketRechargeNotice($data, $userId = '')
    {
        Gateway::sendToUid($userId, Message::json(Message::CMD_RECHARGE_SUCCESS, [
            'order_no'     => $data['order_no'],
            'order_amount' => $data['order_amount'],
            'amount'       => $data['business_amount'],
            'order_status' => 1,
        ]));
    }

    /**
     * 主播统计
     * @param $data
     */
    public static function autoAnchorStatistics($data)
    {
        try {
            $day = datetime('-1 day', 'Y-m-d');
            $isExist = Db::name('anchor_statistics')
                ->where('anchor_id', $data['anchorId'])
                ->where('day', $day)
                ->count();
            if ($isExist) {
                return false;
            }
            $yesterday = datetime('-1 day', 'Y-m-d 00:00:00');
            $today = datetime(time(), 'Y-m-d 00:00:00');
            // 统计口径：下级只算普通用户（type=1）
            $regNum = Db::name('invite')->alias('i')
                ->join('user u', 'u.id = i.sub_user_id AND u.type = 1')
                ->whereIn('i.sub_user_id', $data['userIds'])
                ->whereBetweenTime('i.create_time', $yesterday, $today)
                ->count();
            $recovery_amount = Db::name('user_bag')->alias('ub')
                ->join('user u', 'u.id = ub.user_id AND u.type = 1')
                ->whereIn('ub.user_id', $data['userIds'])
                ->where('ub.take_delivery', 2)
                ->where('ub.is_sell', 0)
                ->whereBetweenTime('ub.retrieval_time', $yesterday, $today)
                ->sum('ub.goods_original_price');

            $recharge = Db::name('payx_order')->alias('p')
                ->join('user u', 'u.id = p.user_id AND u.type = 1')
                ->whereIn('p.user_id', $data['userIds'])
                ->where('p.status', 1)
                ->whereBetweenTime('p.paid_at', $yesterday, $today)
                ->field('p.user_id,p.amount')
                ->select()
                ->toArray();
            $rechargeTotal = 0;
            $rechargeTimes = count($recharge);
            $rechargeRen = 0;
            if (count($recharge)) {
                $rechargeTotal = array_sum(array_column($recharge, 'pay_amount'));
                $rechargeRen = count(array_unique(array_column($recharge, 'user_id')));
            }
            $exchange = Db::name('gift_card_log')->alias('log')
//            ->leftJoin('gift_card gc', 'log.gift_id=gc.id')
                ->join('user u', 'u.id = log.user_id AND u.type = 1')
                ->whereIn('log.user_id', $data['userIds'])
                ->where('log.exchange_amount', '>', 0)
                ->whereBetweenTime('update_time', $yesterday, $today)
                ->field('log.user_id,log.exchange_amount')
                ->select()
                ->toArray();
            $exchangeTotal = 0;
            $exchangeTimes = count($exchange);
            $exchangeRen = 0;
            if (count($exchange)) {
                $exchangeTotal = array_sum(array_column($exchange, 'exchange_amount'));
                $exchangeRen = count(array_unique(array_column($exchange, 'user_id')));
            }
            $insertData = [
                'anchor_id'       => $data['anchorId'],
                'day'             => $day,
                'recharge_amount' => round($rechargeTotal, 2),
                'recharge_times'  => $rechargeTimes,
                'recharge_ren'    => $rechargeRen,
                'recovery_amount' => round($recovery_amount, 2),
                'reg_num'         => $regNum,
                'exchange_amount' => round($exchangeTotal, 2),
                'exchange_times'  => $exchangeTimes,
                'exchange_ren'    => $exchangeRen,
            ];
            Db::name('anchor_statistics')->insert($insertData);
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    public static function autoAnchorDayStatistics($data)
    {
        try {
            $day = datetime('-1 day', 'Y-m-d');
            $isExist = Db::name('anchor_day_statistics')
                ->where('anchor_id', $data['anchor_id'])
                ->where('user_id', $data['user_id'])
                ->where('day', $day)
                ->count();
            if ($isExist > 0) {
                return false;
            }
            $yesterday = datetime('-1 day', 'Y-m-d 00:00:00');
            $today = datetime(time(), 'Y-m-d 00:00:00');
            // 统计口径：下级日报只算普通用户（type=1）
            if (!Db::name('user')->where('id', (int)$data['user_id'])->where('type', 1)->value('id')) {
                return false;
            }
            $recovery_amount = Db::name('user_bag')
                ->where('user_id', $data['user_id'])
                ->where('take_delivery', 2)
                ->where('is_sell', 0)
                ->whereBetweenTime('retrieval_time', $yesterday, $today)
                ->sum('goods_original_price');

            $recharge = Db::name('payx_order')
                ->where('user_id', $data['user_id'])
                ->where('status', 1)
                ->whereBetweenTime('paid_at', $yesterday, $today)
                ->column('amount');
            $rechargeTotal = 0;
            $rechargeTimes = count($recharge);
            if (count($recharge)) {
                $rechargeTotal = array_sum($recharge);
            }
            $exchange = Db::name('gift_card_log')->alias('log')
                ->where('log.user_id', $data['user_id'])
                ->where('log.exchange_amount', '>', 0)
                ->whereBetweenTime('log.update_time', $yesterday, $today)
                ->column('log.exchange_amount');
            $exchangeTotal = 0;
            $exchangeTimes = count($exchange);
            if (count($exchange)) {
                $exchangeTotal = array_sum($exchange);
            }

            $insertData = [
                'anchor_id'       => $data['anchor_id'],
                'user_id'         => $data['user_id'],
                'day'             => $day,
                'recharge_amount' => round($rechargeTotal, 2),
                'recharge_times'  => $rechargeTimes,
                'recovery_amount' => round($recovery_amount, 2),
                'exchange_amount' => round($exchangeTotal, 2),
                'exchange_times'  => $exchangeTimes,
            ];
            Db::name('anchor_day_statistics')->insert($insertData);
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }
}
