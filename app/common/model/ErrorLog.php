<?php

namespace app\common\model;

use think\Model;

/**
 * 错误日志
 */
class ErrorLog extends Model
{

    public $connection = 'mongo';


    public function getFields()
    {

    }
}
