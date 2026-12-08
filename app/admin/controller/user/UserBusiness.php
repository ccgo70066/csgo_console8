<?php

declare(strict_types=1);

namespace app\admin\controller\user;

use think\facade\Db;
use app\admin\service\UserService;
use app\AdminController;
use app\common\model\user\User as UserModel;

/**
 * UserBusiness
 * 用户-业务统计
 * Class UserBusiness
 * @package app\admin\controller
 */
class UserBusiness extends AdminController
{
    /**
     * UserBusinessLog模型对象
     * @var \app\common\model\user\UserBusiness
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    /**
     * 获取资源
     * @return mixed
     */
    public function index(): \support\Response
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            $user_id = $all['id'] ?? 0;
            if (!empty($user_id)) {
                $where[] = ['id', '=', $user_id];
            }
            if (!empty($all['uid'])) {
                $where[] = ['uid', '=', $all['uid']];
            }
            if (!empty($all['login_time'])) {
                $join_time = explode(' - ', $all['login_time']);
                $where[] = ['login_time', 'between', [$join_time[0], $join_time[1]]];
            }
            if (!empty($all['last_recharge_time'])) {
                $recharge_time = explode(' - ', $all['last_recharge_time']);
                $where[] = ['last_recharge_time', 'between', [$recharge_time[0], $recharge_time[1]]];
            }

            $count = Db::name('view_user_recharge_statistics')
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'total_recharge';
                $order = 'desc';
            }

            $list = Db::name('view_user_recharge_statistics')
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()->toArray();

            foreach ($list as &$item) {
                $item['avatar'] = cdnurl($item['avatar']);
                $item['today_recharge'] = round($item['today_recharge'], 2);
                $item['today_give'] = round($item['today_give'], 2);
                $item['bag_amount'] = round($item['bag_amount'], 2);

//                $item['bag_amount'] = UserService::getBagTotal($item['id']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/user/userBusiness/index');
    }
}
