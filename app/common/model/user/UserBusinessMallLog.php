<?php

declare(strict_types=1);

namespace app\common\model\user;

use think\facade\Db;
use think\Model;
use function DI\string;

/**
 * @mixin \think\Model
 */
class UserBusinessMallLog extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';


    /**
     * @param int    $userId    用户ID
     * @param int $businessId   数值类型:integral,amount,coin
     * @param int    $cate      变化类型:1=增加,0=减少
     * @param double $before    原始数值
     * @param double $after     结果数值
     * @param double $num       变化值
     * @param int    $from      来源; 10=充值，11=分成，12=回收，13=签到，14=上分，15=注册 ,
     *                          16=Vip赠送，17=红包，18=邀请，20=开箱，21=追梦，22=对战，23=开ROLL房，24=兑换积分，
     *                          25=下分,26=任务奖励
     * @param int $wallet_type   钱包类型：1=充值余额、2=商城余额
     * @param string $comment    备注
     * @param string $comment_en 英文
     */
    public static function addLog($userId, $businessId, $cate, $before, $after, $num, $from = 0, $wallet_type = 1, $comment = '', $comment_en = '',$mall_amount,$totalMallAmount,$relevance_id,$is_wallte_type)
    {
        $data = [];
        if ($is_wallte_type){

            if (isset($totalMallAmount['amount'] )){
                $before = $totalMallAmount['amount'];
                $after = Db::name('user_business')->where('id',$userId)->value('amount');
                

                $num = bcsub((string)$after , (string)$before,2);
            }
            if ($wallet_type == 2){
                $before = $totalMallAmount['mall_amount'];
                $after = Db::name('user_business')->where('id',$userId)->value('mall_amount');
                $num = bcsub((string)$after , (string)$before,2);
            }



            $data[] = [
                'user_id'       => $userId,
                'user_business_id' => $businessId,
                'cate'          => $cate,
                'origin_amount' => $before,
                'amount'        => $after,
                'num'           => $num,
                'wallet_type'   => $wallet_type,
                'comment'       => $comment,
                'comment_en'    => $comment_en,
                'from'          => $from,
                'relevance_id' => $relevance_id,
            ];
        }

        if ($mall_amount != 0){
            $totalMallAmount = $totalMallAmount['mall_amount'];
            if ($mall_amount < 0){
                $amount = bcsub((string)$totalMallAmount , (string)abs($mall_amount),2);
            }
            $data[] = [
                'user_id'       => $userId,
                'user_business_id' => $businessId,
                'cate'          => $cate,
                'origin_amount' => $totalMallAmount,
                'amount'        => $amount,
                'num'           => bcsub((string)$amount , (string)$totalMallAmount,2),
                'wallet_type'   => 2,
                'comment'       => $comment,
                'comment_en'    => $comment_en,
                'from'          => $from,
                'relevance_id'  => $relevance_id,
            ];
        }

        self::insertAll($data);
    }


    // 定义user关联
    public function user()
    {
        return $this->hasOne(User::Class, 'id', 'user_id')->bind(['nickname','uid']);
    }
}
