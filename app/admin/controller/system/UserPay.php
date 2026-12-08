<?php

// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\admin\controller\system;


use app\AdminController;
use app\common\library\ChinaName;
use app\common\model\log\Invite;
use app\common\model\log\UserBlockLog;
use app\common\model\pay\PayCard;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserBusiness;
use app\common\model\user\UserBusinessLog;
use app\common\service\BaseService;
use app\common\service\InviteService;
use fast\Http;
use support\Log;
use support\Response;
use system\Random;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;
use think\facade\Db;

use app\common\service\Common;

/**
 * 用户管理
 * Class User
 * @package app\admin\controller\system
 */
class UserPay extends AdminController
{
    public $needLogin = ['*'];
    // 初始化函数
    public function __construct()
    {

        parent::__construct();
        $this->model = new UserModel();
    }

    /**
     * 获取资源
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function index(): \support\Response
    {
        $user_id = (int)input('id', '');
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $where[] = ['type', 'in', [1, 2]];
            $all =  \request()->all();
            $user_id = $all['id'] ?? 0;
            if (!empty($user_id)) {
                $where[] = ['user.id', '=', $user_id];
            }
            if (!empty($all['uid'])) {
                $where[] = ['user.uid', '=', $all['uid']];
            }
            if (!empty($all['nickname'])) {
                $where[] = ['user.nickname', 'like', $all['nickname'] . '%'];
            }
            if (!empty($all['mobile'])) {
                $where[] = ['mobile', '=', $all['mobile']];
            }
            if (!empty($all['email'])) {
                $where[] = ['email', '=', $all['email']];
            }
            if (!empty($all['invite_code2'])) {
                $where[] = ['user.invite_code2', '=', $all['invite_code2']];
            }
            $where[] = ['user.type', '=', 1];
            if (isset($all['is_online'])) {
                $where[] = ['user.is_online', '=', $all['is_online']];
            }
            if (isset($all['status'])) {
                $where[] = ['user.status', '=', $all['status']];
            }
            if (!empty($all['join_time'])) {
                $join_time = explode(' - ', $all['join_time']);
                $where[] = ['user.join_time', 'between', [$join_time[0], $join_time[1]]];
            }
            if (!empty($all['login_time'])) {
                $login_time = explode(' - ', $all['login_time']);
                $where[] = ['user.login_time', 'between', [$login_time[0], $login_time[1]]];
            }

            $count = $this->model->alias('user')
                ->leftJoin('user_business business','business.id = user.id')
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = 'user.'.$field;
            } else {
                $sort = 'user.id';
                $order = 'desc';
            }

            $list = $this->model->alias('user')
                ->leftJoin('user_business business','business.id = user.id')
                ->where($where)
                ->field('user.id,user.nickname,user.avatar,user.email,user.mobile,join_time,user.login_time,user.status,
                user.is_online,user.type,user.invite_code2,user.uid,
                business.amount,business.mall_amount,business.total_recharge,business.total_amount,
                business.vip_level,business.total_promotion,business.promotion_level')
                ->order($sort, $order)->limit($limit)->page($page)
                ->select()->toArray();

            foreach ($list as $key => $value) {
                $list[$key]['avatar'] = cdnurl($value['avatar']);
                $list[$key]['email'] = $value['email'] ?? '--';
                $list[$key]['mobile'] = $value['mobile'] ?? '--';
                $list[$key]['mall_amount'] = $value['mall_amount'] ?? 0;
                $list[$key]['amount'] = $value['amount'] ?? 0;
                $list[$key]['vip_level'] = $value['vip_level'] ? 'VIP'.$value['vip_level'] : '--';
                $list[$key]['promotion_level'] = isset($value['promotion_level']) ? 'VIP'.$value['promotion_level'] : '--';
                Cache::has('online:' . $value['id']) && $list[$key]['online'] = Cache::get('online:' . $value['id']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/system/user_pay/index', [
            'user_id' => $user_id > 0 ? $user_id : '',
        ]);
    }


    /**
     * 充值
     */

}

