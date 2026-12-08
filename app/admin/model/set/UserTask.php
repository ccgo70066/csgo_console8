<?php

namespace app\admin\model\set;

use think\Model;


/**
 * UserTask
 * Class CountryLang
 * @package app\admin\model\set
 */
class UserTask extends Model
{


    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 获取状态信息
     */
    public static function getStatusList()
    {
        $maps = [
            0 => ['title' => '启用', 'value' => '1', 'checked' => false],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => true],
        ];
        return $maps;
    }

    public static function getModuleMap()
    {
        return [
             '1' => '开箱',
             '2' => '充值+兑换',
             '3' => '对战',
        ];
    }
}