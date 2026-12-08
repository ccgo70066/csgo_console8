<?php

declare(strict_types=1);

namespace app\admin\controller\log;

use app\AdminController;
use app\common\model\log\Invite as InviteModel;
use app\common\model\user\User;
use think\facade\Db;

use function fast\e;

/**
 * Invite
 * 邀请记录
 * Class Invite
 * @package app\admin\controller\log
 */
class Invite extends AdminController
{

    public function __construct()
    {
        parent::__construct();
        $this->model = new InviteModel();
    }

     /**
      * 默认生成的方法为index/add/edit/del/status 五个方法
      * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
      */


    public function index()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $user_id = input('user_id');

//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($user_id)) {
                $where[] = ['user_id', '=', (int)$user_id];
            }
            if (!empty($all['uid'])) {
                $where[] = ['user_id', 'in', $all['uid']];
            }

            if (!empty($all['sub_uid'])) {
                $where[] = ['sub_user_id', 'in', $all['sub_uid']];
            }

            $with = [
                'user' => function ($query) {
                    $query->field('id,nickname,uid');
                },
                'sub_user' => function ($query) {
                    $query->field('id,nickname,uid');
                }
            ];
            $count =  $this->model
                ->with($with)
                ->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  =  $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $list = $this->model->with($with)
                ->where($where)
                ->limit($limit)
                ->page($page)
                ->order($sort, $order)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_uid'] = $item['user']['uid'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['sub_user_id'] = $item['sub_user']['id'] ?? '--';
                $item['sub_user_uid'] = $item['sub_user']['uid'] ?? '--';
                $item['sub_user_name'] = $item['sub_user']['nickname'] ?? '--';
                unset($item['user'], $item['sub_user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/log/invite/index',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }
}
