<?php

namespace app\admin\model;

use think\Model;


/**
 * Activity
 * <!---->
 * 活动
 * Class Billboard
 * @package app\admin\model
 */
class Activity extends Model
{

    

    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    public function getPositionMap()
    {
        return [
            '1' => '列表展示',
            '2' => '首页弹窗',
        ];
    }

    

}