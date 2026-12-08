<?php

namespace app\common\model\user;

use app\api\service\RechargeLevelService;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\OrderConst;
use app\common\ConstDefined\UserBusinessConst;
use app\common\exception\ApiException;
use app\common\library\Message;
use app\common\service\BaseService;
use app\common\service\InviteService;
use app\common\service\TaskService;
use Exception;
use GatewayClient\Gateway;
use support\exception\BusinessException;
use support\Log;
use think\facade\Db;
use think\Model;

/**
 * user_business
 * <!---->
 * business
 * Class UserBusiness
 * @package app\common\model\user
 */
class UserBusiness extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 检查用户的余额是否够支付
     * @param $user_id
     * @param $amount
     * @return bool  true=够钱,false=不够钱
     * @throws
     */
    public static function check_balance($user_id, $amount): bool
    {
        $user = self::field('amount')->find($user_id);
        if (!$user) {
            return false;
        }
        if ($user['amount'] <= 0 || $user['amount'] < $amount) {
            return false;
        }
        return true;
    }

    /**
     * 用户数值变更
     * @param int    $user_id
     * @param string $type              数值类型
     * @param double $amount            数值大小
     * @param int    $flow              流水:1=增长,0=减少
     * @param int    $from              来源来源：
     *                                  10=充值，11=邀请，12=回收，13=签到，14=上分，15=注册红包 ,16=Vip赠送，17=红包，19=首充赠送,
     *                                  20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，25=下分，26=任务奖励
     * @param string $note              备注
     * @param string $note_en           英文备注
     * @param bool   $logFlag           是否添加日志
     * @param bool   $GroupPayment      是否开启组合支付
     * @param bool   $relevance_id      关联id
     * @param bool   $start_transaction 是否开启事务
     * @return float
     * @throws Exception
     */
    public static function change(
        $user_id,
        $type,
        $amount,
        $flow = 0,
        $from = 0,
        $note = '',
        $note_en = '',
        $logFlag = true,
        $GroupPayment = false,
        $relevance_id = 0,
        $start_transaction = true
    ) {
        if (!in_array($type, [UserBusinessConst::TYPE_AMOUNT, UserBusinessConst::TYPE_MALL_AMOUNT])) {
            throw new Exception('参数错误');
        }
        $mall_amount = 0;
        $is_wallte_type = true;
        $beforeGroupPayment = [];

        try {
            if ($start_transaction) {
                self::startTrans();
//                $beforeGroupPayment = self::lock(!$flow)->where('id', $user_id)->field('mall_amount,amount,create_time')->find() ?: 0;
            }
            $beforeGroupPayment = self::lock(!$flow)->where('id', $user_id)->field('mall_amount,amount,create_time')->find() ?: 0;
            if (empty($beforeGroupPayment)) {
                throw new Exception('操作失败 CODE:' . __LINE__);
            }
            if ($beforeGroupPayment['amount'] == 0 && $flow == 0) {
                $is_wallte_type = false;
            }
            $userTotalAmount = $beforeGroupPayment['amount'] + $beforeGroupPayment['mall_amount'];
            if ($GroupPayment) {
                if ($userTotalAmount < $amount) {
                    throw new BusinessException(__('Insufficient balance'), 401);
                }
                if ($beforeGroupPayment['amount'] < $amount) {
                    $mall_amount = bcsub($amount, $beforeGroupPayment['amount'], 2);
                }
                $before = $beforeGroupPayment['amount'];
            } else {
                $before = $userTotalAmount;
            }
            $symbol = $flow == 1 ? 1 : -1;
            $after = $userTotalAmount + $amount * $symbol;
            if ($after < 0) {
                throw new BusinessException(__('Insufficient balance'), 401);
            }
            if ($from == UserBusinessConst::FROM_RECHARGE) {
                self::where(['id' => $user_id])->inc($type, $amount * $symbol)->update();
            } else {
                if ($mall_amount != 0) {
                    $before = $before * $symbol;
                    $mall_amount = $mall_amount * $symbol;
                    $updateRows = UserBusiness::where(['id' => $user_id])->when(
                        $flow === 0,
                        function ($query) use ($type, $mall_amount) {
                            // 扣除操作,判断
                            $query->where('mall_amount', '>=', abs($mall_amount));
                        }
                    )->inc('amount', $before)->inc('mall_amount', $mall_amount)->update();
                } else {
                    $opAmount = $amount * $symbol;
                    $updateRows = UserBusiness::where(['id' => $user_id])->when(
                        $flow === 0,
                        function ($query) use ($type, $opAmount) {
                            // 扣除操作,判断
                            $query->where($type, '>=', abs($opAmount));
                        }
                    )->inc($type, $opAmount)->update();
                }

                if ($updateRows === 0 && !Db::name('user')->where('id', $user_id)->find()) {
                    throw new BusinessException(__('Insufficient balance'));
                }
                //写入任务奖励统计
                if ($from == 11 || $from == 13 || $from == 26) {
                    self::where(['id' => $user_id])
                        ->inc('give_amount', $amount)
                        ->inc('total_amount', $amount)
                        ->update();
                } elseif ($from == 12) {
                    //回收
                    self::where(['id' => $user_id])
                        ->inc('total_amount', $amount)
                        ->update();
                }
            }
            if ($start_transaction) {
                self::commit();
            }
            debugLog('userbusiness', $user_id, '金额变动', ['curr_amount' => $beforeGroupPayment['amount'], 'curr_mall_amount' => $beforeGroupPayment['mall_amount'], 'amount' => $amount, 'flow' => $flow, 'from' => $from]);
            $logFlag && UserBusinessLog::add_log($user_id, $type, $flow, $userTotalAmount, $after, $amount * $symbol, $from, $note, $note_en, $mall_amount, $beforeGroupPayment, $relevance_id, $is_wallte_type);
        } catch (\Throwable $exception) {
            if ($start_transaction) {
                self::rollback();
            }
            error_log_out($exception);
            throw $exception;
        }
        return $after;
    }

    /**
     * 用户数值减少
     * @param int    $user_id
     * @param string $type              数值类型
     * @param double $amount            数值大小
     * @param int    $from              来源来源：
     *                                  10=充值，11=邀请，12=回收，13=签到，14=上分，15=注册红包 ,16=Vip赠送，17=红包，19=首充赠送,
     *                                  20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，25=下分，26=任务奖励
     * @param bool   $GroupPayment      是否开启组合支付
     * @param string $note              备注
     * @param bool   $relevance_id      关联id
     * @param bool   $start_transaction 是否开启事务
     * @return float
     * @throws Exception
     */
    public static function decr(
        $user_id,
        $type,
        $amount,
        $from = 0,
        $GroupPayment = false,
        $note = '',
        $relevance_id = 0,
        $start_transaction = false
    ): float {
        if (!in_array($type, [UserBusinessConst::TYPE_AMOUNT, UserBusinessConst::TYPE_MALL_AMOUNT])) {
            throw new Exception('参数错误');
        }
        if ($amount < 0) {
            throw new Exception('参数错误');
        }
        try {
            if ($start_transaction) {
                self::startTrans();
            }
            $userBusiness = self::lock(true)->where('id', $user_id)->field('mall_amount,amount,create_time')->find() ?: 0;
            if (empty($userBusiness)) {
                throw new Exception('操作失败 CODE:' . __LINE__);
            }
            if ($GroupPayment) {
                $userAmount = bcadd($userBusiness['amount'], $userBusiness['mall_amount'], 2);
                $changeUserMallAmount = $userBusiness['mall_amount'] >= $amount ? $amount : $userBusiness['mall_amount'];
                $changeUserAmount = $userBusiness['mall_amount'] >= $amount ? 0 : (bcsub($amount, $userBusiness['mall_amount'], 2));
            } else {
                $userAmount = $userBusiness[$type];
                if ($type == UserBusinessConst::TYPE_AMOUNT) {
                    $changeUserMallAmount = 0;
                    $changeUserAmount = $amount;
                } elseif ($type == UserBusinessConst::TYPE_MALL_AMOUNT) {
                    $changeUserMallAmount = $amount;
                    $changeUserAmount = 0;
                }
            }
            if ($userAmount < $amount) {
                throw new BusinessException(__('Insufficient balance'), 401);
            }
            $updateRes = UserBusiness::where(['id' => $user_id])
                ->where('amount', '>=', $changeUserAmount)
                ->where('mall_amount', '>=', $changeUserMallAmount)
                ->dec('amount', $changeUserAmount)
                ->dec('mall_amount', $changeUserMallAmount)
                ->update();

            if ($updateRes === 0) {
                throw new BusinessException(__('Insufficient balance'));
            }
            UserBusinessLog::add_logV2($user_id, 0, $userBusiness['amount'], $changeUserAmount, $from, $note, $relevance_id);
            if ($start_transaction) {
                self::commit();
            }
        } catch (\Throwable $exception) {
            if ($start_transaction) {
                self::rollback();
            }
            error_log_out($exception);
            throw $exception;
        }
        return true;
    }

    /**
     * 用户数值增加
     * @param int    $user_id
     * @param string $type              数值类型
     * @param double $amount            数值大小
     * @param int    $from              来源来源：
     *                                  10=充值，11=邀请，12=回收，13=签到，14=上分，15=注册红包 ,16=Vip赠送，17=红包，19=首充赠送,
     *                                  20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，25=下分，26=任务奖励
     * @param bool   $GroupPayment      是否开启组合支付
     * @param string $note              备注
     * @param bool   $relevance_id      关联id
     * @param bool   $start_transaction 是否开启事务
     * @return float
     * @throws Exception
     */
    public static function incr(
        $user_id,
        $type,
        $amount,
        $from = 0,
        $GroupPayment = false,
        $note = '',
        $relevance_id = 0,
        $start_transaction = false
    ): float {
        if (!in_array($type, [UserBusinessConst::TYPE_AMOUNT, UserBusinessConst::TYPE_MALL_AMOUNT])) {
            throw new Exception('参数错误');
        }
        if ($amount < 0) {
            throw new Exception('参数错误');
        }
        try {
            if ($start_transaction) {
                self::startTrans();
            }
            $userBusiness = self::where('id', $user_id)->field('mall_amount,amount,create_time')->find();
            if (empty($userBusiness)) {
                throw new Exception('操作失败 CODE:' . __LINE__);
            }
            $changeUserAmount = $type == UserBusinessConst::TYPE_AMOUNT ? $amount : 0;
            $changeUserMallAmount = $type == UserBusinessConst::TYPE_MALL_AMOUNT ? $amount : 0;
            $updateRes = UserBusiness::where(['id' => $user_id])
                ->inc('amount', $changeUserAmount)
                ->inc('mall_amount', $changeUserMallAmount)
                ->update();
            UserBusinessLog::add_logV2($user_id, 1, $userBusiness['amount'], $changeUserAmount, $from, $note, $relevance_id);
            if ($start_transaction) {
                self::commit();
            }
        } catch (\Throwable $exception) {
            if ($start_transaction) {
                self::rollback();
            }
            error_log_out($exception);
            throw $exception;
        }
        return true;
    }


    /**
     * 重算并覆盖背包金额
     * 口径与前台背包一致：未分解(is_sell=0)、且不在提取流程中(take_delivery=0待取回/3取回失败已退回)的饰品 goods_price 合计
     * 申请提取时已按提取金额扣减，取回被拒/订单取消饰品退回背包后重算归还，同时修正历史增量漂移
     * @param int $user_id
     * @return void
     */
    public static function refreshBagAmount($user_id)
    {
        $bagAmount = Db::name('user_bag')
            ->where('user_id', $user_id)
            ->whereIn('take_delivery', [0, 3])
            ->where('is_sell', 0)
            ->sum('goods_price');
        self::where('id', $user_id)->update(['bag_amount' => $bagAmount ?: 0]);
    }

    /**
     * 用户数值变更
     * @param int    $user_id
     * @param string $type    数值类型
     * @param double $amount  数值大小
     * @param int    $flow    流水:1=增长,0=减少
     * @param int    $from    来源来源：
     *                        10=充值，11=邀请，12=回收，13=签到，14=上分，15=注册红包 ,16=Vip赠送，17=红包，19=首充赠送,
     *                        20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，25=下分
     * @param string $note    备注
     * @param string $note_en 英文备注
     * @return array
     * @throws null
     */
    public static function changeRoll(
        $user_id,
        $type,
        $amount,
        $flow = 0,
        $from = 0,
        $note = '',
        $note_en = '',
        $logFlag = true,
        $GroupPayment = false,
        $relevance_id = 0

    ) {
        if (!in_array($type, ['amount', 'mall_amount', 'coin', 'dollar'])) {
            throw new Exception(__('error type'));
        }
        $mall_amount = 0;
        $is_wallte_type = true;
        $beforeGroupPayment = [];
        self::startTrans();

        try {
            $beforeGroupPayment = self::lock(!$flow)->where('id', $user_id)->field('mall_amount,amount')->find() ?: 0;
            if ($beforeGroupPayment['amount'] == 0 && $flow == 0) {
                $is_wallte_type = false;
            }
            $userTotalAmount = $beforeGroupPayment['amount'] + $beforeGroupPayment['mall_amount'];
            if ($GroupPayment) {
                if ($userTotalAmount < $amount) {
                    throw new BusinessException(__('余额不足'), 401);
                }

                if ($beforeGroupPayment['amount'] < $amount) {
                    $mall_amount = bcsub((string)$amount, (string)$beforeGroupPayment['amount'], 2);
                }
                $before = $beforeGroupPayment['amount'];
            } else {
                $before = $beforeGroupPayment[$type];
            }


            $symbol = $flow == 1 ? 1 : -1;
            $after = $userTotalAmount + $amount * $symbol;
            if ($after < 0) {
                throw new BusinessException(__('余额不足'), 401);
            }
            if ($from == 10) {
                self::where(['id' => $user_id])->inc($type, $amount * $symbol)->update();
            } else {
                if ($mall_amount != 0) {
                    $before = $before * $symbol;
                    $mall_amount = $mall_amount * $symbol;

                    $updateRows = UserBusiness::where(['id' => $user_id])->when(
                        $flow === 0,
                        function ($query) use ($type, $mall_amount) {
                            // 扣除操作,判断
                            $query->where('mall_amount', '>=', abs($mall_amount));
                        }
                    )->inc('amount', $before)->inc('mall_amount', $mall_amount)->update();
                } else {
                    $opAmount = $amount * $symbol;
                    $updateRows = UserBusiness::where(['id' => $user_id])->when(
                        $flow === 0,
                        function ($query) use ($type, $opAmount) {
                            // 扣除操作,判断
                            $query->where($type, '>=', abs($opAmount));
                        }
                    )->inc($type, $opAmount)->update();
                }

                if ($updateRows === 0 && !Db::name('user')->where('id', $user_id)->find()) {
                    throw new \Exception(__('余额不足'));
                }
                //写入奖励统计(邀请、赠送)
                if ($from == 11 || $from == 14) {
                    self::where(['id' => $user_id])
                        ->inc('give_amount', $amount)
                        ->inc('total_amount', $amount)
                        ->update();
                }
                //写入惩罚统计
                if ($from == 25) {
                    self::where(['id' => $user_id])->inc('punish_amount', $amount)->update();
                }
            }
            self::commit();

            $logFlag && UserBusinessLog::add_logRoll($user_id, $type, $flow, $userTotalAmount, $after, $amount * $symbol, $from, $note, $note_en, $mall_amount, $beforeGroupPayment, $relevance_id, $is_wallte_type);
        } catch (Exception $exception) {
            self::rollback();
            if ($exception->getCode() == 401) {
                throw $exception;
            }
            error_log_out($exception);
            return [false, false];
        }
        return $after;
    }

    /**
     * 订单成功回调后续
     * @param      $order_no
     * @param null $trade_no
     * @param bool $callback 是否回调
     * @return bool
     * @throws
     */
    public static function orderSuccess($order_no, $trade_no = null, bool $callback = true)
    {
        $order = Db::name('payx_order')->where('order_no', $order_no)->where('status', '>', 1)->find();
        if (!$order || $order['status'] == 1) {
            return false;
        }

        $data = ['status' => OrderConst::PAY_STATUS_SUCCESS,];
        $trade_no && $data['trade_no'] = $trade_no;
        $callback && $data['paid_at'] = datetime();
        $update_success = Db::name('payx_order')->where('id', $order['id'])->where('status', '>', OrderConst::PAY_STATUS_SUCCESS)->update($data);
        if (!$update_success) {
            return false;
        }
        $vip_server = new \app\common\service\RechargeLevelService();

        Db::startTrans();
        try {
            $business = Db::name('user_business')->lock(true)->where('id', $order['user_id'])->find();
            $amount = $order['amount'];
            $originAmount = $business['amount'];
            $getLevelItem = $vip_server->getNextVip($business['vip_level']);
            $giveAmount = 0;
            if (!empty($getLevelItem)) {
                $giveAmount = (float)substr(sprintf('%.3f', self::ratio($business['vip_level']) * $amount), 0, -1);
            }
            $firstAmount = self::getFirstAmount($business, $order);
            $extraAmount = self::getPromoCodeAmount($business, $order);
            $usdtReward = self::getUsdtReward($business, $order);
            $totalGive = $giveAmount + $firstAmount + $extraAmount + $usdtReward;
            $changeAmount = $amount + $totalGive;
            $business['amount'] += $changeAmount;
            $business['total_recharge'] += $amount;
            $business['total_amount'] += $changeAmount;
            $business['give_amount'] += $giveAmount;
            $business['recharge_times'] += 1;
            $business['level_score'] += $amount;
            $business['last_recharge_time'] = datetime();
            $update = [
                'amount'             => $business['amount'],
                'total_recharge'     => $business['total_recharge'],
                'total_amount'       => $business['total_amount'],
                'give_amount'        => $business['give_amount'],
                'recharge_times'     => $business['recharge_times'],
                'last_recharge_time' => $business['last_recharge_time'],
                'level_score'        => $business['level_score'],
            ];
            Db::name('user_business')->where('id', $order['user_id'])->update($update);

            UserBusinessLog::add_logV2($order['user_id'], 1, $originAmount, $amount, UserBusinessConst::FROM_RECHARGE);
            $extraAmount > 0 && UserBusinessLog::add_logV2($order['user_id'], 1, $originAmount + $amount, $extraAmount, UserBusinessConst::FROM_RECHARGE_GIFT);
            $usdtReward > 0 && UserBusinessLog::add_logV2($order['user_id'], 1, $originAmount + $amount + $extraAmount, $usdtReward, UserBusinessConst::FROM_RECHARGE_USDT);
            Db::name('payx_order')->where('order_no', $order_no)->update(['extra_amount' => $totalGive]);
            Db::commit();

            $amount = floatval($amount);
            BaseService::sendNotice($order['user_id'], 'Deposit successful! Your %s Coins have been credited to your account!', [$amount]);
            gateway_init();
            Gateway::sendToUid($order['user_id'], Message::json(Message::CMD_RECHARGE_SUCCESS, [
                'order_no'     => $order_no,
                'order_amount' => CommonConst::priceArr($amount + $totalGive),
                'amount'       => CommonConst::priceArr($business['amount']),
                'order_status' => 1,
            ]));

            if (!empty($getLevelItem)) {
                self::rechargeLevelGrow($business);
            }
            UserBusiness::check_recharge_free_box($order['user_id']);
//            TaskService::process_task($order['user_id'], 2, $amount);
        } catch (\Throwable $exception) {
            Db::rollback();
            error_log_out($exception);
            return true;
        }
        try {
            $user = Db::name('user')->where('id', $order['user_id'])->field('id,channel_code,join_time,agent_id')->find();
            if ($user && $user['channel_code'] && $user['id'] != $user['agent_id']) {
                mq_sync_publish(
                    \process\workbunny\rabbitmq\SendToPromotion::instance(),
                    json_encode([
                        'queue' => 'promotion_recharge_settle',
                        'param' => [
                            'channel_code' => $user['channel_code'],
                            'agent_id'     => $user['agent_id'],
                            'date'         => date('Y-m-d'),
                            'amount'       => floatval($order['amount']),
                        ]
                    ]),
                    ['user_id' => 0, 'action' => 'stats']
                );
                // 今日注册今日充值
                if (date('Y-m-d', strtotime($user['join_time'])) == date('Y-m-d') && !cache('?recharge_flag:today:' . $user['id'])) {
                    cache('recharge_flag:today:' . $user['id'], 1, strtotime('tomorrow') - time());
                    mq_sync_publish(
                        \process\workbunny\rabbitmq\SendToPromotion::instance(),
                        json_encode([
                            'queue' => 'stats_operation_accumulate',
                            'param' => [
                                'channel_code' => $user['channel_code'],
                                'agent_id'     => $user['agent_id'],
                                'date'         => date('Y-m-d'),
                                'paid'         => 1,
                            ]
                        ]),
                        ['user_id' => 0, 'action' => 'stats']
                    );
                }
            }


            mq_sync_publish(
                \process\workbunny\rabbitmq\InviteBuilderDelayed::instance(),
                json_encode($order),
                $order,
                ['x-delay' => 1000]
            );
        } catch (\Throwable $exception) {
            error_log_out($exception);
            return false;
        }
        return true;
    }

    /**
     * 获取赠送比率
     * @param $level
     * @return int|mixed
     */
    public static function ratio($level)
    {
        $value = Db::name('recharge_level')->where('level', $level)
            ->cache('recharge_level:ratio:' . $level, 20 * 60, 'recharge')
            ->value('give_ratio');
        return $value ?? 0;
    }

    /**
     * vip升级检测
     * @param $business
     * @return void
     * @throws
     */
    public static function rechargeLevelGrow($business)
    {
        $level = Db::name('recharge_level')->where('accumulate_num', '<=', $business['total_recharge'])
            ->order('accumulate_num', 'desc')->find();
        if ($level && $business['vip_level'] < $level['level']) {
            db('user_business')->where('id', $business['id'])->update(['vip_level' => $level['level']]);
        }
    }


    /**
     * 获取首充额外赠送金额
     * @param $business
     * @param $order
     * @return int|mixed
     */
    public static function getFirstAmount($business, $order)
    {
        return 0;
        if ($business['total_recharge'] > 0) {
            return 0;
        }
        return Db::name('pay_item')->alias('i')->leftJoin('pay_card c', 'i.card_id=c.id')
            ->where('i.id', $order['item_id'])
            ->value('c . first_amount') ?: 0;
    }

    /**
     * 获取充值额外赠送金额
     * @param $business
     * @param $order
     * @return int|mixed
     */
    public static function getExtraAmount($business, $order)
    {
        return Db::name('pay_item')->alias('i')->leftJoin('pay_card c', 'i.card_id=c.id')
            ->where('i.id', $order['item_id'])
            ->value('c.extra_amount') ?: 0;
    }


    /**
     * @param $user_id
     * @param $type         int  类型:1=新手,2=充值
     * @param $count
     */
    public static function freebox($user_id, $type, $count)
    {
        debugLogMysql('UserBusiness::freebox', func_get_args());
        $box_id = get_site_config($type == 1 ? 'reg_free_box_id' : 'week_recharge_free_box_id');
        $expire_time = $type == 1 ? '9999-10-12 00:00:00' : datetime(strtotime('monday next week'));
        Db::name('box_free')->where(['user_id' => $user_id, 'box_id' => $box_id])->delete();
        $arr = [
            'user_id'     => $user_id,
            'box_id'      => $box_id,
            'count'       => $count,
            'expire_time' => $expire_time,
        ];
        Db::name('box_free')->insert($arr);
        debugLogMysql('UserBusiness::freebox', db()->getLastSql());
    }

    /**
     * 检查充值送免费箱
     * 每天充值成功一次, 达到3次送免费箱
     * @param $user_id
     */
    public static function check_recharge_free_box($user_id)
    {
        $count = 3;
        $week = date('w');
        //$week = date('w', strtotime('2026-10-10 18:17:07'));
        $week == 0 && $week = 7;
        if ($week < $count) {
            return;
        }
        $free = Db::name('box_free')->where(['user_id' => $user_id, 'box_id' => get_site_config('week_recharge_free_box_id')])->find();
        if ($free && $free['expire_time'] == datetime(strtotime('monday next week'))) {
            return;
        }
        $startTs = strtotime('monday this week') - 86400;
        $index = 0;
        for ($i = 1; $i <= $week; $i++) {
            $dayTs = $startTs + $i * 86400;
            $start = datetime($dayTs);
            $end = datetime($dayTs + 86400);
            $exist = Db::name('payx_order')->where(['user_id' => $user_id, 'status' => 1,])
                ->whereTime('created_at', '>=', $start)->whereTime('created_at', '<', $end)->count();
            $exist > 0 && $index++;
            if ($index >= $count) {
                UserBusiness::freebox($user_id, 2, 1);
                break;
            }
        }
    }

    public static function getPromoCodeAmount($business, $order)
    {
        $amount = 0;
        $code = strtoupper($order['promocode']);
        $promocode = Db::name('payx_promocode')->where('code', $code)->where('status', 1)->find();
        if ($promocode) {
            $used = Db::name('payx_order')->where(['user_id' => $order['user_id'], 'promocode' => $code, 'status' => 1])
                ->where('id', '<>', $order['id'])->count();
            if ($used == 0) {
                if ($promocode['type'] == 1) {
                    $amount = bcmul($order['amount'], $promocode['value'], 2);
                } else {
                    $amount = $promocode['value'];
                }
                if ($amount > 0) {
                    $promocode['use_count']++;
                    $promocode['total_amount'] += $amount;
                    Db::name('payx_promocode')->update($promocode);
                }
                if ($promocode['user_id'] > 0) {
                    $user = Db::name('user')->where('id', $order['user_id'])->field('parent_id,channel_code')->find();
                    if ($user['parent_id'] == 0) {
                        Db::name('user')->where('id', $order['user_id'])->update(['parent_id' => $promocode['user_id']]);
                        if (!$user['channel_code']) {
                            $pUser = Db::name('user')->where('id', $promocode['user_id'])->field('channel_code')->find();
                            if ($pUser['channel_code']) {
                                Db::name('user')->where('id', $order['user_id'])->update(['channel_code' => $pUser['channel_code']]);
                            }
                        }
                    }
                }
            }
        }
        return $amount;
    }

    public static function getPromoCodeAmountPreview($order_amount, $code, $user_id)
    {
        $amount = 0;
        $code = strtoupper($code);
        $promocode = Db::name('payx_promocode')->where('code', $code)->where('status', 1)->find();
        if ($promocode) {
            $used = Db::name('payx_order')->where(['user_id' => $user_id, 'promocode' => $code, 'status' => 1])->count();
            if ($used == 0) {
                if ($promocode['type'] == 1) {
                    $amount = bcmul($order_amount, $promocode['value'], 2);
                } else {
                    $amount = $promocode['value'];
                }
            }
        }
        return $amount;
    }

    /** 使用usdt充值赠送 5% */
    private static function getUsdtReward($business, $order)
    {
        $rate = 0.05;
        $amount = 0;
        $method = Db::name('payx_method')->where('id', $order['method_id'])->find();
        if ($method && $method['type'] == 2) {
            $amount = bcmul($order['amount'], $rate, 2);
        }

        return $amount;
    }

}
