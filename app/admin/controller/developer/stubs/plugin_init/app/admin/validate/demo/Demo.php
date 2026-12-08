<?php

namespace app\admin\validate\{name};

use think\Validate;
/**
 * {title} 验证器
 * <!--{pluginClass}-->
 */
class {pluginClass} extends Validate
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
