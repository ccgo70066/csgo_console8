<?php

declare(strict_types=1);

namespace app\common\model\anchor;

use think\Model;

/**
 * @mixin \think\Model
 */
class AnchorStatistics extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

}
