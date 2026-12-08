<?php

namespace app\common\validate\pay;

use think\Validate;
/**
  * <!---->
  * PayChannel 验证器
  * Class PayChannel
  * @package app\common\validate\pay
  */
class PayChannel extends Validate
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
