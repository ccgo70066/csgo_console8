<?php

namespace app\admin\validate;

use think\Validate;
/**
  * <!---->
  * Sign 验证器
  * Class Sign
  * @package app\admin\validate
  */
class Sign extends Validate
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
