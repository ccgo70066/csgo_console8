<?php

declare(strict_types=1);

namespace app\admin\controller\log;

use app\AdminController;
use app\common\model\log\InviteRechargeLog as InviteRechargeLogModel;
use app\common\model\user\User;
use think\facade\Db;

use function fast\e;

/**
 * Invite
 * 提成分成明细
 * Class Invite
 * @package app\admin\controller\log
 */
class InviteRechargeLog extends AdminController
{

    public function __construct()
    {
        parent::__construct();
        $this->model = new InviteRechargeLogModel();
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

//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', 'in', $all['user_id']];
            }

            if (!empty($all['sub_user_id'])) {
                $where[] = ['sub_user_id', 'in', $all['sub_user_id']];
            }

            $with = [
                'user' => function ($query) {
                    $query->field('id,nickname');
                },
                'sub_user' => function ($query) {
                    $query->field('id,nickname');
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
                $item['user_id'] = $item['user']['id'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['sub_user_id'] = $item['sub_user']['id'] ?? '--';
                $item['sub_user_id'] = $item['sub_user']['id'] ?? '--';
                $item['sub_user_name'] = $item['sub_user']['nickname'] ?? '--';
                unset($item['user'], $item['sub_user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/log/inviteRechargeLog/index',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }
}
