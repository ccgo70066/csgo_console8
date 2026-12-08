<?php

namespace app\common\model\user;

use app\common\ConstDefined\UserBusinessConst;
use app\common\exception\ApiException;
use support\Log;
use think\facade\Db;
use think\Model;

/**
 * user_commission 用户推广返佣表
 * 推广返佣先进入本表, 由用户手动提取到 user_business.amount
 * Class UserCommission
 * @package app\common\model\user
 */
class UserCommission extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    // 返佣日志类型
    const LOG_TYPE_REWARD = 1; // 返佣收入
    const LOG_TYPE_DRAW = 2;   // 返佣提取

    /**
     * 获取返佣账户行, 不存在则创建
     * @param int $user_id
     * @return array
     */
    public static function getOrCreate($user_id): array
    {
        $commission = Db::name('user_commission')->where('user_id', $user_id)->find();
        if (!$commission) {
            Db::name('user_commission')->insert(['user_id' => $user_id,]);
            $commission = Db::name('user_commission')->where('user_id', $user_id)->find();
        }
        return $commission;
    }

    public static function getAgentInfo($user_id)
    {
        $agent = Db::connect('csgo_stats')->name('promotion_agent')->where('id', $user_id)->find();

        return [
            'amount'       => $agent['balance'],
            'total_amount' => $agent['total_amount'],
            'draw_amount'  => $agent['total_amount'] - $agent['balance'],
        ];
    }


    /**
     * 返佣入账(下级充值产生返佣)
     * @param int    $user_id     上级用户ID(返佣归属)
     * @param float  $amount      返佣金额
     * @param int    $sub_user_id 下级用户ID
     * @param string $order_no    关联订单号
     * @param string $comment     备注
     * @return void
     * @throws
     */
    public static function addReward($user_id, $amount, $sub_user_id, $order_no = '', $comment = '邀请充值返佣')
    {
        if ($amount <= 0) {
            return;
        }
        Db::startTrans();
        try {
            self::getOrCreate($user_id);
            $commission = Db::name('user_commission')->where('user_id', $user_id)->lock(true)->find();
            Db::name('user_commission')->where('user_id', $user_id)
                ->inc('amount', $amount)
                ->inc('total_amount', $amount)
                ->update();
            self::addLog(
                $user_id,
                $sub_user_id,
                self::LOG_TYPE_REWARD,
                $amount,
                $commission['amount'],
                bcadd((string)$commission['amount'], (string)$amount, 2),
                $order_no,
                $comment
            );
            Db::commit();
        } catch (\Throwable $exception) {
            Db::rollback();
            Log::error('user_commission addReward failed: user_id=' . $user_id . ' amount=' . $amount . ' msg=' . $exception->getMessage());
            throw $exception;
        }
    }

    /**
     * 返佣提取到余额(user_business.amount)
     * @param int   $user_id 用户ID
     * @param float $amount  提取金额
     * @return float 实际提取金额
     * @throws
     */
    public static function draw($user_id, $amount): float
    {
        if ($amount <= 0) {
            throw new ApiException(__('param_error'));
        }
        Db::startTrans();
        try {
            $commission = Db::name('user_commission')->where('user_id', $user_id)->lock(true)->find();
            if (!$commission || bccomp((string)$commission['amount'], (string)$amount, 2) < 0) {
                throw new ApiException(__('commission_insufficient'));
            }
            $updateRows = Db::name('user_commission')
                ->where('user_id', $user_id)
                ->where('amount', '>=', $amount)
                ->dec('amount', $amount)
                ->inc('draw_amount', $amount)
                ->update();
            if ($updateRows === 0) {
                throw new ApiException(__('commission_insufficient'));
            }
            self::addLog(
                $user_id,
                0,
                self::LOG_TYPE_DRAW,
                $amount,
                $commission['amount'],
                bcsub((string)$commission['amount'], (string)$amount, 2),
                '',
                '推广返佣提取'
            );
            // 提取到余额并写入流水日志
            UserBusiness::incr($user_id, UserBusinessConst::TYPE_AMOUNT, $amount, UserBusinessConst::FROM_INVITE, false, '推广返佣提取', 0, false);
            Db::commit();
        } catch (\Throwable $exception) {
            Db::rollback();
            Log::error('user_commission draw failed: user_id=' . $user_id . ' amount=' . $amount . ' msg=' . $exception->getMessage());
            throw $exception;
        }
        return $amount;
    }

    /**
     * 写入返佣日志
     * @param int    $user_id       上级用户ID
     * @param int    $sub_user_id   下级用户ID
     * @param int    $type          类型:1=返佣收入,2=返佣提取
     * @param float  $amount        变动金额
     * @param float  $before_amount 变动前可提取余额
     * @param float  $after_amount  变动后可提取余额
     * @param string $order_no      关联订单号
     * @param string $comment       备注
     * @return int
     */
    public static function addLog($user_id, $sub_user_id, $type, $amount, $before_amount, $after_amount, $order_no = '', $comment = ''): int
    {
        return Db::name('user_commission_log')->insertGetId([
            'user_id'       => $user_id,
            'sub_user_id'   => $sub_user_id,
            'type'          => $type,
            'amount'        => $amount,
            'before_amount' => $before_amount,
            'after_amount'  => $after_amount,
            'order_no'      => $order_no,
            'comment'       => $comment,
        ]);
    }

}
