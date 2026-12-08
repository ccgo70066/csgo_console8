<?php

namespace app\common\model\goods;

use app\common\model\user\User;
use app\common\model\user\UserBag;
use support\Db;
use think\Model;

/**
 * goods
 * 用户饰品取回
 * Class GoodsRecovery
 */
class GoodsRecovery extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    public function goods()
    {
        return $this->belongsTo(Goods::class, 'goods_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function userbag()
    {
        return $this->belongsTo(UserBag::class, 'bag_id', 'id');
    }

    /**
     * 获取状态信息
     * 状态:-1=审核失败、0=待审核、1=待发货 2=发货中 3=订单已完成 4=订单已取消
     */
    public static function getStatusMaps()
    {
        $maps = [
            0 => ['title' => '审核失败', 'value' => '-1'],
            1 => ['title' => '待审核', 'value' => '0'],
            2 => ['title' => '待发货', 'value' => '1'],
            3 => ['title' => '发货中', 'value' => '2'],
            4 => ['title' => '订单已完成', 'value' => '3'],
            5 => ['title' => '订单已取消', 'value' => '4'],
        ];
        return $maps;
    }
}
