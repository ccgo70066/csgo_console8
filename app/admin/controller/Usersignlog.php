<?php

declare(strict_types=1);

namespace app\admin\controller;

use app\AdminController;
use app\common\model\user\User;
use Webman\Http\Request;
use app\admin\model\UserSignLog as UserSignLogModel;
use think\facade\Db;

/**
 * user_sign_log
 * 签到记录
 * <!---->
 * Class Usersignlog
 * @package app\admin\controller
 */
class Usersignlog extends AdminController
{
    /**
     * UserSignLog模型对象
     * @var \app\admin\model\UserSignLog
     */
    private $Type;
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserSignLogModel();
        $this->Type = ['integral' => '积分','amount' => 'Ⓖ币'];
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    /**
     * 获取资源
     * @return mixed
     */
    public function index()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', 'in', $all['user_id']];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->with(['user'])->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }
        return $this->view();
    }
}
