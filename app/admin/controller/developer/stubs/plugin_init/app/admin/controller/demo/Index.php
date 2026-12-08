<?php
declare(strict_types = 1);

namespace app\admin\controller\{name};
use app\AdminController;

use Exception;

/**
 * {title}后台控制器
 * <!--{pluginClass}-->
 */
class Index extends AdminController {

    // 初始化函数
    public function initialize()
    {
        parent::initialize();
        /**
         * TODO...
         */
    }

    /**
     * 初始化后台首页
     * @return mixed
     * @throws Exception
     */
    public function index(): \think\response\View
    {
        echo '后台 {title} 控制器<br/>';
        return view();
    }

}
