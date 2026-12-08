<?php

namespace app\common\model\payx;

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
class PayxOrder extends Model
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

    /**
     * 充值类型（is_reorder）
     * 0=正常（用户下单）,1=补单（后台替未回调订单补账）,2=后台充值（后台直接为用户加余额）
     * @return array
     */
    public static function typeMaps()
    {
        $maps = [
            0 => '正常',
            1 => '补单',
            2 => '后台充值',
        ];
        return $maps;
    }


    // 定义aa_user关联
    public function business()
    {
        return $this->belongsTo(UserBusiness::Class, 'user_id', 'id');
    }

    public function payitem()
    {
        return $this->belongsTo(PayItem::Class, 'item_id', 'id');
    }

    public function paycard()
    {
        return $this->belongsTo(PayCard::Class, 'card_id', 'id');
    }

    public function paychannel()
    {
        return $this->belongsTo(PayChannel::Class, 'channel_id', 'id');
    }
}
