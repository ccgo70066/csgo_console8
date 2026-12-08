<?php

namespace app\common\validate\payx;

use think\Validate;

/**
  * <!---->
  * PayxPromocode 验证器
  * Class PayxPromocode
  * @package app\common\validate\payx
  */
class PayxPromocode extends Validate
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
