<?php

namespace app\common\model\log;

use app\common\model\pay\PayCard;
use app\common\model\pay\PayChannel;
use app\common\model\pay\PayItem;
use app\common\model\user\UserBusiness;
use think\Model;

/**
 * user_recharge
 * 充值记录
 * Class UserRecharge
 * @package app\common\model\log
 */
class UserPayLog extends Model
{

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';


    public static function statusMaps()
    {
        $maps = [
            0 => '支付失败',
            1 => '支付成功',
            2 => '系统下单',
            3 => '系统下单',
            4 => '渠道下单',
            5 => '已退款',
        ];
        return $maps;
    }

    //
    //// 定义aa_user关联
    //public function business()
    //{
    //    return $this->belongsTo(UserBusiness::Class, 'user_id', 'id');
    //}
    //
    //public function payitem()
    //{
    //    return $this->belongsTo(PayItem::Class, 'item_id', 'id');
    //}
    //
    //public function paycard()
    //{
    //    return $this->belongsTo(PayCard::Class, 'card_id', 'id');
    //}
    //
    //public function paychannel()
    //{
    //    return $this->belongsTo(PayChannel::Class, 'channel_id', 'id');
    //}
}
