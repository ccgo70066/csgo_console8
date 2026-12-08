<?php
declare (strict_types = 1);
namespace app\admin\controller\system;

use app\AdminController;
use app\common\model\system\RunLog as RunLogModel;
use Webman\Http\Request;

/**
 * run_log
 * 运行日志
 * @author  meystack <
 * @version 1.0
 */
class RunLog extends AdminController
{
    /**
     * RunLog模型对象
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new RunLogModel;
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */
    


}
