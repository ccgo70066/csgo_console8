<?php

namespace app\common\service;

use app\common\model\RechargeLevel as RechargeLevelModel;
use support\exception\BusinessException;
use think\facade\Db;

class RechargeLevelService
{

    public function getList()
    {
        return RechargeLevelModel::where('status', 1)->where('is_show', 1)->order('sort asc')
            ->field('name,level,accumulate_num,give_ratio,decr,icon')->select()->toArray();
    }

    public function getNoShowItem()
    {
        return RechargeLevelModel::where('status', 1)->where('is_show', 0)->order('sort asc')
            ->field('name,level,accumulate_num,give_ratio,adornment,icon')->find();
    }

    public function getNextVip($level)
    {
        $level += 1;
        return RechargeLevelModel::where('status', 1)->where('is_show', 1)-> where('level',$level) -> order('sort asc')
            ->field('name,level,accumulate_num,give_ratio,adornment,icon')->find();
    }

}
