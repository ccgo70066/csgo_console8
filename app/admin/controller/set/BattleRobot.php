<?php

declare(strict_types=1);

// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\admin\controller\set;

use app\AdminController;
use app\common\library\ChinaName;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserBusiness;
use support\Response;
use system\Random;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;
use app\common\service\Common;

/**
 * 对战机器人管理
 * Class BattleRobot
 * @package app\admin\controller\system
 */
class BattleRobot extends AdminController
{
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
            $where[] = ['type', '=', 4];
            $all = \request()->all();
            $user_id = $all['id'] ?? 0;
            if (!empty($user_id)) {
                $where[] = ['id', '=', $user_id];
            }
            if (!empty($all['uid'])) {
                $where[] = ['uid', '=', $all['uid']];
            }
            if (!empty($all['nickname'])) {
                $where[] = ['nickname', 'like', $all['nickname'] . '%'];
            }
            if (!empty($all['status'])) {
                $where[] = ['status', '=', $all['status']];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $list = $this->model
                ->where($where)
                ->field('id,uid,nickname,avatar,status,is_online,create_time')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['avatar'] = cdnurl($item['avatar']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/set/battle_robot/index', [
            'user_id' => $user_id > 0 ? $user_id : '',
        ]);
    }


    /**
     * 详情
     */
    public function detail()
    {
        $id = input('id');
        // 查询数据
        $userInfo = $this->model->find($id)->toArray();
        $userbusiness = Db::name('user_business')->where('id', $id)->find();
        if ($userInfo['status'] == 1) {
            $userInfo['status_name'] = '正常';
        } elseif ($userInfo['status'] == 0) {
            $userInfo['status_name'] = '封禁';
        } elseif ($userInfo['status'] == -1) {
            $userInfo['status_name'] = '注销';
        }
        return view('/set/battle_robot/detail', [
            'userInfo'      => $userInfo,
            'business'      => $userbusiness,
            'boxPlayLevels' => UserModel::getBoxPlayLevel(),
            'amountLevels'  => UserModel::getAmountLevel(),
        ]);
    }

    /**
     * 更新
     */
    public function update()
    {
        $id = input('id');
        $date = $this->model->find($id);
        $business = Db::name('user_business')->where('id', $id)->find();

        if (request()->isPost()) {
            $post = \request()->post();
            if (mb_strlen($post['nickname']) > 30) {
                return $this->error(__('昵称长度不能超过30个字符'));
            }
            if ($date['nickname'] <> $post['nickname']) {
                $is_exits_nickname = $this->model->where('nickname', $post['nickname'])->count();
                if ($is_exits_nickname) {
                    return $this->error(__('昵称已存在，请更换其他昵称'));
                }
            }
            $userData = [
                'nickname' => $post['nickname'],
            ];
            $businessData = [];
            try {
                if ($post['reset'] == 1) {
                    $userData['avatar'] = getRobotAvatar();
                } elseif (isset($post['avatar']) && !empty($post['avatar']) && $post['avatar'] != 'null') {
                    // 保存上传的头像
                    $userData['avatar'] = $post['avatar'];
                }
                $this->model->where('id', $id)->update($userData);

                //$businessData['base_box_power'] = $post['base_box_power'];
                //$businessData['roll_power'] = $post['roll_power'];
                //$businessData['recharge_power'] = $post['recharge_power'];
                //$businessData['recovery_power'] = $post['recovery_power'];
                isset($post['is_auto_recharge']) && $businessData['is_auto_recharge'] = $post['is_auto_recharge'];
                Db::name('user_business')->where('id', $id)->update($businessData);
                //清除用户缓存
                UserModel::refresh_relation((int)$id);
            } catch (\Exception $exception) {
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }
            return $this->success();
        }
        return view('/set/battle_robot/update', [
            'data'          => $date,
            'business'      => $business,
            'boxPlayLevels' => UserModel::getBoxPlayLevel(),
            'amountLevels'  => UserModel::getAmountLevel(),
        ]);
    }

    /**
     * 添加用户
     * @return Response|void
     */
    public function add_user()
    {
        if (request()->isPost()) {
            $post = request()->post();

            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if (empty($post['email']) && empty($post['mobile'])) {
                return $this->error('steamID不能为空');
            }

            try {
                $data = [
                    'type'           => 4,
                    'nickname'       => $post['nickname'] ?? ChinaName::getNickname(),
                    'avatar'         => $post['avatar'] ?? '',
                    'birthday'       => $post['birthday'] ?? '',
                    'password'       => Random::alpha(),
                    'email'          => $post['email'] ?? '',
                    'mobile'         => $post['mobile'] ?? '',
                    'status'         => 1,
                    'box_play_level' => $post['box_play_level'] ?? 0,
                    'amount_level'   => $post['amount_level'] ?? 0,
                ];
                $data['salt'] = Random::alpha();
                $data['password'] = encryptPwd($data['password'], $data['salt']);

                $this->register($data);

                return $this->success('成功！');
            } catch (\Throwable $th) {
                Db::rollback();
                error_log_out($th);
                $this->error($th->getMessage());
            }
            return $this->error('失败！');
        }

        $data = $this->getTableFields();
        $data['birthday'] = '2000-01-01';
        return view(
            '/set/battle_robot/add_user',
            [
                'data'      => $data,
                'userTypes' => UserModel::getTypeMaps(),
            ]
        );
    }


    /**
     * 用户注册
     * @param array $post
     * @return false|mixed
     */
    private function register(array $post)
    {
        if (isset($post['nickname']) && mb_strlen($post['nickname']) > 50) {
            throw new \Exception('昵称不能超过50个字符');
        }
        if (!$post['avatar'] || $post['avatar'] == 'null') {
//            $avatar_arr = config('site.default_avatar');
//            $post['avatar'] = $avatar_arr[array_rand($avatar_arr)];
            $post['avatar'] = getRobotAvatar();
        }
        !$post['birthday'] && $post['birthday'] = '2000-01-01';
        !$post['nickname'] && $post['nickname'] = ChinaName::getNickname();
        $post['prev_time'] = $post['login_time'] = $post['join_time'] = datetime();

        $post['login_ip'] = $post['join_ip'] = request()->getRealIp();
        $post['id'] = UserModel::getUserSkipId();
        $post['invite_code'] = createCode($post['id']); //推广码
        $box_play_level = $post['box_play_level'];
        $amount_level = $post['amount_level'];
        unset($post['box_play_level'], $post['amount_level']);
        try {
            Db::startTrans();
            $userInfo = UserModel::create($post);
            //生成用户业务数据
            UserBusiness::create([
                'id'             => $userInfo['id'],
                'box_play_level' => $box_play_level,
                'amount_level'   => $amount_level,
            ]);
            Db::commit();

            return $userInfo;
        } catch (\Throwable $th) {
            error_log_out($th);
            Db::rollback();
            throw $th;
        }
    }

    // 导出
    public function export_all()
    {
        $statusMap = $this->model::statusMap();

        $where = [];
        $where[] = ['type', '=', 4];
        $all = \request()->all();
        if (!empty($all['user_id'])) {
            $where[] = ['id', '=', $all['user_id']];
        }
        if (!empty($all['uid'])) {
            $where[] = ['uid', '=', $all['uid']];
        }
        if (!empty($all['nickname'])) {
            $where[] = ['nickname', 'like', $all['nickname'] . '%'];
        }
        if (!empty($all['status'])) {
            $where[] = ['status', '=', $all['status']];
        }

        //导出逻辑字段和数据
        $title = [
            '用户ID',
            '昵称',
            '用户类型',
            '创建时间',
            '状态'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'battle_robot_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $this->model->where($where)
            ->field('id,nickname,avatar,status,is_online,create_time')
            ->chunk(500, function ($items) use ($myfile, $statusMap) {
                foreach ($items as $key => $value) {
                    $items[$key]['status_str'] = $statusMap[$items[$key]['status']];
                    $i = $items[$key];
//
                    $data = [
                        $i['id'],
                        $i['nickname'],
                        $i['create_time'],
                        $i['status_str']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'create_time', 'desc');
        fclose($myfile);

        return response()->download($file_name, '对战机器人列表' . date('Y-m-d') . '.csv');
    }

    /**
     * 批量添加用户
     * @return Response|void
     */
    public function batch_add_user()
    {
        if (request()->isPost()) {
            $post = request()->post();

            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if ($post['num'] > 100) {
                return $this->error('生成数据量超过100条');
            }

            try {
                $this->batchReg(4, $post['num']);

                return $this->success('成功！');
            } catch (\Throwable $th) {
                Db::rollback();
                error_log_out($th);
            }
            return $this->error('失败！');
        }

        return view(
            '/set/battle_robot/batch_add_user',
            [
                'userTypes' => UserModel::getTypeMaps(),
            ]
        );
    }

    /**
     * 批量注册
     * @param $type
     * @param $num
     * @return false|mixed
     */
    private function batchReg($type, $num)
    {
        try {
            Db::startTrans();
            for ($i = 1; $i <= $num; $i++) {
                $post['id'] = UserModel::getUserSkipId();
                $post['type'] = $type;
                $post['email'] = substr(time() . \fast\Random::alnum(), 8, 6) . $post['id'] . '@163.com';
                $post['avatar'] = getRobotAvatar();
                $post['salt'] = Random::alpha();
                $post['password'] = encryptPwd(Random::alpha(), $post['salt']);
                $post['birthday'] = '2000-01-01';
                $post['nickname'] = ChinaName::getNickname();
                $post['prev_time'] = $post['login_time'] = $post['join_time'] = datetime();
                $post['login_ip'] = $post['join_ip'] = request()->getRealIp();
                $post['invite_code'] = createCode($post['id']); //推广码
                $userInfo = UserModel::create($post);
                //生成用户业务数据
                UserBusiness::create(['id' => $userInfo['id'],]);
            }
            Db::commit();
        } catch (\Throwable $th) {
            Db::rollback();
            error_log_out($th);
            return $this->error($th->getMessage());
        }
    }


    private function getUid()
    {
        $flag = true;
        do {
            $uid = \fast\Random::uuidWithoutHyphen();
            $exist = Db::name('user')->where('uid', $uid)->count();
            $exist === 0 && $flag = false;
        } while ($flag);
        return strtoupper($uid);
    }
}
