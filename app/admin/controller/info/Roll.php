<?php

declare(strict_types=1);

namespace app\admin\controller\info;

use app\admin\service\RollService;
use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\ConstDefined\GoodsConst;
use app\common\model\user\User as UserModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use app\Constant\RollConstant;
use support\Response;
use think\facade\Cache;
use Webman\Http\Request;
use app\common\model\roll\Roll as RollModel;
use app\common\model\roll\RollGoods as RollGoodsModel;
use app\common\model\roll\RollGoodsMiddle as RollGoodsMiddleModel;
use app\common\model\roll\RollUser as RollUserModel;
use app\common\model\roll\RollLog as RollLogModel;
use think\facade\Db;

/**
 * Roll
 * ROLL房管理
 * Class Roll
 */
class Roll extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new RollModel();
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
            $status = input('status', 999);

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['roll_name'])) {
                $where[] = ['roll_name', 'like', '%' . $all['roll_name'] . '%'];
            }
            if (!empty($all['roll_type'])) {
                $where[] = ['roll_type', '=', $all['roll_type']];
            }
            if ($status <> 999) {
                $where[] = ['status', '=', $status];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if (!empty($field) && !empty($order)) {
                $sort = $field;
            } else {
//                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
//                $order = 'asc';
                $sort = 'status asc, id desc';
                $order = '';
            }
            $subQuery = $this->model->field('id')->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)
                ->order($sort, $order)
                ->select()
                ->toArray();

            $typeArray = $this->model::getTypeMaps();
            foreach ($list as &$item) {
                $item['roll_type'] = $typeArray[$item['roll_type']];
                $item['image'] = cdnurl($item['image']);

                //同步roll信息（总价值、饰品数量）
                if ($item['status'] == RollConstant::STATUS_ONGOING && $item['is_price_change'] == 1) {
                    $data = ['id' => $item['id']];
                    mq_sync_publish(
                        \process\workbunny\rabbitmq\SyncRollDateBuilderDelayed::instance(),
                        json_encode($data),
                        ['user_id' => 0, 'action' => 'sync_roll_date'],
                        ['x-delay' => 500]
                    );
                }
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/roll/index',
            [
                'typeMaps' => $this->model::getTypeMaps(),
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
//            $post = $this->insert_before($post);
            if ($this->dataLimit) {
                $post[$this->dataLimitField] = request()->adminInfo['id'];
            }

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if ($post['roll_type'] == 0) {
                $post['roll_type'] = 1;
                $post['image'] = config('site.default_roll_img');
            }
            if ($post['roll_type'] == 2 && empty($post['anchor_id'])) {
                return $this->error('请选择roll房的主播');
            }

            $post['reg_start_time'] = empty($post['reg_start_time']) ? null : $post['reg_start_time'];
            $post['reg_end_time'] = empty($post['reg_end_time']) ? null : $post['reg_end_time'];
            if ($post['limit_start_time'] > $post['limit_end_time']) {
                return $this->error('开始时间设置错误，开始时间不能早于结束时间');
            }
            if ($post['limit_end_time'] < datetime()) {
                return $this->error('结束时间设置错误，结束时间不能晚于当前时间');
            }
            $post['lottery_time'] = $post['limit_end_time'];
            //粉丝群
            if (empty($post['fan_base_url'])) {
                $post['fan_base_url'] = get_site_config('web_qq_qun');
            }

            $this->status = $this->model->create($post);
            if ($this->status) {
                //设置人数限制
                $redis = cache_handler();
                $redis->set('RollUserKey:' . $this->status->id, 0);
            }

            return $this->status ? $this->success() : $this->error();
        }
        $anchors = UserModel::where('type', 2)->where('status', 1)->field('id,nickname,avatar')->select()->toArray();
        $data = $this->getTableFields();
        // 多语言字段回显（并补齐 langArr 语言 key）
        foreach (['name_json', 'remark_json', 'rule_txt_json'] as $jsonField) {
            $data[$jsonField] = CommonConst::langRows($data[$jsonField] ?? '');
        }
        return $this->view(
            'info/roll/add',
            [
                'data'        => $data,
                'statusList'  => $this->model::getStatusList(),
                'showList'    => $this->model::getShowList(),
                'typeMaps'    => $this->model::getTypeMaps(),
                'anchors'     => $anchors,
                'default_img' => config('site.default_roll_img'),
                'cdnurl'      => getenv('cdn_url'),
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
        if (!$this->auth->SuperAdmin() && $this->dataLimit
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
            if ($data['status'] == 3) {
                return $this->error('ROLL房结束，不支持再次编辑');
            }
            if ($post['roll_type'] == 0) {
                $post['roll_type'] = 1;
                $post['image'] = config('site.default_roll_img');
            }
            if ($post['roll_type'] == 2 && empty($post['anchor_id'])) {
                return $this->error('请选择roll房的主播');
            }
            $post['reg_start_time'] = empty($post['reg_start_time']) ? null : $post['reg_start_time'];
            $post['reg_end_time'] = empty($post['reg_end_time']) ? null : $post['reg_end_time'];

            if ($post['limit_start_time'] >= $post['limit_end_time']) {
                return $this->error('开始时间设置错误，开始时间不能早于结束时间');
            }
            if ($post['limit_end_time'] < datetime()) {
                return $this->error('结束时间设置错误，结束时间不能晚于当前时间');
            }
            $post['lottery_time'] = $post['limit_end_time'];

            //粉丝群
            if (empty($post['fan_base_url'])) {
                $post['fan_base_url'] = get_site_config('web_qq_qun');
            }
            if ($post['is_show'] == 1) {
                $goods_num = RollGoodsModel::where('roll_id', $data['id'])->count();
                if ($goods_num < 2) {
                    return $this->error('请添加ROLL房饰品，不少于2件');
                } elseif (in_array($post['status'], [0, 1]) && strtotime($post['limit_start_time']) < time()) {
                    $post['status'] = 2;

//                    //推送roll房消息
//                    $rollService = new RollService();
//                    $rollService->socketNoticeRoll($data['id']);

//                    $rollService->socketNotice($data['id']);
                } elseif ($post['is_show'] <> $data['is_show'] && $data['status'] == 2) {
                    //推送roll房消息
//                    $rollService = new RollService();
//                    $rollService->socketNoticeRoll($data['id']);
//
//                    $rollService->socketNotice($data['id']);
                }
            } elseif ($post['is_show'] == 0 && $post['is_show'] <> $data['is_show'] && $data['status'] == 2) {
//                //推送roll房消息
//                $rollService = new RollService();
//                $rollService->socketNoticeRoll($data['id'], 0);
//
//                $rollService->socketNotice($data['id'], '', 0);
            }

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        $anchors = UserModel::where('type', 2)->where('status', 1)->field('id,nickname,avatar')->select()->toArray();
        // 解析多语言 JSON 字段为键值对供表单回显（并补齐 langArr 语言 key）
        foreach (['name_json', 'remark_json', 'rule_txt_json'] as $jsonField) {
            $data[$jsonField] = CommonConst::langRows($data[$jsonField] ?? '');
        }
        return $this->view('/info/roll/add', [
            'data'        => $data,
            'statusList'  => $this->model::getStatusList(),
            'showList'    => $this->model::getShowList(),
            'typeMaps'    => $this->model::getTypeMaps(),
            'anchors'     => $anchors,
            'default_img' => config('site.default_roll_img'),
            'cdnurl'      => getenv('cdn_url'),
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
            return $this->error('该ROLL房不存在或者已被删除');
        }
        $rollUser = Db::name('roll_user')->where('roll_id', $post['id'])->find();
        if ($rollUser) {
            return $this->error('该ROLL房有参与者，暂时无法删除');
        }
        $rollLog = Db::name('roll_log')->where('roll_id', $post['id'])->find();
        if ($rollLog) {
            return $this->error('该ROLL房有开奖记录，暂时无法删除');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    /**
     * 某场中奖记录
     */
    public function log()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $roll_id = input('roll_id', '');
            //$where = $this->buildSelectParams();

            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['rl.user_id', '=', (int)$all['user_id']];
            }
            if (!empty($all['uid'])) {
                $where[] = ['rl.user_id', 'in', $all['uid']];
            }

            if (!empty($roll_id)) {
                if (!is_numeric($roll_id)) {
                    return $this->error('盒子ID请输入数字');
                }
                $where[] = ['rg.roll_id', '=', $roll_id];
            }

            $model = new RollLogModel();
//            $count = $model->alias('log')
//                ->leftJoin('roll', 'log.roll_id = roll.id')
//                ->leftJoin('goods', 'log.goods_id = goods.id')
//                ->leftJoin('user', 'user.id = log.user_id')
//                ->where($where)
//                ->count();
            $count = Db::name('roll_goods')->alias('rg')->where('rg.roll_id', $roll_id)
                ->alias('rg')
                ->join('goods goods', 'goods.id = rg.goods_id')
                ->join('roll r', 'r.id = rg.roll_id')
                ->join('roll_log rl', 'rl.roll_id = rg.roll_id and rl.goods_id=rg.goods_id AND rl.roll_goods_id = rg.id')
                ->join('user u', 'u.id = rl.user_id')
                ->where($where)
                ->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

//            $list = $model->alias('log')
//                ->leftJoin('roll', 'log.roll_id = roll.id')
//                ->leftJoin('goods', 'log.goods_id = goods.id')
//                ->leftJoin('user', 'user.id = log.user_id')
//                ->where($where)
//                ->field('log.id,log.user_id,log.create_time,roll.roll_name,
//                user.uid,user.nickname as user_name,goods.name as goods_name,goods.pay_price as pay_price')
//                ->limit($limit)
//                ->page($page)
//                ->order('')
//                ->select()
//                ->toArray();
            $list = Db::name('roll_goods')->alias('rg')->where('rg.roll_id', $roll_id)
                ->alias('rg')
                ->join('goods goods', 'goods.id = rg.goods_id')
                ->join('roll r', 'r.id = rg.roll_id')
                ->join('roll_log rl', 'rl.roll_id = rg.roll_id and rl.goods_id=rg.goods_id AND rl.roll_goods_id = rg.id')
                ->join('user u', 'u.id = rl.user_id')
                ->field(
                    '
            goods.name as goods_name,goods.pay_price as pay_price,
            u.avatar,u.nickname as user_name,rl.id,rl.user_id,rl.create_time,rl.roll_goods_price,r.roll_name,u.uid'
                )
                ->page($page)
                ->limit($limit)
                ->where($where)
                ->order('goods.show_price desc,rg.id desc')
                ->select()
                ->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/roll/log',
            [
                'roll_id' => (int)input('roll_id') ?? '',
            ]
        );
    }

    /*
     * ROLL房的饰品
     */
    public function goods()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $roll_id = input('roll_id', '');
            $where = $this->buildSelectParams();

            if (!empty($roll_id)) {
                if (!is_numeric($roll_id)) {
                    return $this->error('盒子ID请输入数字');
                }
                $where[] = ['rg.roll_id', '=', $roll_id];
            }

            $model = new RollGoodsModel();
            $count = $model->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'goods.show_price';
                $order = 'desc';
            }
            $list = $model->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where($where)
                ->field(
                    'rg.id,rg.goods_id,rg.roll_id,rg.is_recommend,rg.goods_color,rg.num,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.pay_price,goods.original_price'
                )
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods_image']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $roll = $this->model->find(input('roll_id'));
        return $this->view(
            '/info/roll/goods',
            [
                'roll_id'   => (int)input('roll_id') ?? '',
                'roll'      => $roll,
                'colorMaps' => GoodsConst::getColorText(),
            ]
        );
    }

    /**
     * ROLL房饰品-添加
     */
    public function goods_add()
    {
        $post = \request()->post();
        $goods_ids = $post['goods_ids'];
        $addTimes = $post['addTimes'] ?? 1;
        if (!count($goods_ids)) {
            return $this->error('参数错误');
        }
        $roll = $this->model->find($post['roll_id']);
        if (!$roll) {
            return $this->error('该ROLL房不存在或者已被删除');
        }
        if ($roll['status'] == 3) {
            return $this->error('ROll房已结束，不能删除饰品');
        }
        try {
            Db::startTrans();
            $rollGoodsModel = new RollGoodsModel();
            $insertGoods = [];
            $insertGoodsM = [];
            $updateGoodsM = [];
            $goods = Db::name('goods')->where('id', 'in', $goods_ids)->column('color', 'id');
            $goodsIds = RollGoodsModel::where('roll_id', $post['roll_id'])->column('goods_id');
            $goodsNums = RollGoodsModel::where('roll_id', $post['roll_id'])->column('num', 'goods_id');
            $goods_Ids = RollGoodsModel::where('roll_id', $post['roll_id'])->column('id', 'goods_id');
            foreach ($goods_ids as $goods_id) {
                if (!in_array($goods_id, $goodsIds)) {
                    $insertGoods[] = [
                        'roll_id'     => $post['roll_id'],
                        'goods_id'    => $goods_id,
                        'num'         => $addTimes,
                        'goods_color' => $goods[$goods_id]
                    ];
                }
            }
            $rollGoodsModel->insertAll($insertGoods);

            Db::commit();

            $goods_num = $rollGoodsModel->where('roll_id', $post['roll_id'])->count();
            $totalPrice = $rollGoodsModel->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where('roll_id', $post['roll_id'])
                ->sum('show_price');

            $this->model->where(['id' => $post['roll_id'],])
                ->update([
                    'total_value'     => $totalPrice,
                    'goods_num'       => $goods_num,
                    'is_price_change' => 0,
                ]);

            if ($roll['is_show'] && $roll['status'] == 2) {
                //推送roll房消息
                $rollService = new RollService();
                $rollService->socketNotice($roll['id']);

                $rollService->socketNoticeRoll($roll['id']);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功，请重新调整ROLL房！');
    }

    /**
     * ROLL房饰品-编辑
     */
    public function goods_edit()
    {
        $post = \request()->post();
        $model = new RollGoodsModel();
        $goods = $model::find($post['id']);
        if (!$goods) {
            return $this->error('该饰品不存在或者已被删除');
        }
        if (!in_array($post['field'], ['goods_color', 'is_recommend', 'num'])) {
            return $this->error('更新参数错误');
        }
        $roll = $this->model->find($goods['roll_id']);
        if (!$roll) {
            return $this->error('该ROLL房不存在或者已被删除');
        }
        if ($roll['status'] == 3) {
            return $this->error('ROll房已结束，不能编辑饰品');
        }
        try {
            Db::startTrans();
            $rollGoods = new RollGoodsModel();
            if ($post['field'] != 'num') {
                $model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);
            } else {
                if (intval($post['value']) <= 0) {
                    return $this->error('该饰品数量必需大于0');
                }
                $model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);
                if ($goods['num'] < $post['value']) {
                    $addTimes = $post['value'] - $goods['num'];
                    $insertGoods = [];
                    for ($i = 1; $i <= (int)$addTimes; $i++) {
                        $insertGoods[] = [
                            'roll_id'  => $goods['roll_id'],
                            'goods_id' => $goods['goods_id'],
                        ];
                    }
                    $rollGoods->insertAll($insertGoods);
                } elseif ($goods['num'] > $post['value']) {
                    $addTimes = $goods['num'] - $post['value'];
                    $delIds = $rollGoods->where('roll_id', $goods['roll_id'])
                        ->where('goods_id', $goods['goods_id'])
                        ->limit($addTimes)
                        ->order('id desc')
                        ->column('id');

                    RollUserModel::where('roll_id', $goods['roll_id'])
                        ->whereIn('selected_goods_id', $delIds)
                        ->update(['selected_goods_id' => 0]);
                    //删除饰品
                    $rollGoods->whereIn('id', $delIds)->delete();
                }
            }

            Db::commit();

            //更新饰品信息
            if ($post['field'] == 'num') {
                $goods_num = RollGoodsModel::where('roll_id', $goods['roll_id'])->count();
                $totalPrice = RollGoodsModel::alias('rg')
                    ->leftJoin('goods', 'goods.id = rg.goods_id')
                    ->where('roll_id', $goods['roll_id'])
                    ->sum('show_price');
                $this->model->where(['id' => $goods['roll_id'],])
                    ->update([
                        'total_value'     => $totalPrice,
                        'goods_num'       => $goods_num,
                        'is_price_change' => 0,
                    ]);

                if ($roll['is_show'] && $roll['status'] == 2) {
                    //推送roll房消息
                    $rollService = new RollService();
                    $rollService->socketNotice($roll['id']);

                    $rollService->socketNoticeRoll($roll['id']);
                }
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * ROLL房饰品-删除
     */
    public function goods_del()
    {
        $post = \request()->post();
        $model = new RollGoodsModel();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $roll = $this->model->find($data['roll_id']);
        if ($roll['status'] == 3) {
            return $this->error('ROll房已结束，不能删除饰品');
        }
        try {
            Db::startTrans();
            $model->where(['id' => $data['id'],])->delete();

            //处理指定数据
            $ids = RollGoodsModel::where('goods_id', $data['goods_id'])
                ->where('roll_id', $data['roll_id'])
                ->column('id');

            RollUserModel::where('roll_id', $data['roll_id'])
                ->whereIn('selected_goods_id', $ids)
                ->update(['selected_goods_id' => 0]);
            //删除饰品
            RollGoodsModel::where('goods_id', $data['goods_id'])->where('roll_id', $data['roll_id'])->delete();
            $goods_num = RollGoodsModel::where('roll_id', $data['roll_id'])->count();
            $totalPrice = RollGoodsModel::alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where('roll_id', $data['roll_id'])
                ->sum('show_price');
            $this->model->where(['id' => $data['roll_id'],])
                ->update([
                    'total_value'     => $totalPrice,
                    'goods_num'       => $goods_num,
                    'is_price_change' => 0,
                ]);
            Db::commit();

            if ($roll['is_show'] && $roll['status'] == 2) {
                //推送roll房消息
                $rollService = new RollService();
                $rollService->socketNotice($roll['id']);

                $rollService->socketNoticeRoll($roll['id']);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * ROLL房饰品-添加列表
     */
    public function add_goods_list()
    {
        $model = new GoodsModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $roll_id = input('roll_id');

            $field = input('field', '');
            $order = input('order', '');
            //            $where = $this->buildSelectParams();
            $where = [['is_jkb', '=', 0], ['is_del', '=', 0]];
            //排除已禁用分类下的饰品
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $all = \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', '%' . $all['name'] . '%'];
            }
            if (!empty($all['category_id'])) {
                $where[] = ['category_id', '=', $all['category_id']];
            }
            if (!empty($all['exterior'])) {
                $where[] = ['exterior', '=', $all['exterior']];
            }
            if (!empty($all['quality'])) {
                $where[] = ['quality', '=', $all['quality']];
            }
            if (!empty($all['color'])) {
                $where[] = ['color', '=', $all['color']];
            }
            if (!empty($all['price_min']) && empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (!isset($all['price_min']) && !empty($all['price_max'])) {
                return $this->error('最小价、最大价必需一起搜索');
            }
            if (isset($all['price_min']) && isset($all['price_max'])) {
                if ($all['price_min'] > $all['price_max']) {
                    return $this->error('最小价不能大于最大价');
                }
                $where[] = ['show_price', 'between', [$all['price_min'], $all['price_max']]];
            }

            $goodsIds = RollGoodsModel::where('roll_id', $roll_id)->column('goods_id');
            $count = $model->where($where)
                ->where('status', 1)
                ->whereNotIn('id', $goodsIds)
                ->where('status', 1)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'on_sale_stock';
                $order = 'desc';
            }
            $list = $model->where($where)
                ->where('status', 1)
                ->whereNotIn('id', $goodsIds)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $categoryArray = GoodsCategoryModel::getCategoryArray();
            $exteriorArray = $model::getExterior();
            $qualityArray = $model::getQuality();
            $colorArray = $model::getColor();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['category_name'] = $categoryArray[$item['category_id']] ?? '';
                $item['exterior_str'] = $exteriorArray[$item['exterior']] ?? '';
                $item['quality_str'] = $qualityArray[$item['quality']] ?? '';
                $item['color_str'] = $colorArray[$item['color']] ?? '';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/roll/add_goods_list',
            [
                'categoryArray' => GoodsCategoryModel::list(),
                'exteriorArray' => $model::getExterior(),
                'qualityArray'  => $model::getQuality(),
                'colorArray'    => $model::getColor(),
                'roll_id'       => (int)input('roll_id') ?? '',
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
            $field = input('field', '');
            $order = input('order', '');
            $roll_id = input('roll_id', '');

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($roll_id)) {
                if (!is_numeric($roll_id)) {
                    return $this->error('ROLL房ID请输入数字');
                }
                $where[] = ['r.roll_id', '=', $roll_id];
            }

            if (!empty($all['uid'])) {
                $where[] = ['r.user_id', '=', $all['uid']];
            }

            $count = Db::name('roll_user')->alias('r')
                ->join('user u', 'r.user_id = u.id')
                ->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            $sort = 'r.id';
            $order = 'desc';
            $list = Db::name('roll_user')
                ->alias('r')
                ->join('user u', 'r.user_id = u.id')
                ->where($where)
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->field('r.*,u.avatar,u.nickname,u.type')
                ->select()
                ->toArray();

            $goodsNameArr = RollGoodsModel::getGoodsNameArr($roll_id);
            foreach ($list as &$item) {
                $item['user_avatar'] = cdnurl($item['avatar']);
                if ($item['selected_goods_id'] > 0) {
                    $item['selected_goods_name'] = $goodsNameArr[$item['selected_goods_id']] ?? '';
                }
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $roll = $this->model->find(input('roll_id'));
        dump(RollGoodsModel::getRollGoodsList(input('roll_id')));
        return $this->view(
            '/info/roll/users',
            [
                'roll_id'       => (int)input('roll_id') ?? '',
                'roll'          => $roll,
                'colorMaps'     => RollGoodsModel::getColorMaps(),
                'UserTypeArray' => UserModel::getTypeMaps(),
                'goodsList'     => RollGoodsModel::getRollGoodsList(input('roll_id')),
            ]
        );
    }

    /**
     * ROLL房-添加参与人员
     */
    public function users_add()
    {
        $post = \request()->post();
        $user_ids = $post['user_ids'];
        if (!count($user_ids)) {
            return $this->error('参数错误');
        }
        $roll = $this->model->find($post['roll_id']);
        if (!$roll) {
            return $this->error('该ROLL房不存在或者已被删除');
        }
        if ($roll['status'] == 3 || $roll['status'] == 4) {
            return $this->error('ROll房已结束，不能添加人员');
        }
        if (strtotime($roll['limit_end_time']) - time() <= 60 * 5) {
            return $this->error('结束前5分钟，不能添加人员');
        }
        $redis = cache_handler();
        $users_num = $redis->get('RollUserKey:' . $roll['id']);
        if ($roll['limit_user_num'] > 0 && $roll['limit_user_num'] < ($users_num + count($user_ids))) {
            return $this->error('该ROLL房超过限制人数(' . $roll['limit_user_num'] . ')');
        } else {
            $redis->set('RollUserKey:' . $roll['id'], intval($users_num + count($user_ids)));
        }

        try {
            Db::startTrans();
            $model = new RollUserModel();
            $updateUsers = [];
            foreach ($user_ids as $user_id) {
                $updateUsers[] = [
                    'roll_id' => $post['roll_id'],
                    'user_id' => $user_id,
                ];
            }
            $model->insertAll($updateUsers);

            $users_num = $model->where('roll_id', $post['roll_id'])->count();
            $this->model->where(['id' => $post['roll_id'],])
                ->update(['users_num' => $users_num,]);

            if ($roll['is_show'] && $roll['status'] == 2) {
                //推送roll房消息
                $rollService = new RollService();
                $rollService->socketNotice($roll['id']);

                $rollService->socketNoticeRoll($roll['id']);
            }
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('添加成功，请重新调整ROLL房！');
    }

    /**
     * ROLL房-编辑参与人员
     */
    public function users_edit()
    {
        $post = \request()->post();
        $model = new RollUserModel();
        $users = $model::find($post['id']);
        if (!$users) {
            return $this->error('该用户不存在或者已被删除');
        }
        if (!in_array($post['field'], ['selected_goods_id'])) {
            return $this->error('更新参数错误');
        }
        $exist = $model->where('roll_id', $users['roll_id'])->where('selected_goods_id', $post['value'])->count();
        if ($exist && $post['value']) {
            return $this->error('该饰品已被指导，请换其他饰品');
        }
        try {
            Db::startTrans();
            $model->where('id', $post['id'])->update([$post['field'] => $post['value'],]);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * ROLL房-删除参与人员
     */
    public function users_del()
    {
        $post = \request()->post();
        $model = new RollUserModel();
        $data = $model->find($post['id']);
        if (!$data) {
            return $this->error('该饰品不存在或者已被删除');
        }
        $roll = $this->model->find($data['roll_id']);
        if ($roll['status'] == 3 || $roll['status'] == 4) {
            return $this->error('ROll房已结束，不能删除人员');
        }
        if (strtotime($roll['limit_end_time']) - time() <= 60 * 5) {
            return $this->error('结束前5分钟，不能删除人员');
        }
        $redis = cache_handler();
        $users_num = $redis->get('RollUserKey:' . $roll['id']);
        if ($roll['limit_user_num'] > 0 && ($users_num - 1) <= 0) {
            $redis->set('RollUserKey:' . $roll['id'], 0);
        } else {
            $redis->decr('RollUserKey:' . $roll['id']);
        }
        try {
            Db::startTrans();
            $model->where(['id' => $post['id'],])->delete();
            $this->model->where(['id' => $data['roll_id'],])
                ->dec('users_num')->update();

            //发送socket
            if ($roll['is_show'] && $roll['status'] == 2) {
                //推送roll房消息
                $rollService = new RollService();
                $rollService->socketNotice($roll['id'], $data['user_id']);

                $rollService->socketNoticeRoll($roll['id']);
            }
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }

    /**
     * ROLL房人员-添加列表
     */
    public function add_users_list()
    {
        $model = new UserModel();
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $roll_id = input('roll_id');

//            $where = $this->buildSelectParams();
            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $userIds = UserModel::where('id', $all['user_id'])->column('id');
                $where[] = ['user.id', 'in', $userIds];
            }
            if (!empty($all['type'])) {
                $where[] = ['user.type', '=', $all['type']];
            }
            if (!empty($all['name'])) {
                $where[] = ['user.nickname', 'like', $all['name'] . '%'];
            }

            //获取已加入房间的用户ID
            $userIds = RollUserModel::where('roll_id', $roll_id)->column('user_id');

            $model = new UserModel();
            $count = $model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)
                ->whereNotIn('user.id', $userIds)
                ->where('user.status', 1)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;

            $list = $model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)
                ->whereNotIn('user.id', $userIds)
                ->where('user.status', 1)
                ->field(
                    'user.id,user.id as user_id,user.nickname,user.avatar,join_time,user.login_time,user.status,user.is_online,user.type,
                business.amount,business.mall_amount,business.total_recharge,business.total_amount,
                business.total_promotion'
                )
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as $key => $value) {
                $list[$key]['avatar'] = cdnurl($value['avatar']);
                $list[$key]['mall_amount'] = $value['mall_amount'] ?? 0;
                $list[$key]['amount'] = $value['amount'] ?? 0;
                Cache::has('online:' . $value['id']) && $list[$key]['online'] = Cache::get('online:' . $value['id']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/roll/add_users_list',
            [
                'typeArray' => $model::getTypeMaps(),
                'roll_id'   => (int)input('roll_id') ?? '',
            ]
        );
    }

    /**
     * 复制
     */
    public function copy()
    {
        $post = \request()->post();
        $data = $this->model->find($post['roll_id'])->toArray();
        if (!$data) {
            return $this->error('该ROLL房不存在或者已被删除');
        }

        try {
            Db::startTrans();
            $rollGoodsModel = new RollGoodsModel();
            $goods = $rollGoodsModel->where('roll_id', $data['id'])->select()->toArray();

            unset($data['id'], $data['create_time'], $data['update_time'], $data['status']);

            $data['roll_name'] = $data['roll_name'] . '-复制';
            $data['users_num'] = 0;
            $data['is_show'] = 0;
            $data['status'] = 1;
            $data['lottery_nums'] = 0;
            $data['lottery_times'] = 0;
            $rollId = $this->model->insertGetId($data);
            foreach ($goods as &$good) {
                $good['roll_id'] = $rollId;
                unset($good['id'], $good['create_time'], $good['update_time']);
            }
            $rollGoodsModel->insertAll($goods);
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('复制成功！');
    }

    /*
     * ROLL房的饰品-选择
     */
    public function selected_goods()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $roll_id = input('roll_id', '');
            $where = $this->buildSelectParams();

            if (!empty($roll_id)) {
                if (!is_numeric($roll_id)) {
                    return $this->error('盒子ID请输入数字');
                }
                $where[] = ['rg.roll_id', '=', $roll_id];
            }
            $selectedGoodsId = RollUserModel::where('roll_id', $roll_id)
                ->where('selected_goods_id', '>', 0)
                ->column('selected_goods_id');

            $model = new RollGoodsModel();
            $count = $model->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where($where)
                ->when(count($selectedGoodsId), function ($query) use ($selectedGoodsId) {
                    // 满足条件后执行
                    $query->whereNotIn('rg.id', $selectedGoodsId);
                })
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            } else {
                $sort = 'goods.show_price';
                $order = 'desc';
            }
            $list = $model->alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where($where)
                ->when(count($selectedGoodsId), function ($query) use ($selectedGoodsId) {
                    // 满足条件后执行
                    $query->whereNotIn('rg.id', $selectedGoodsId);
                })
                ->field(
                    'rg.id,rg.goods_id,rg.roll_id,rg.is_recommend,rg.goods_color,
                goods.name as goods_name,goods.image as goods_image,goods.show_price,goods.pay_price'
                )
//                ->order($sort, $order)
                ->order('goods.show_price desc,rg.id desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods_image']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        $roll = $this->model->find(input('roll_id'));
        return $this->view(
            '/info/roll/selected_goods',
            [
                'roll_id'     => (int)input('roll_id') ?? '',
                'roll_userid' => (int)input('roll_userid') ?? '',
                'roll'        => $roll,
                'colorMaps'   => RollGoodsModel::getColorMaps(),
            ]
        );
    }

    /**
     * 添加JKB饰品
     * @return Response|void
     */
    public function add_jkb_goods()
    {
        if (request()->isPost()) {
            $post = \request()->post();
            $roll_id = $post['roll_id'];
            $amount = $post['amount'] ?? 0.01;
            $num = $post['num'] ?? 1;
            if (!$roll_id || $amount < 0 || $num < 0) {
                return $this->error('参数错误');
            }
            $roll = $this->model->find($roll_id);
            if (!$roll) {
                return $this->error('该ROLL房不存在或者已被删除');
            }
            if ($roll['status'] == 3) {
                return $this->error('ROll房已结束，不能删除饰品');
            }
            $goodsModel = new GoodsModel();
            $goodsId = $goodsModel->where('is_jkb', 1)->where('show_price', $amount)->value('id');
            $rollGoodsModel = new RollGoodsModel();
            $insertGoods = [];
            if ($goodsId) {
                for ($i = 1; $i <= (int)$num; $i++) {
                    $insertGoods[] = [
                        'roll_id'  => $roll_id,
                        'goods_id' => $goodsId,
                    ];
                }
                $rollGoodsModel->insertAll($insertGoods);
            } else {
                $goods_id = add_amount_goods($amount);
                for ($i = 1; $i <= (int)$num; $i++) {
                    $insertGoods[] = [
                        'roll_id'  => $roll_id,
                        'goods_id' => $goods_id,
                    ];
                }
                $rollGoodsModel->insertAll($insertGoods);
            }

            $goods_num = RollGoodsModel::where('roll_id', $roll_id)->count();
            $totalPrice = RollGoodsModel::alias('rg')
                ->leftJoin('goods', 'goods.id = rg.goods_id')
                ->where('roll_id', $roll_id)
                ->sum('show_price');
            $this->model->where(['id' => $roll_id,])
                ->update([
                    'total_value'     => $totalPrice,
                    'goods_num'       => $goods_num,
                    'is_price_change' => 0,
                ]);

            if ($roll['is_show'] && $roll['status'] == 2) {
                //推送roll房消息
                $rollService = new RollService();
                $rollService->socketNotice($roll['id']);

                $rollService->socketNoticeRoll($roll['id']);
            }

            return $this->success('操作成功');
        }

        return $this->view(
            '/info/roll/add_jkb_goods',
            [
                'roll_id' => (int)input('roll_id') ?? '',
            ]
        );
    }
}
