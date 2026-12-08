<?php

declare(strict_types=1);

namespace app\admin\controller\battle;

use app\AdminController;
use app\common\model\battle\Battle as BattleModel;
use app\common\model\battle\BattleRankingList;
use app\common\model\battle\BattlesBox as BattlesBoxModel;
use app\common\model\battle\BattlesLog as BattlesLogModel;
use app\common\model\battle\BattlesUser;
use app\common\model\battle\BattlesUser as BattlesUserModel;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxCategory;
use app\common\model\box\BoxOrderLog;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\user\User as UserModel;
use app\Constant\BattleConstant;
use app\Constant\UserConstant;
use support\Response;
use think\facade\Db;

/**
 * Battle
 * 对战管理
 * Class Battle
 */
class Battle extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new BattleModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */
    public function index()
    {
        $typeArray = BattleConstant::$gameMODEArr;
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($all['uid'])) {
                $where[] = ['battle.user_id', 'in', $all['uid']];
            }
            if (!empty($all['join_uid'])) {
                $_battlesIds = BattlesUser::where('user_id', $all['join_uid'])->column('battles_id');
                if (count($_battlesIds)) {
                    $where[] = ['battle.id', 'in', array_unique($_battlesIds)];
                } else {
                    $where[] = ['battle.id', '=', 9999999999];
                }
            }

            if (!empty($all['is_winner'])) {
                $battlesIds = BattlesUser::where('is_homeowner', 1)
                    ->where('is_winner', $all['is_winner'])
                    ->column('battles_id');
                $where[] = ['battle.id', 'in', array_unique($battlesIds)];
            }
            if (!empty($all['order_no'])) {
                $where[] = ['order_no', '=', $all['order_no']];
            }
            if (!empty($all['battle_type'])) {
                $where[] = ['type', '=', $all['battle_type']];
            }
            if (!empty($all['status'])) {
                $where[] = ['status', '=', $all['status']];
            }

            if (!empty($all['create_time'])) {
                $create_time = explode(' - ', $all['create_time']);
                $where[] = ['battle.create_time', 'between', [$create_time[0], $create_time[1]]];
            }

            $with = [
                'user',
                'userlist'
            ];

            $count = $this->model->alias('battle')
                ->with($with)
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if (!empty($field) && !empty($order)) {
                $sort = $field;
            } else {
                $sort  = 'status asc, id desc';
                $order = '';
            }

            $list = $this->model->alias('battle')
                ->with($with)
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['uid'] = $item['user']['uid'] ?? '--';
                $item['nickname'] = $item['user']['nickname'] ?? '--';
                $item['user_type'] = $item['user']['type'] ?? '--';
                $item['battle_type'] = $typeArray[$item['type']];

                if (!in_array($item['status'], [3,4])) {
                    $item['update_time'] = '--';
                }
                $item['is_winner'] = 0;
                if (in_array($item['status'], [3])) {
                    foreach ($item['userlist'] as $user) {
                        if ($item['user_id'] == $user['user_id']) {
                            $item['is_winner'] =  $user['is_winner'];
                            break;
                        }
                    }
                }
                $item['battle_amount'] = Db::name('battles_log')->where('battles_id', $item['id'])->sum('goods_price');
                unset($item['user'], $item['userlist']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/battle/battle/index',
            [
                'typeArray' => $typeArray,
            ]
        );
    }

    /**
     * 添加
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            if ($this->dataLimit) {
                $post[$this->dataLimitField] = request()->adminInfo['id'];
            }

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        return $this->view(
            '/battle/battle/add',
            [
                'data' => $this->getTableFields(),
            ]
        );
    }


    /**
     * 编辑资源
     * @return Response|void
     */
    public function edit()
    {
        $id = input('id');
        $data = $this->model->find($id);

        // 限制数据调用
        if (
            !$this->auth->SuperAdmin() && $this->dataLimit
            && in_array($this->dataLimitField, $this->model->getFields())
        ) {
            if ($data[$this->dataLimitField] != request()->adminInfo['id']) {
                return $this->error('没有权限');
            }
        }

        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        return $this->view('/battle/battle/add', [
            'data' => $data,
        ]);
    }

    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        if (!$data) {
            return $this->error('该对战不存在或者已被删除');
        }
        $rollUser = Db::name('battles_user')->where('battles_id', $post['id'])->find();
        if ($rollUser) {
            return $this->error('该对战有参与者，暂时无法删除');
        }
        $rollLog = Db::name('battles_log')->where('battles_id', $post['id'])->find();
        if ($rollLog) {
            return $this->error('该对战有记录，暂时无法删除');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    /*
     * 对战房的箱子
     */
    public function box()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $battles_id = input('battles_id', '');
            $where = $this->buildSelectParams();

            if (!empty($battles_id)) {
                if (!is_numeric($battles_id)) {
                    return $this->error('箱子ID必需为数字');
                }
                $where[] = ['bb.battles_id', '=', $battles_id];
            }

            $model = new BattlesBoxModel();
            $count = $model->alias('bb')
                ->leftJoin('box', 'box.id = bb.box_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'id';
                $order = 'asc';
            }
            $list = $model->alias('bb')
                ->leftJoin('box', 'box.id = bb.box_id')
                ->where($where)
                ->field('bb.id,bb.box_id,bb.battles_id,box.discount_price as box_price,bb.create_time,
                box.name as box_name,box.image as box_image,box.game_mode,box.battle_category')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $getCategoryArray = BoxCategory::getCategoryArray(2);
            foreach ($list as &$item) {
                $item['box_image'] = cdnurl($item['box_image']);
                $item['category_name'] = $getCategoryArray[$item['battle_category']] ?? '--';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $battle = $this->model->find(input('battles_id'));
        return $this->view(
            '/battle/battle/box',
            [
                'battles_id'   => (int)input('battles_id') ?? '',
                'battle'      => $battle,
            ]
        );
    }

    /*
     * ROLL房-参与人员
     */
    public function users()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $battles_id = input('battles_id', '');

//            $where = $this->buildSelectParams();
            $where = [];
            if (!empty($battles_id)) {
                if (!is_numeric($battles_id)) {
                    return $this->error('对战ID必需是数字');
                }
                $where[] = ['battles_id', '=', $battles_id];
            }

            $with = [
                'battle',
                'user',
                'log',
            ];

            $model = new BattlesUserModel();
            $count = $model
                ->with($with)
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            $list = $model
                ->with($with)
                ->where($where)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_id'] = $item['user']['id'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['user_avatar'] = isset($item['user']) ? cdnurl($item['user']['avatar']) : '';
                $item['user_type'] = $item['user']['type'] ?? 1;
                $item['battle_type'] = $item['battle']['type'] ?? '--';
                $item['battle_curr_amount'] = 0;
                if (isset($item['log']) && count($item['log'])) {
                    $logs = $item['log'];
                    foreach ($logs as $key => $log) {
                        if ($item['user_id'] <> $log['user_id']) {
                            unset($logs[$key]);
                        }
                    }
                    $item['battle_curr_amount'] = array_sum(array_column($logs, 'goods_price'));
                    $item['battle_curr_amount'] = round($item['battle_curr_amount'], 2);

                    unset($item['log']);
                }
                unset($item['user'], $item['battle']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $battle = $this->model->find(input('battles_id'));
        return $this->view(
            '/battle/battle/users',
            [
                'battles_id'   => (int)input('battles_id') ?? '',
                'battle'      => $battle,
                'UserTypeArray' => UserModel::getTypeMaps(),
            ]
        );
    }

    /**
     * 对战记录
     */
    public function log()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $battles_id = input('battles_id', '');

            //$where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($battles_id)) {
                if (!is_numeric($battles_id)) {
                    return $this->error('对战ID必需为数字');
                }
                $where[] = ['battles_id', '=', $battles_id];
            }

            if (!empty($all['battle_no'])) {
                $battleIds = $this->model::where('order_no', $all['battle_no'])->column('id');
                $where[] = ['battles_id', 'in', $battleIds];
            }

            if (!empty($all['user_id'])) {
                $userIds = UserModel::where('id', $all['user_id'])->column('id');
                $where[] = ['battles_log.user_id', 'in', $userIds];
            }

            if (!empty($all['current_bout'])) {
                $where[] = ['current_bout', '=', $all['current_bout']];
            }

            if (!empty($all['box_id'])) {
                $where[] = ['box_id', '=', $all['box_id']];
            }

            if (isset($all['goods_name'])) {
                $_goodsIds = GoodsModel::where('name', 'like', '%' . $all['goods_name'] . '%')->column('id');
                $where[] = ['goods_id', 'in', array_unique($_goodsIds)];
            }

            if (!empty($all['create_time'])) {
                $create_time = explode(' - ', $all['create_time']);
                $where[] = ['battles_log.create_time', 'between', [$create_time[0], $create_time[1]]];
            }

            $with = [
                'battle',
                'user',
                'goods',
                'box',
            ];
            $model = new BattlesLogModel();
            $count = $model
                ->withJoin($with, 'left')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = 'battles_log' . $field;
            } else {
                $sort = 'battles_log.id';
                $order = 'desc';
            }

            $list = $model
                ->withJoin($with, 'left')
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_id'] = $item['user']['id'] ?? '--';
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $item['user_avatar'] = isset($item['user']) ? cdnurl($item['user']['avatar']) : '';
                $item['user_type'] = $item['user']['type'] ?? 1;
                $item['battle_no'] = $item['battle']['order_no'] ?? '--';
                $item['battle_type'] = $item['battle']['type'] ?? '--';
                $item['goods_name'] = $item['goods']['name'] ?? '--';
                $item['goods_image'] = $item['goods']['image'] ? cdnurl($item['goods']['image']) : '';
                $item['box_name'] = $item['box']['name'] ?? '--';
                $item['box_price'] = $item['box']['discount_price'] ?? 0;
                $item['box_status'] = $item['box']['status'] ?? 1;
                unset($item['user'], $item['battle'], $item['goods'], $item['box']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/battle/battle/log',
            [
                'battles_id' => (int)input('battles_id') ?? '',
                'boxList' => BoxModel::list([3]),
            ]
        );
    }

    /**
     * 复制
     */
    public function copy()
    {
        $post = \request()->post();
        $data = $this->model->find($post['battles_id'])->toArray();
        if (!$data) {
            return $this->error('该对战不存在或者已被删除');
        }

        try {
            Db::startTrans();
            $battlesBoxModel = new BattlesBoxModel();
            $boxs = $battlesBoxModel->where('battles_id', $data['id'])->select()->toArray();
            unset($data['id'], $data['create_time'], $data['update_time'], $data['status'], $data['current_bout']);

            $robotIds = UserModel::where('type', 3)->where('status', UserConstant::STATUS_NORMAL)->column('id');
            $robotKey = array_rand($robotIds);
            $data['user_id'] = $robotIds[$robotKey];
            $data['join_num'] = 0;
            $data['status'] = 1;
            $battlesId = $this->model->insertGetId($data);
            foreach ($boxs as &$box) {
                $box['battles_id'] = $battlesId;
                unset($box['id'], $box['create_time'], $box['update_time']);
            }
            $battlesBoxModel->insertAll($boxs);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('复制成功！');
    }

    /**
     * 对战排行榜
     */
    public function rank()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

            //$where = $this->buildSelectParams();
            $where = [];
            $all =  \request()->all();
            if (!empty($all['uid'])) {
                $userIds = UserModel::where('id', $all['uid'])->column('id');
                $where[] = ['user_id', 'in', $userIds];
            }

            if (!empty($all['date'])) {
                $where[] = ['date', '=', $all['date']];
            }

            $with = [
                'user',
            ];
            $model = new BattleRankingList();
            $count = $model
                ->withJoin($with, 'left')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'date desc, integral desc';
//                $order = 'desc';
            }

            $list = $model
                ->withJoin($with, 'left')
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['avatar'] = cdnurl($item['avatar']);
                $item['user_uid'] = $item['user']['uid'] ?? '--';
                $item['lose_times'] = $item['lose_times'] ?? 0;
                $item['win_times'] = $item['win_times'] ?? 0;
                unset($item['user']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/battle/battle/rank',
            []
        );
    }
}
