<?php

namespace app\common\model\box;

use support\Db;
use think\Model;

/**
 * BoxDraft
 * 盒子-草稿
 * Class BoxDraft
 * @package app\common\model\box
 */
class BoxDraft extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
}
