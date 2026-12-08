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
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\UserBusinessConst;
use app\common\library\ChinaName;
use app\common\model\battle\BattleRankingList;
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
 * 用户管理
 * Class User
 * @package app\admin\controller\system
 */
class User extends AdminController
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
            $where[] = ['type', 'in', [1, 2]];
            $all = \request()->all();
            $user_id = $all['id'] ?? 0;
            if (!empty($user_id)) {
                $where[] = ['user.id', '=', $user_id];
            }
            if (!empty($all['uid'])) {
                $where[] = ['user.id', '=', $all['uid']];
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
            if (!empty($all['invite_code'])) {
                $where[] = ['user.invite_code', '=', $all['invite_code']];
            }
            if (!empty($all['type'])) {
                $where[] = ['user.type', '=', $all['type']];
            }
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
            if (!empty($all['login_ip'])) {
                $where[] = ['user.login_ip', 'like', $all['login_ip'] . '%'];
            }
            if (!empty($all['transaction_url'])) {
                $where[] = ['business.transaction_url', 'like', $all['transaction_url'] . '%'];
            }
            if (!empty($all['channel_code'])) {
                $where[] = ['channel_code', 'like', '%' . $all['channel_code'] . '%'];
            }
            // 代理用户（列表页显示为橘色的用户）：parent_id=0 且 agent_id>0
            if (!empty($all['is_agent'])) {
                $where[] = ['user.parent_id', '=', 0];
                $where[] = ['user.agent_id', '>', 0];
            }

            $count = $this->model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = 'user.' . $field;
            } else {
                $sort = 'user.create_time';
                $order = 'desc';
            }

            $list = $this->model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)
                ->field(
                    'user.id,user.nickname,user.avatar,user.email,user.mobile,join_time,user.login_time,user.status,
                user.is_online,user.type,user.invite_code,user.channel_code,user.agent_id,
                business.amount,business.mall_amount,business.total_recharge,business.total_amount,
                business.vip_level,business.total_promotion,business.promotion_level,
                business.recovery_amount,business.total_exchange,parent_id'
                )
                ->order($sort, $order)->limit($limit)->page($page)
                ->select()->toArray();

            foreach ($list as $key => $value) {
                $list[$key]['avatar'] = cdnurl($value['avatar']);
                $list[$key]['email'] = $value['email'] ?? '--';
                $list[$key]['mobile'] = $value['mobile'] ?? '--';
                $list[$key]['total_amount'] = CommonConst::displayPrice($value['total_amount']);
                $list[$key]['mall_amount'] = CommonConst::displayPrice($value['mall_amount'], 2);
                $list[$key]['amount'] = CommonConst::displayPrice($value['amount']);
                $list[$key]['all_amount'] = CommonConst::displayPrice($value['amount']) + CommonConst::displayPrice($value['mall_amount'], 2);
                $list[$key]['vip_level'] = $value['vip_level'] ?: '--';
                $list[$key]['promotion_level'] = isset($value['promotion_level']) ? 'VIP' . $value['promotion_level'] : '--';
                Cache::has('online:' . $value['id']) && $list[$key]['online'] = Cache::get('online:' . $value['id']);
                $list[$key]['bag_amount'] = 0;
                $list[$key]['freeze_amount'] = 0;
                if ($value['type'] == 1) {
                    $bag_amount = Db::name('user_bag')
                        ->where('user_id', $value['id'])
                        ->where('take_delivery', '<>', 2)
                        ->where('is_sell', '=', 0)
                        ->sum('goods_price');
                    if (!empty($bag_amount)) {
                        $list[$key]['bag_amount'] = CommonConst::displayPrice($bag_amount, 2);
                    }

                    //冻结金额
                    $freeze_amount = Db::name('battles_user')
                        ->where('user_id', $value['id'])
                        ->where('is_winner', 0)
                        ->sum('battles_amount');

                    if (!empty($freeze_amount)) {
                        $list[$key]['freeze_amount'] = CommonConst::displayPrice($freeze_amount, 2);
                    }
                }
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/system/user/index', [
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
        $parent_invite_code = '--';
        if ($userInfo['parent_id']) {
            $parent_invite_code = UserModel::where('id', $userInfo['parent_id'])->value('invite_code') ?? '--';
        }
        $business['bag_amount'] = 0;
        if ($userInfo['type'] == 1) {
            $business['bag_amount'] = Db::name('user_bag')
                ->where('user_id', $id)
                ->where('take_delivery', '<>', 2)
                ->where('is_sell', '=', 0)
                ->sum('goods_price');
        }
        $business['amount'] = CommonConst::displayPrice($business['amount']);
        $business['mall_amount'] = CommonConst::displayPrice($business['mall_amount'], 2);
        $business['bag_amount'] = CommonConst::displayPrice($business['bag_amount'], 2);

        return view('/system/user/detail', [
            'userInfo'           => $userInfo,
            'business'           => $business,
            'boxPlayLevels'      => UserModel::getBoxPlayLevel(),
            'amountLevels'       => UserModel::getAmountLevel(),
            'parent_invite_code' => $parent_invite_code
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
            $userData = [
                'nickname' => $post['nickname'],
                'type'     => $post['type'],
            ];
            // 转为主播不再做业务数据/上级限制，存在上级时由前端弹窗二次确认，确认后才清除上下级关系
            $parentId = (int)$date['parent_id'];
            $clearParent = $post['type'] == 2 && $parentId > 0 && (int)($post['confirm_clear_parent'] ?? 0) === 1;
            if ($clearParent) {
                $userData['parent_id'] = 0;
            }

            $businessData = [];
            try {
                if ($post['reset'] == 1) {
                    $avatar_arr = config('site.default_avatar');
                    $userData['avatar'] = $avatar_arr[array_rand($avatar_arr)];
                }
                $this->model->where('id', $id)->update($userData);
                if ($clearParent) {
                    // 同步删除邀请记录，彻底解除上下级关系
                    Db::name('invite')->where('user_id', $parentId)->where('sub_user_id', $id)->delete();
                }
                if (isset($post['transaction_url']) && $post['transaction_url'] <> $business['transaction_url']) {
                    $v5 = new V5Service();
                    $result = $v5->checkTradeUrl($post['transaction_url']);
                    if (!$result) {
                        return $this->error(__('交易链接错误，请确认后再保存交易链接'));
                    }
                    $businessData['transaction_url'] = $post['transaction_url'];
                }
                if (isset($post['box_play_level']) && $post['box_play_level'] <> $business['box_play_level'] && $date['type'] == 2) {
                    $businessData['box_play_level'] = $post['box_play_level'];
                }
                if (isset($post['amount_level']) && $post['amount_level'] <> $business['amount_level'] && $date['type'] == 2) {
                    $businessData['amount_level'] = $post['amount_level'];
                }
                if (isset($post['battle_level']) && $post['battle_level'] <> $business['battle_level'] && $date['type'] == 2) {
                    $businessData['battle_level'] = $post['battle_level'];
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
                $businessData['recharge_power'] = $post['recharge_power'];
                $businessData['recovery_power'] = $post['recovery_power'];
                isset($post['is_auto_recharge']) && $businessData['is_auto_recharge'] = $post['is_auto_recharge'];
                Db::name('user_business')->where('id', $id)->update($businessData);
                //清除用户缓存（若清除了上下级关系，需同时刷新原上级缓存）
                UserModel::refresh_relation((int)$id, $clearParent ? $parentId : null);
            } catch (\Exception $exception) {
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }
            return $this->success();
        }
        return view('/system/user/update', [
            'data'          => $date,
            'business'      => $business,
            'boxPlayLevels' => UserModel::getBoxPlayLevel(),
            'amountLevels'  => UserModel::getAmountLevel(),
            'hasParent'     => !empty($date['parent_id']),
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
                return $this->error('赠送数量必须大于1');
            }
            if ($params['notice'] == 1 && !$params['comment']) {
                return $this->error('赠送原因必填');
            }
            try {
//                UserBusiness::change($id, 'amount', $params['amount'], 1, 14, $params['comment']);
                UserBusiness::incr($id, 'amount', $params['amount'], UserBusinessConst::FROM_ADD_SCORE, false, $params['comment']);

                Db::startTrans();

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
            '/system/user/add_amount',
            [
                'data'          => $date,
                'business'      => $business,
                'boxPlayLevels' => UserModel::getBoxPlayLevel(),
                'amountLevels'  => UserModel::getAmountLevel(),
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
            if ($params['amount'] > $business['amount'] + $business['mall_amount']) {
                return $this->error('惩罚数量不能大于用户余额');
            }
            try {
                Db::startTrans();
//                UserBusiness::change($id, 'amount', $params['amount'], 0, 25, $params['comment'], '', true, true);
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
            } catch (\Throwable $exception) {
                Db::rollback();
                error_log_out($exception);
                return $this->error($exception->getMessage());
            }
            return $this->success();
        }
        return view('/system/user/down_amount', ['data' => $date, 'business' => $business]);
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
            if (empty($post['mobile'])) {
                return $this->error('steamID不能为空');
            }

            try {
                $data = [
                    'type'           => $post['type'] ?? 1,
                    'nickname'       => $post['nickname'] ?? ChinaName::getNickname(),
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
            '/system/user/add_user',
            [
                'data'          => $data,
                'userTypes'     => UserModel::getTypeMaps(),
                'boxPlayLevels' => UserModel::getBoxPlayLevel(),
                'amountLevels'  => UserModel::getAmountLevel(),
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
        $userTypes = $this->model::getTypeMaps();
        $statusMap = $this->model::statusMap();

        $where = [];
        $where[] = ['type', 'in', [1, 2]];
        $all = \request()->all();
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
        if (!empty($all['invite_code'])) {
            $where[] = ['user.invite_code', '=', $all['invite_code']];
        }
        if (!empty($all['type'])) {
            $where[] = ['user.type', '=', $all['type']];
        }
        if (isset($all['is_online']) && $all['is_online'] <> '') {
            $where[] = ['user.is_online', '=', $all['is_online']];
        }
        if (isset($all['status']) && $all['status'] <> '') {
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
        if (!empty($all['login_ip'])) {
            $where[] = ['user.login_ip', 'like', $all['login_ip'] . '%'];
        }
        if (!empty($all['transaction_url'])) {
            $where[] = ['business.transaction_url', 'like', $all['transaction_url'] . '%'];
        }
        // 代理用户（列表页显示为橘色的用户）：parent_id=0 且 agent_id>0
        if (!empty($all['is_agent'])) {
            $where[] = ['user.parent_id', '=', 0];
            $where[] = ['user.agent_id', '>', 0];
        }


        //导出逻辑字段和数据
        $title = [
            '用户ID',
            '昵称',
            '用户类型',
            'steamID',
            '邮箱',
            '推广码',
            '累计充值',
//            '累计兑换',
            '当前合计余额',
            '当前Ⓖ币余额',
            '累计获得Ⓖ币',
            '取回金额',
            '背包金额',
            '用户等级',
            '累计邀请充值',
            '邀请等级',
            '是否在线',
            '注册时间',
            '登录时间',
            '状态'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'user_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $this->model->alias('user')
            ->leftJoin('user_business business', 'business.id = user.id')
            ->where($where)
            ->field(
                'user.id,user.nickname,user.avatar,user.email,user.mobile,join_time,user.login_time,user.status,
                user.is_online,user.type,user.invite_code,user.uid,
                business.amount,business.mall_amount,business.total_recharge,business.total_amount,
                business.vip_level,business.total_promotion,business.promotion_level,
                business.recovery_amount,business.total_exchange'
            )
            ->chunk(100, function ($items) use ($myfile, $userTypes, $statusMap) {
                foreach ($items as $key => $value) {
                    $items[$key]['user_type'] = $userTypes[$items[$key]['type']];
                    $items[$key]['total_recharge'] = $items[$key]['total_recharge'] ?? 0;
                    $items[$key]['total_exchange'] = $items[$key]['total_exchange'] ?? 0;
                    $items[$key]['amount'] = CommonConst::displayPrice($items[$key]['amount'] ?? 0);
                    $items[$key]['mall_amount'] = CommonConst::displayPrice($items[$key]['mall_amount'] ?? 0, 2);
                    $items[$key]['total_amount'] = CommonConst::displayPrice($items[$key]['total_amount'] ?? 0);
                    $items[$key]['all_amount'] = round($items[$key]['amount'] + $items[$key]['mall_amount'] ?? 0, 2);;
                    $items[$key]['recovery_amount'] = $items[$key]['recovery_amount'] ?? 0;
                    $items[$key]['bag_amount'] = 0;
                    if ($items[$key]['type'] == 1) {
                        $items[$key]['bag_amount'] = Db::name('user_bag')
                            ->where('user_id', $items[$key]['id'])
                            ->where('take_delivery', '<>', 2)
                            ->where('is_sell', '=', 0)
                            ->sum('goods_price');
                    }

                    $items[$key]['vip_level'] = $items[$key]['vip_level'] ?? 0;
                    $items[$key]['total_promotion'] = $items[$key]['total_promotion'] ?? 0;
                    $items[$key]['promotion_level'] = $items[$key]['promotion_level'] ?? 1;
                    $items[$key]['is_online_str'] = $items[$key]['is_online'] ? '是' : '否';
                    $items[$key]['status_str'] = $statusMap[$items[$key]['status']];
                    $i = $items[$key];
//
                    $data = [
                        $i['uid'],
                        $i['nickname'],
                        $i['user_type'],
                        $i['mobile'],
                        $i['email'],
                        $i['invite_code'],
                        $i['total_recharge'],
//                        $i['total_exchange'],
                        $i['all_amount'],
                        $i['amount'],
                        $i['total_amount'],
                        $i['recovery_amount'],
                        $i['bag_amount'],
                        $i['vip_level'],
                        $i['total_promotion'],
                        $i['promotion_level'],
                        $i['is_online_str'],
                        $i['join_time'],
                        $i['login_time'],
                        $i['status_str']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'join_time', 'desc');
        fclose($myfile);

        return response()->download($file_name, '用户列表' . date('Ymd') . '.csv');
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

        return view('/system/user/reset_pwd', [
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
            '/system/user/batch_add_user',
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
            $update['is_online'] = 0;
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

    public function reset_code()
    {
        $post = request()->get();
        $post['invite_code'] = createCode($post['id']); //推广码
        UserModel::update($post);

        return $this->success();
    }

    /*
     * 删除Steam绑定
     */
    public function del_steam()
    {
        if ('prod' == getenv('app_server')) {
            //return $this->error('生产环境不允许该操作');
        }
        $id = (int)request()->get('id');
        if ($id <= 0) {
            return $this->error('参数错误');
        }
        $deleted = Db::name('user_third')->where('user_id', $id)->delete();
        if (!$deleted) {
            return $this->error('该用户没有Steam绑定记录');
        }
        return $this->success('操作成功！');
    }
}
