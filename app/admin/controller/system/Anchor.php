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
namespace app\admin\controller\system;

use app\admin\service\UserService;
use app\AdminController;
use app\common\ConstDefined\UserBusinessConst;
use app\common\library\ChinaName;
use app\common\model\anchor\AnchorDayStatistics;
use app\common\model\anchor\AnchorStatistics;
use app\common\model\battle\BattleRankingList;
use app\common\model\log\Invite as InviteModel;
use app\common\model\log\UserBlockLog;
use app\common\model\pay\PayCard;
use app\common\model\user\User as UserModel;
use app\common\model\user\UserBusiness;
use app\common\service\BaseService;
use app\common\service\Common;
use app\common\service\V5Service;
use support\Response;
use system\Random;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;
use think\facade\Db;
use util\Ip2Region;

/**
 * 主播管理
 * Class Anchor
 * @package app\admin\controller\system
 */
class Anchor extends AdminController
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
            $where[] = ['type', '=', 2];
            $all = \request()->all();
            $user_id = $all['id'] ?? 0;
            if (!empty($user_id)) {
                $where[] = ['id', '=', $user_id];
            }
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', '=', $all['user_id']];
            }
            if (!empty($all['nickname'])) {
                $where[] = ['nickname', 'like', $all['nickname'] . '%'];
            }
            if (!empty($all['mobile'])) {
                $where[] = ['mobile', '=', $all['mobile']];
            }
            if (!empty($all['email'])) {
                $where[] = ['email', '=', $all['email']];
            }
            if (!empty($all['invite_code2'])) {
                $where[] = ['invite_code2', '=', $all['invite_code2']];
            }
            if (isset($all['status'])) {
                $where[] = ['status', '=', $all['status']];
            }

            $with = [
                'business' => function ($query) {
                    $query->field('id,total_promotion');
                },
            ];

            $count = $this->model->with($with)->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $list = $this->model
                ->with($with)
                ->where($where)
                ->field('id,user_id,nickname,avatar,remark_name,status,is_online,mobile,email,invite_code2,join_time,login_time')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['avatar'] = cdnurl($item['avatar']);
                $item['cost_amount'] = $item['business']['total_promotion'] ?? 0;
                $item['reg_num'] = UserService::getRegUserNum($item['id']) ?? 0;
                if (is_null($item['mobile'])) {
                    $item['mobile'] = '';
                }
                unset($item['business']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/system/anchor/index', [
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
        $business = Db::name('user_business')->where('id', $id)->find();
        if ($userInfo['status'] == 1) {
            $userInfo['status_name'] = '正常';
        } elseif ($userInfo['status'] == 0) {
            $userInfo['status_name'] = '封禁';
        } elseif ($userInfo['status'] == -1) {
            $userInfo['status_name'] = '注销';
        }
        $login_ip = explode(':', $userInfo['login_ip'])[0];
        $join_ip = explode(':', $userInfo['join_ip'])[0];
        $ip2 = new Ip2Region('./extend/util/ip2region.db');
        [$login_country, , $login_province, $login_city,] = explode('|', $ip2->binarySearch($login_ip)['region']);
        if ($login_province === '0') {
            $l_province = '';
        } else {
            $l_province = '-' . $login_province;
        }
        if ($login_city === '0') {
            $l_city = '';
        } else {
            $l_city = '-' . $login_city;
        }
        $userInfo['login_region'] = $login_country . $l_province . $l_city;
        if ($userInfo['login_region'] == '0-内网IP') {
            $userInfo['login_region'] = '未获取到IP';
        }
        [$join_country, , $join_province, $join_city,] = explode('|', $ip2->binarySearch($join_ip)['region']);
        if ($join_province === '0') {
            $j_province = '';
        } else {
            $j_province = '-' . $join_province;
        }
        if ($join_city === '0') {
            $j_city = '';
        } else {
            $j_city = '-' . $join_city;
        }
        $userInfo['join_region'] = $join_country . $j_province . $j_city;
        if ($userInfo['join_region'] == '0-内网IP') {
            $userInfo['join_region'] = '未获取到IP';
        }
        $business['bag_amount'] = 0;
        return view('/system/anchor/detail', [
            'userInfo'      => $userInfo,
            'business'      => $business,
            'boxPlayLevels' => UserModel::getBoxPlayLevel(),
            'amountLevels'  => UserModel::getAmountLevel(),
        ]);
    }

    /**
     * 更新
     */
    public function update_info()
    {
        $id = input('id');
        $date = $this->model->find($id);
        $business = Db::name('user_business')->where('id', $id)->find();

        if (request()->isPost()) {
            $post = \request()->post();
            if (mb_strlen($post['nickname']) > 30) {
                return $this->error(__('昵称长度不能超过30个字符'));
            }
            // 主播存在充值或游戏数据时，不允许调整为用户
            if ($date['type'] == 2 && (int)$post['type'] === 1) {
                $hasRecharge = (float)($business['total_recharge'] ?? 0) > 0 || (int)($business['recharge_times'] ?? 0) > 0;
                $hasGameData = Db::name('user_business_log_v2')
                        ->where('user_id', $id)
                        ->whereIn('from', [
                            UserBusinessConst::FROM_UNBOX,
                            UserBusinessConst::FROM_DREAM_CHASE,
                            UserBusinessConst::FROM_BATTLE,
                            UserBusinessConst::FROM_BATTLE_RETURN,
                            UserBusinessConst::FROM_ROLL_ROOM,
                        ])
                        ->count() > 0;
                if ($hasRecharge || $hasGameData) {
                    return $this->error(__('该主播已存在充值或游戏数据，不允许调整为用户'));
                }
            }
            $userData = [
                'nickname'    => $post['nickname'],
                'remark_name' => $post['remark_name'],
                'type'        => $post['type'],
            ];
            $is_exits_code = $this->model->where('invite_code', $post['invite_code'])->where('id', '<>', $id)->value('id');
            if (!empty($is_exits_code)) {
                return $this->error(__('邀请码存在，请尝试新的邀请码'));
            }
            $userData['invite_code'] = strtoupper($post['invite_code']);
            $businessData = [];
            try {
                if ($post['reset'] == 1) {
                    $avatar_arr = config('site.default_avatar');
                    $userData['avatar'] = $avatar_arr[array_rand($avatar_arr)];
                }
                $this->model->where('id', $id)->update($userData);
                if (isset($post['transaction_url']) && $post['transaction_url'] <> $business['transaction_url']) {
                    $v5Service = new V5Service();
                    if (!($v5Service->checkTradeUrl($post['transaction_url']))) {
                        return $this->error(__('系统错误，请稍后再保存交易链接'));
                    }
                    $businessData['transaction_url'] = $post['transaction_url'];
                }
                if (isset($post['box_play_level']) && $post['box_play_level'] <> $business['box_play_level'] && $date['type'] == 2) {
                    $businessData['box_play_level'] = $post['box_play_level'];
                }
                if (isset($post['box_play_level2']) && $post['box_play_level2'] <> $business['box_play_level2'] && $date['type'] == 2) {
                    $businessData['box_play_level2'] = $post['box_play_level2'];
                }
                if (isset($post['box_play_level3']) && $post['box_play_level3'] <> $business['box_play_level3'] && $date['type'] == 2) {
                    $businessData['box_play_level3'] = $post['box_play_level3'];
                }
                if (isset($post['amount_level']) && $post['amount_level'] <> $business['amount_level'] && $date['type'] == 2) {
                    $businessData['amount_level'] = $post['amount_level'];
                }
                if (isset($post['battle_level']) && $post['battle_level'] <> $business['battle_level'] && $date['type'] == 2) {
                    $businessData['battle_level'] = $post['battle_level'];
                }
                if (isset($post['battle_level2']) && $post['battle_level2'] <> $business['battle_level2'] && $date['type'] == 2) {
                    $businessData['battle_level2'] = $post['battle_level2'];
                }
                if (isset($post['battle_level3']) && $post['battle_level3'] <> $business['battle_level3'] && $date['type'] == 2) {
                    $businessData['battle_level3'] = $post['battle_level3'];
                }
                if (isset($post['battle_power']) && $post['battle_power'] <> $business['battle_power']) {
                    $businessData['battle_power'] = $post['battle_power'];
                }
                if (isset($post['box_bottom_power']) && $post['box_bottom_power'] <> $business['box_bottom_power'] && $date['type'] == 2) {
                    $businessData['box_bottom_power'] = $post['box_bottom_power'];
                }
                if (isset($post['battle_bottom_power']) && $post['battle_bottom_power'] <> $business['battle_bottom_power'] && $date['type'] == 2) {
                    $businessData['battle_bottom_power'] = $post['battle_bottom_power'];
                }
                if (isset($post['show_rank']) && $post['show_rank'] <> $business['show_rank'] && $date['type'] == 2) {
                    $businessData['show_rank'] = $post['show_rank'];
                    if ($post['show_rank'] == 0) {
                        BattleRankingList::where('user_id', $id)
                            ->where('date', datetime(time(), 'Y-m-d'))
                            ->delete();
                    }
                }
                $businessData['base_box_power'] = $post['base_box_power'];
                $businessData['roll_power'] = $post['roll_power'];
                isset($post['recharge_power']) && $businessData['recharge_power'] = $post['recharge_power'];
                $businessData['recovery_power'] = $post['recovery_power'];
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
        return view('/system/anchor/update', [
            'data'          => $date,
            'business'      => $business,
            'boxPlayLevels' => UserModel::getBoxPlayLevel(),
            'amountLevels'  => UserModel::getAmountLevel(),
        ]);
    }


    /**
     * 赠送
     */
    public function add_amount()
    {
        $id = input('id');
        $date = $this->model->find($id);
        $business = Db::name('user_business')->find($id);
        if (request()->isPost()) {
            $params = \request()->post();

            if ($params['amount'] < 1) {
                return $this->error('赠送数量必须大于等于1');
            }
            if ($params['notice'] == 1 && !$params['comment']) {
                return $this->error('赠送原因必填');
            }
            try {
                Db::startTrans();
//                UserBusiness::change($id, 'amount', $params['amount'], 1, 14, $params['comment']);
                UserBusiness::incr($id, 'amount', $params['amount'], UserBusinessConst::FROM_ADD_SCORE, false, $params['comment']);
                Db::name('admin_option_log')->insert([
                    'admin_id' => session('AdminLogin.id'),
                    'user_id'  => $id,
                    'option'   => 1,
                    'comment'  => $params['comment'],
                    'params'   => json_encode(input('')),
                    'content'  => 'Ⓖ币' . '赠送,数量:' . $params['amount'],
                    'amount'   => $params['amount'],
                ]);
                if ($params['notice'] == 1) {
                    BaseService::sendNotice($id, 'System gift, Ⓖ Coins amount: +%s (Reason: %s)', [$params['amount'], $params['comment']]);
                }
                Db::commit();
            } catch (\Exception $exception) {
                Db::rollback();
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }
            return $this->success();
        }
        return view(
            '/system/anchor/add_amount',
            [
                'data'     => $date,
                'business' => $business,
            ]
        );
    }


    /**
     * 惩罚
     */
    public function down_amount()
    {
        $id = input('id');
        $date = $this->model->find($id);
        $business = Db::name('user_business')->find($id);
        if (request()->isPost()) {
            $params = \request()->post();
            if ($params['amount'] <= 0) {
                return $this->error('惩罚数量必须大于0');
            }
            if ($params['notice'] == 1 && !$params['comment']) {
                return $this->error('惩罚原因必填');
            }
            if ($params['amount'] > $business['amount']) {
                return $this->error('惩罚数量不能大于用户余额');
            }
            try {
                Db::startTrans();
//                UserBusiness::change($id, 'amount', $params['amount'], 0, 25, $params['comment']);
                UserBusiness::decr($id, 'amount', $params['amount'], UserBusinessConst::FROM_DEDUCT_SCORE, true, $params['comment']);

                Db::name('admin_option_log')->insert([
                    'admin_id' => session('AdminLogin.id'),
                    'user_id'  => $id,
                    'option'   => 2,
                    'comment'  => $params['comment'],
                    'params'   => json_encode($params),
                    'content'  => 'Ⓖ币' . '惩罚,数量:' . $params['amount'],
                    'amount'   => $params['amount'],
                ]);
                if ($params['notice'] == 1) {
                    BaseService::sendNotice($id, 'System penalty, Ⓖ Coins amount: -%s (Reason: %s)', [$params['amount'], $params['comment']]);
                }
                Db::commit();
            } catch (\Exception $exception) {
                Db::rollback();
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }
            return $this->success();
        }
        return view('/system/anchor/down_amount', ['data' => $date, 'business' => $business]);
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
                return $this->error('邮箱与steamID，不能都为空（至少填一项）');
            }
            if (!empty($post['email']) && !validateEmail($post['email'])) {
                return $this->error('邮箱格式不正确');
            }

            try {
                $data = [
                    'type'           => 2,
                    'nickname'       => $post['nickname'] ?? ChinaName::getNickname(),
                    'remark_name'    => $post['remark_name'] ?? '',
                    'avatar'         => $post['avatar'] ?? '',
                    'birthday'       => $post['birthday'] ?? '',
                    'password'       => $post['password'] ?? '',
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
            }
            return $this->error('失败！');
        }

        $data = $this->getTableFields();
        $data['birthday'] = '2000-01-01';
        return view(
            '/system/anchor/add_user',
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
            $avatar_arr = config('site.default_avatar');
            $post['avatar'] = $avatar_arr[array_rand($avatar_arr)];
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
            Db::rollback();
            throw $th;
        }
    }

    // 导出
    public function export_all()
    {
        $statusMap = $this->model::statusMap();

        $where = [];
        $where[] = ['type', '=', 2];
        $all = \request()->all();
        $user_id = $all['id'] ?? 0;
        if (!empty($user_id)) {
            $where[] = ['id', '=', $user_id];
        }
        if (!empty($all['user_id'])) {
            $where[] = ['user_id', '=', $all['user_id']];
        }
        if (!empty($all['nickname'])) {
            $where[] = ['nickname', 'like', $all['nickname'] . '%'];
        }
        if (!empty($all['mobile'])) {
            $where[] = ['mobile', '=', $all['mobile']];
        }
        if (!empty($all['email'])) {
            $where[] = ['email', '=', $all['email']];
        }
        if (!empty($all['invite_code2'])) {
            $where[] = ['invite_code2', '=', $all['invite_code2']];
        }
        if (isset($all['status']) && $all['status'] <> '') {
            $where[] = ['status', '=', $all['status']];
        }

        //导出逻辑字段和数据
        $title = [
            '用户ID',
            '昵称',
            '备注名称',
            'steamID',
            '邮箱',
            '推广码',
            '主播流水',
            '下级注册人数',
            '状态',
            '注册时间',
            '登录时间'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'anchor_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $with = [
            'business' => function ($query) {
                $query->field('id,total_promotion');
            },
        ];

        $this->model->where($where)
            ->with($with)
            ->field('id,user_id,nickname,avatar,remark_name,status,is_online,mobile,email,invite_code,join_time,login_time')
            ->chunk(100, function ($items) use ($myfile, $statusMap) {
                foreach ($items as $key => $value) {
                    $items[$key]['status_str'] = $statusMap[$items[$key]['status']];
                    $items[$key]['cost_amount'] = $items[$key]['business']['total_promotion'] ?? 0;
                    $items[$key]['reg_num'] = UserService::getRegUserNum($items[$key]['id']) ?? 0;
                    $i = $items[$key];
//
                    $data = [
                        $i['user_id'],
                        $i['nickname'],
                        $i['remark_name'],
                        $i['mobile'],
                        $i['email'],
                        $i['invite_code'],
                        $i['cost_amount'],
                        $i['reg_num'],
                        $i['status_str'],
                        $i['join_time'],
                        $i['login_time']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'join_time', 'desc');
        fclose($myfile);

        return response()->download($file_name, '主播列表' . date('Y-m-d') . '.csv');
    }

    /**
     * 重置密码
     * @return void
     */
    public function reset_pwd()
    {
        $post = input();
        if (!$post['id']) {
            return $this->error('资源不存在');
        }

        if (request()->isPost()) {
            if (strlen($post['pwd']) < 6 || strlen($post['pwd']) > 22) {
                return $this->error('请输入6位数密码或者密码不允许大于22位');
            }

            $info['salt'] = Random::alpha();
            Db::name('user')->where(['id' => $post['id']])->update([
                'password' => encryptPwd($post['pwd'], $info['salt']),
                'salt'     => $info['salt']
            ]);
            return $this->success();
        }

        return view('/system/anchor/reset_pwd', [
            'id' => $post['id'],
        ]);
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
                $this->batchReg($post['type'], $post['num']);

                return $this->success('成功！');
            } catch (\Throwable $th) {
                Db::rollback();
                error_log_out($th);
            }
            return $this->error('失败！');
        }

        return view(
            '/system/anchor/batch_add_user',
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
            $avatar_arr = config('site.default_avatar');
            Db::startTrans();
            for ($i = 1; $i <= $num; $i++) {
                $post['id'] = UserModel::getUserSkipId();
                $post['type'] = $type;
                $post['email'] = substr(time() . \fast\Random::alnum(), 8, 6) . $post['id'] . '@163.com';
                $post['avatar'] = $avatar_arr[array_rand($avatar_arr)];
                $post['salt'] = Random::alpha();
                $post['password'] = encryptPwd('jk123456', $post['salt']);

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

    /*
     * 封禁\解封
     */
    public function ban_unseal()
    {
        $post = \request()->get();
        $data = $this->model->find($post['id']);
        if ($data['status'] == 1) {
            $update['status'] = 0;

            //禁用-注销登录
            $origin_token = Cache::get('token:' . $post['id']);
            if ($origin_token) {
                cache('token:' . $origin_token, null);
                cache('token:' . $post['id'], null);
            }
        } elseif ($data['status'] == 0) {
            $update['status'] = 1;
        }
        $this->model->where(['id' => $post['id'],])->update($update);
        UserBlockLog::create(['user_id' => $post['id'], 'disable' => $data['status']]);
        return $this->success('操作成功！');
    }

    public function regLog()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', '=', (int)$all['user_id']];
            }

            if (!empty($all['sub_user_id'])) {
                $where[] = ['sub_user_id', $all['sub_user_id']];
            }

            $with = [
                'sub_user' => function ($query) {
                    $query->field('id,nickname');
                }
            ];

            $model = new InviteModel();
            $count = $model
                ->with($with)
                ->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $list = $model->with($with)
                ->where($where)
                ->limit($limit)
                ->page($page)
                ->order($sort, $order)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['sub_user_id'] = $item['sub_user']['id'];
                $item['sub_user_user_id'] = $item['sub_user']['id'];
                $item['sub_user_name'] = $item['sub_user']['nickname'];
                unset($item['sub_user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/system/anchor/regLog',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }

    /**
     * 主播下级充值日报
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function rechargeLog()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['anchor_id'])) {
                $where[] = ['anchor_id', '=', (int)$all['anchor_id']];
            }
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', '=', (int)$all['user_id']];
            }
            if (!empty($all['day'])) {
                $day_time = explode(' - ', $all['day']);
                $where[] = ['day', 'between', [$day_time[0], $day_time[1]]];
            }

            $with = [
                'user' => function ($query) {
                    $query->field('id,nickname');
                }
            ];
            $model = new AnchorDayStatistics();
            $count = $model
                ->with($with)
                ->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'day desc, recharge_amount desc, id desc';
//                $order = 'desc';
            }

            $list = $model->with($with)
                ->where($where)
                ->limit($limit)
                ->page($page)
                ->order($sort, $order)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_user_id'] = $item['user']['id'];
                $item['user_name'] = $item['user']['nickname'];
                unset($item['user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/system/anchor/rechargeLog',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }

    /**
     * 充值
     */

    /**
     * 主播数据表
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function statistics()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['anchor_id', '=', (int)$all['user_id']];
            }

            if (!empty($all['day'])) {
                $day_time = explode(' - ', $all['day']);
                $where[] = ['day', 'between', [$day_time[0], $day_time[1]]];
            }

            $model = new AnchorStatistics();
            $count = $model->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $list = $model
                ->where($where)
                ->limit($limit)
                ->page($page)
                ->order($sort, $order)
                ->select()
                ->toArray();

            $recharge_amount = array_sum(array_column($list, 'recharge_amount')) ?? 0;
            $recovery_amount = array_sum(array_column($list, 'recovery_amount')) ?? 0;
            $exchange_amount = array_sum(array_column($list, 'exchange_amount')) ?? 0;
            $list[] = [
                'day'             => '合计',
                'recharge_amount' => round($recharge_amount, 2),
                'recharge_times'  => array_sum(array_column($list, 'recharge_times')) ?? 0,
                'recharge_ren'    => array_sum(array_column($list, 'recharge_ren')) ?? 0,
                'recovery_amount' => round($recovery_amount, 2),
                'reg_num'         => array_sum(array_column($list, 'reg_num')) ?? 0,
                'exchange_amount' => round($exchange_amount, 2),
                'exchange_times'  => array_sum(array_column($list, 'exchange_times')) ?? 0,
                'exchange_ren'    => array_sum(array_column($list, 'exchange_ren')) ?? 0,
                'create_time'     => '',
            ];

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/system/anchor/statistics',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }

    /**
     * 主播下级充值统计
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function rechargeStatistics()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = '';
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where .= ' and anchor_id = ' . (int)$all['user_id'];
            }
            if (!empty($all['day'])) {
                $day_time = explode(' - ', $all['day']);
                $where .= ' and (ads.day between "' . $day_time[0] . '" and "' . $day_time[1] . '") ';
            }

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = ' total_recharge_amount desc,user_id desc';
                $order = '';
            }

            $countSql = 'SELECT ttt.* FROM (SELECT ads.user_id,ifnull(sum(ads.recharge_amount),0) as total_recharge_amount,';
            $countSql .= ' ifnull(sum(ads.recharge_times),0) as total_recharge_times,ifnull(sum(ads.recovery_amount),0) as total_recovery_amount,';
            $countSql .= ' ifnull(sum(ads.exchange_amount),0) as total_exchange_amount,ifnull(sum(ads.exchange_times),0) as total_exchange_times';
            $countSql .= ' FROM aa_anchor_day_statistics AS ads';
            $countSql .= ' JOIN aa_user as u on u.id = ads.user_id and u.type = 1';
            $countSql .= ' where ads.user_id > 0 ' . $where;
            $countSql .= ' GROUP BY ads.user_id) as ttt';
            $countSql .= ' where total_recharge_amount>0 or total_recovery_amount>0 or total_exchange_amount>0';
            $countArr = Db::query($countSql);
            $count = count($countArr);
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $pageStart = ($page - 1) * $limit;

            $querySql = 'SELECT ttt.* FROM (SELECT u.id,u.nickname,ads.user_id,ads.anchor_id,ifnull(sum(ads.recharge_amount),0) as total_recharge_amount,';
            $querySql .= ' ifnull(sum(ads.recharge_times),0) as total_recharge_times,ifnull(sum(ads.recovery_amount),0) as total_recovery_amount,';
            $querySql .= ' ifnull(sum(ads.exchange_amount),0) as total_exchange_amount,ifnull(sum(ads.exchange_times),0) as total_exchange_times';
            $querySql .= ' FROM aa_anchor_day_statistics AS ads';
            $querySql .= ' JOIN aa_user as u on u.id = ads.user_id and u.type = 1';
            $querySql .= ' where ads.user_id > 0 ' . $where;
            $querySql .= ' GROUP BY ads.user_id) as ttt';
            $querySql .= ' where total_recharge_amount>0 or total_recovery_amount>0 or total_exchange_amount>0';
            $querySql .= ' ORDER BY ' . $sort . ' ' . $order;
            $querySql .= ' LIMIT ' . $pageStart . ',' . $limit . ';';

            $list = Db::query($querySql);
            foreach ($list as &$item) {
                $item['user_user_id'] = $item['user_id'];
                $item['user_name'] = $item['nickname'];
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/system/anchor/rechargeStatistics',
            [
                'user_id' => input('user_id', '')
            ]
        );
    }
}
