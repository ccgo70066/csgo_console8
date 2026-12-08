<?php

namespace app\common\model;

use think\Model;

/**
 * Rpc日志
 */
class RpcLog extends Model
{

    public $connection = 'mongo';

    public function getFields()
    {
    }
}
