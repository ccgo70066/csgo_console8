<?php

declare(strict_types=1);

namespace app\admin\controller\log;

use app\AdminController;
use app\common\model\roll\Roll;
use app\common\model\roll\RollUser as RollUserModel;
use app\common\model\user\User;
use think\facade\Db;

use function fast\e;

/**
 * RollJoinLog
 * ROLL房参与记录
 * Class Invite
 * @package app\admin\controller\log
 */
class RollJoinLog extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new RollUserModel();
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
                $where[] = ['user_id', '=', (int)$all['user_id']];
            }
            if (!empty($all['uid'])) {
                                $where[] = ['user_id', 'in', $all['uid']];
//                $where[] = ['user_id', '=', (int)$all['user_id']];
            }

            $with = [
                'roll' => function ($query) {
                    $query->field('id,roll_name,roll_type');
                },
                'user' => function ($query) {
                    $query->field('id,nickname,type,uid');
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
            $userTypeArray = User::getTypeMaps();
            $rollTypeArray = Roll::getTypeMaps();
            foreach ($list as &$item) {
                $item['user_uid'] = isset($item['user']) ? $item['user']['uid'] : '--';
                $item['user_name'] = isset($item['user']) ? $item['user']['nickname'] : '--';
                $item['user_type'] = isset($item['roll']) ? $userTypeArray[$item['user']['type']] : '--';
                $item['roll_name'] = isset($item['roll']) ? $item['roll']['roll_name'] : '--';
                $item['roll_type'] = isset($item['roll']) ? $rollTypeArray[$item['roll']['roll_type']] : '--';
                unset($item['roll'], $item['user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/log/rollJoinLog/index',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }
}
