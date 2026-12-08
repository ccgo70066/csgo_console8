<?php

declare(strict_types=1);

namespace app\common\model\user;

use think\Model;

/**
 * @mixin \think\Model
 */
class UserBag extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

}
