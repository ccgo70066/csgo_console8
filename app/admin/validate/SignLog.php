<?php

namespace app\admin\validate;

use think\Validate;
/**
  * <!---->
  * SignLog 验证器
  * Class SignLog
  * @package app\admin\validate
  */
class SignLog extends Validate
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
