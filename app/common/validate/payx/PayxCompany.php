<?php

namespace app\common\validate\payx;

use think\Validate;

/**
  * <!---->
  * PayxCompany 验证器
  * Class PayxCompany
  * @package app\common\validate\payx
  */
class PayxCompany extends Validate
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
