<?php

declare(strict_types=1);

namespace app\common\model\user;

use think\Model;
use think\facade\Db;

/**
 * @mixin \think\Model
 */
class UserBusinessLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';

    /**
     * @param int    $userId           用户名
     * @param int    $cate             类型:1=增加,0=减少
     * @param string $originAmount     原始Ⓖ币
     * @param string $originMallAmount 原始Ⓖ币
     * @param string $changeAmount     改变金额
     * @param string $changeMallAmount 原始Ⓖ币
     * @param int    $from             来源
     * @param string $comment          备注
     * @param int    $relevance_id     关联ID
     */
    public static function add_logV2($userId, $cate, $originAmount, $changeAmount, $from = 0, $comment = '', $relevance_id = 0)
    {
        $i = $cate == 1 ? 1 : -1;
        return Db::name('user_business_log_v2')->insert([
            'user_id'       => $userId,
            'origin_amount' => $originAmount,
            'change_amount' => $changeAmount,
            'amount'        => floatval($originAmount) + ((floatval($changeAmount) * $i)),
            'comment'       => $comment,
            'from'          => $from,
            'cate'          => $cate,
            'relevance_id'  => $relevance_id,
        ]);
    }

    /**
     * @param int    $userId     用户ID
     * @param string $type       数值类型:integral,amount,coin
     * @param int    $cate       变化类型:1=增加,0=减少
     * @param double $before     原始数值
     * @param double $after      结果数值
     * @param double $num        变化值
     * @param int    $from       来源; 10=充值，11=分成，12=回收，13=签到，14=上分，15=注册 ,
     *                           16=Vip赠送，17=红包，18=邀请，20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，
     *                           25=下分,26=任务奖励
     * @param string $comment    备注
     * @param string $comment_en 英文
     */
    public static function add_log($userId, $type, $cate, $before, $after, $num, $from = 0, $comment = '', $comment_en = '', $mall_amount = 0, $totalAmount = [], $relevance_id = 0, $is_wallte_type = true)
    {
        $wallet_type = ['amount' => 1, 'mall_amount' => 2, 'coin' => 3, 'dollar' => 4][$type];
        $businessId = self::insertGetId([
            'user_id'       => $userId,
            'cate'          => $cate,
            'origin_amount' => $before,
            'amount'        => $after,
            'num'           => $num,
            'comment'       => $comment,
            'comment_en'    => $comment_en,
            'from'          => $from,
            'admin_id'      => PHP_SAPI !== 'cli' ? (session('AdminLogin.id') ?? 0) : 0,
            'relevance_id'  => $relevance_id,
        ]);

        //添加用户消费记录-明细表
        UserBusinessMallLog::addLog($userId, $businessId, $cate, $before, $after, $num, $from, $wallet_type, $comment, '', $mall_amount, $totalAmount, $relevance_id, $is_wallte_type);
    }

    /**
     * @param int    $userId     用户ID
     * @param string $type       数值类型:integral,amount,coin
     * @param int    $cate       变化类型:1=增加,0=减少
     * @param double $before     原始数值
     * @param double $after      结果数值
     * @param double $num        变化值
     * @param int    $from       来源; 10=充值，11=分成，12=回收，13=签到，14=上分，15=注册 ,
     *                           16=Vip赠送，17=红包，18=邀请，20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，
     *                           25=下分,26=任务奖励
     * @param string $comment    备注
     * @param string $comment_en 英文
     */
    public static function add_logRoll($userId, $type, $cate, $before, $after, $num, $from = 0, $comment = '', $comment_en = '', $mall_amount = 0, $totalAmount = [], $relevance_id = 0, $is_wallte_type)
    {
        $wallet_type = ['amount' => 1, 'mall_amount' => 2, 'coin' => 3, 'dollar' => 4][$type];

        $businessId = self::insertGetId([
            'user_id'       => $userId,
            'cate'          => $cate,
            'origin_amount' => $before,
            'amount'        => $after,
            'num'           => $num,
            'comment'       => $comment,
            'comment_en'    => $comment_en,
            'from'          => $from,

            'relevance_id' => $relevance_id,
        ]);

        //添加用户消费记录-明细表
        UserBusinessMallLog::addLogRoll($userId, $businessId, $cate, $before, $after, $num, $from, $wallet_type, $comment, '', $mall_amount, $totalAmount, $relevance_id, $is_wallte_type);
    }

    // 定义user关联
    public function user()
    {
        return $this->hasOne(User::Class, 'id', 'user_id')->bind(['nickname', 'uid']);
    }
}
