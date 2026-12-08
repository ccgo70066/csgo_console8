<?php

namespace app\common\validate\pay;

use think\Validate;

/**
  * <!---->
  * PayCompany 验证器
  * Class PayCompany
  * @package app\common\validate\pay
  */
class PayCompany extends Validate
{
    /**
     * 验证规则
     */
    protected $rule = [
    ];

    
    /**
     * 提示消息
     */
    protected $message = [
    ];


    /**
     * 验证场景
     */
    protected $scene = [
        'add'  => [],
        'edit' => [],
    ];
    
}
