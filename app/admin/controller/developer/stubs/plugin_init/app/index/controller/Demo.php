<?php
declare (strict_types = 1);
// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于 WebMan 开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2099 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache2 
// +----------------------------------------------------------------------

namespace app\index\controller;

use app\HomeController;

/**
 * 首页控制器
 * <!--{pluginClass}-->
 * Class Index
 * @package app\index\controller
 */
class {pluginClass} extends HomeController
{	

    /**
     * 鉴权控制器
     */
    public $needLogin = false;
    
    
    /**
     * 非鉴权方法
     * @var array
     */
    public $noNeedAuth = ['index', 'home'];

    // 初始化函数
    public function initialize()
    {
        parent::initialize();
    }

    /**
     * 会员中心首页
     * @return \think\response\View
     */
    public function index(): \think\response\View
    {    
        return $this->view();
    }

}
