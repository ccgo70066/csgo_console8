<?php

namespace app\common\validate\payx;

use think\Validate;

/**
  * <!---->
  * PayxGiftcardItem 验证器
  * Class PayxGiftcardItem
  * @package app\common\validate\payx
  */
class PayxGiftcardItem extends Validate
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
