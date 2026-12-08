<?php

/**
 * Note: 用户常量
 * Created by: PhpStorm
 * User: ken
 * Date: 2023/9/28
 * Time: 11:10
 * Description:
 */

namespace app\Constant;

class UserConstant
{
    const STATUS_LOGOFF = -1;
    const STATUS_NORMAL = 1;
    const STATUS_DISABLE = 0;
    public static array $userStatusArr = [
        self::STATUS_LOGOFF => '注销',
        self::STATUS_NORMAL => '正常',
        self::STATUS_DISABLE => '禁用',
    ];
}
