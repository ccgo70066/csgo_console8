<?php

declare(strict_types=1);

namespace app\admin\controller\info;

use app\admin\service\GiftCardService;
use app\AdminController;
use app\common\model\goods\Goods;
use app\common\model\user\User as UserModel;
use app\common\service\Common;
use support\Response;
use app\common\model\giftCard\GiftCard as GiftCardModel;
use app\common\model\giftCard\GiftCardLog as GiftCardLogModel;
use think\facade\Db;

/**
 * GiftCard
 * 礼品卡管理
 * Class GiftCard
 */
class GiftCard extends AdminController
{
    /**
     * GiftCard模型对象
     * @var \app\common\model\giftCard\GiftCard
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new GiftCardModel();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    /**
     * 获取资源
     * @return mixed
     */
    public function index()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $where = $this->buildSelectParams();

            $with = ['goods'];
            $count = $this->model->with($with)->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $subQuery = $this->model->with($with)->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->with($with)->where('id in' . $subQuery)
                ->order($sort, $order)
                ->select()->toArray();
            foreach ($list as &$item) {
                $item['start_time'] = $item['start_time'] ?? '--';
                $item['end_time'] = $item['end_time'] ?? '--';
                $item['code'] = $item['code'] ?? '--';
                $item['leave_num'] = $item['used_num'] . '/' . ($item['total_num'] > 0 ? $item['total_num'] : '不限');
                $item['goods_name'] = $item['goods']['name'] ?? '--';
                $item['goods_price'] = $item['goods']['show_price'] ?? '--';
                $item['goods_image'] = isset($item['goods']['image']) ? cdnurl($item['goods']['image']) : '--';
                unset($item['goods']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/info/giftCard/index');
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
            if (empty($post['goods_id'])) {
                return $this->error('请选择礼品卡的饰品信息');
            }
            if (empty($post['start_time']) || empty($post['end_time'])) {
                unset($post['start_time'], $post['end_time']);
            }
            if (!empty($post['start_time']) && !empty($post['end_time'])) {
                if ($post['end_time'] <= datetime()) {
                    return $this->error('结束时间应该大于当前时间');
                }
                if ($post['start_time'] > $post['end_time']) {
                    return $this->error('开始时间应该小于结束时间');
                }
            }
            if ($post['total_num'] < 1) {
                return $this->error('礼品卡数量必需大于0');
            }
            if (empty($post['code']) && $post['receive_num'] < 1) {
                return $this->error('随机红包限领次数必需大于0');
            }
            if (empty($post['code']) && $post['only_anchor_user'] == 1 && empty($post['anchor_id'])) {
                return $this->error('请选择主播');
            }
            if ($post['status'] == 1 && !empty($post['code'])) {
                $data = $this->model->whereNotNull('code')->where('code', $post['code'])->where('status', 1)->count();
                if ($data) {
                    return $this->error('已经存在“相同固定上架的CDK”礼品卡，同时启用的固定CDK礼品卡只能存在一个');
                }
            }

            if (empty($post['sort'])) {
                $post['sort'] = 100;
            }
            try {
                Db::startTrans();
                $giftCardId = $this->model->insertGetId($post);

                GiftCardService::createGiftCard(
                    $giftCardId,
                    $post['total_num'],
                    $post['code']
                );
                Db::commit();
            } catch (\Exception $exception) {
                error_log_out($exception);
                Db::rollback();
                return $this->error('创建失败');
            }

            return $this->success();
        }

        $anchors = UserModel::where('type', 2)->where('status', 1)->field('id,nickname,avatar')->select()->toArray();
        $data = $this->getTableFields();
        $data['goods_name'] = '';
        return $this->view(
            '/info/giftCard/add',
            [
                'data' => $data,
                'statusList' => $this->model::getStatusList(),
                'anchors'   => $anchors,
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
            if (empty($post['goods_id'])) {
                return $this->error('请选择礼品卡的饰品信息');
            }

            if ($post['goods_id'] <> $data['goods_id']) {
                return $this->error('礼品卡新增后，饰品不允许更改');
            }
            
            if (empty($post['start_time']) || empty($post['end_time'])) {
                $post['start_time'] = null;
                $post['end_time'] = null;
            }

            if (!empty($post['start_time']) && !empty($post['end_time'])) {
                if ($post['end_time'] <= datetime()) {
                    return $this->error('结束时间应该大于当前时间');
                }
                if ($post['start_time'] > $post['end_time']) {
                    return $this->error('开始时间应该小于结束时间');
                }
            }

            $isChange = false;
            if ($post['status'] == 1 && !empty($post['code'])) {
                $hasGift = $this->model->where('status', 1)->whereNotIn('id', [$id])->where('code', $post['code'])->count();
                if ($hasGift) {
                    return $this->error('已经存在“相同固定上架的CDK”礼品卡，同时启用的固定CDK礼品卡只能存在一个');
                }
            }
            if ($post['total_num'] < 1) {
                return $this->error('礼品卡数量必需大于0');
            }
            if (empty($post['code']) && $post['receive_num'] < 1) {
                return $this->error('随机红包限领次数必需大于0');
            }
            if (empty($post['code']) && $post['only_anchor_user'] == 1 && empty($post['anchor_id'])) {
                return $this->error('请选择主播');
            }
            if ($post['start_time'] && $post['start_time']<>$data['start_time']) {
                $isChange = true;
            }
            if ($post['end_time'] && $post['end_time']<>$data['end_time']) {
                $isChange = true;
            }
            if ($post['recharge_num'] && $post['recharge_num']<>$data['recharge_num']) {
                $isChange = true;
            }
            if ($post['code']<>$data['code']) {
                $isChange = true;
            }
            if ($post['total_num'] && $post['total_num']<>$data['total_num']) {
                $isChange = true;
            }
            if (empty($post['recharge_num'])) {
                $post['recharge_num'] = 0;
            }
            if (empty($post['exchange_amount'])) {
                $post['exchange_amount'] = 0;
            }
            if (empty($post['sort'])) {
                $post['sort'] = 100;
            }

            if ($isChange) {
                $hasGiftCardLog = GiftCardLogModel::where('gift_id', $id)->whereNotNull('user_id')->count();
                if ($hasGiftCardLog) {
                    return $this->error('此礼品卡已被用户领取，不能被修改！');
                }
                try {
                    Db::startTrans();
                    GiftCardLogModel::where('gift_id', $id)->delete();
                    GiftCardService::createGiftCard(
                        $id,
                        $post['total_num'],
                        $post['code']
                    );
                    $this->status = $this->model->update($post);
                    Db::commit();
                    return $this->status ? $this->success() : $this->error();
                } catch (\Exception $exception) {
                    error_log_out($exception);
                    Db::rollback();
                    return $this->error('修改失败');
                }
            } else {
                $this->status = $this->model->update($post);
                return $this->status ? $this->success() : $this->error();
            }
        }

        $anchors = UserModel::where('type', 2)->where('status', 1)->field('id,nickname,avatar')->select()->toArray();
        $goods_name = Goods::where('id', $data['goods_id'])->value('name');
        $data['goods_name'] = $goods_name;
        return $this->view(
            '/info/giftCard/add',
            [
                'data' => $data,
                'statusList' => $this->model::getStatusList(),
                'anchors'   => $anchors,
            ]
        );
    }

    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        if (!$data) {
            return $this->error('该礼品卡不存在或者已被删除');
        }
        $hasRedPackets = GiftCardLogModel::where('gift_id', $post['id'])->whereNotNull('user_id')->count();
        if ($hasRedPackets) {
            return $this->error('该礼品卡已使用，无法删除');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        GiftCardLogModel::where('gift_id', $post['id'])->delete();
        return $this->success('删除成功！');
    }

    /**
     * 礼品卡记录
     * @return Response
     */
    public function log()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');
            $gift_id= input('gift_id', '');
            $is_all = input('is_all', 0);
//            $where = $this->buildSelectParams();

            $where = [];
            $all =  \request()->all();
            if (!$is_all) {
                $where[] = ['log.user_id', '>', 0];
            }
            if (!empty($gift_id)) {
                if (!is_numeric($gift_id)) {
                    return $this->error('礼品卡ID请输入数字');
                }
                $where[] = ['log.gift_id', '=', $gift_id];
            }

            if (!empty($all['uid'])) {
               $where[] = ['log.user_id', 'in', $all['uid']];
            }

            $model = new GiftCardLogModel();
            $count = $model->alias('log')
                ->leftJoin('gift_card gc', 'log.gift_id = gc.id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = 'log.'.$field;
            } else {
                $sort = 'log.gift_id desc,log.update_time desc';
                $order = '';
            }
            $list = $model->alias('log')
                ->leftJoin('gift_card gc', 'log.gift_id = gc.id')
                ->leftJoin('goods goods', 'goods.id = gc.goods_id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where($where)
                ->field('log.id,log.code,log.user_id,log.is_used,log.create_time,log.exchange_amount,log.update_time,
                goods.name as goods_name,goods.image as goods_image,
                gc.name as gift_name,user.nickname as user_name,user.uid')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['goods_image'] = cdnurl($item['goods_image']);
                $item['exchange_amount'] = $item['exchange_amount'] > 0 ? $item['exchange_amount'] : '';
                $item['uid'] = $item['uid'] ?? '';
                if ($item['uid'] == '') {
                    $item['update_time'] = '';
                }
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/giftCard/log',
            [
                'gift_id' => (int)input('gift_id') ?? '',
                'is_all' => (int)input('is_all') ?? 0,
            ]
        );
    }

    /**
     * 复制
     */
    public function copy()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id'])->toArray();
        if (!$data) {
            return $this->error('该礼品卡不存在或者已被删除');
        }

        try {
            Db::startTrans();
                unset($data['id'], $data['create_time'], $data['update_time'], $data['status']);

                $data['name'] = $data['name'] . '-复制';
                $data['status'] = 0;
                $data['used_num'] = 0;
                $giftCardId = $this->model->insertGetId($data);
                GiftCardService::createGiftCard(
                    $giftCardId,
                    $data['total_num'],
                    $data['code']
                );
            Db::commit();
        } catch (\Exception $exception) {
            error_log_out($exception);
            Db::rollback();
            return $this->error($exception->getMessage());
        }
        return $this->success('复制成功！');
    }

    // 导出
    public function export_all()
    {
        $gift_id = input('gift_id');
        $is_all = input('is_all', 0);
        $data = $this->model->find($gift_id);

        $where = [];
        $all =  \request()->all();
        if (!$data) {
            //return $this->error('该礼品卡不存在或者已被删除');
        } else {
            $where[] = ['log.gift_id', '=', $gift_id];
        }
        if (!$is_all) {
            $where[] = ['log.user_id', '>', 0];
        }
        if (!empty($all['uid'])) {
       $where[] = ['log.user_id', 'in', $all['uid']];
        }

        //导出逻辑字段和数据
        $title = [
            '礼品卡名称',
            '饰品名称',
            '限领金额（门槛）',
            '限领时间',
            'CDK',
            '兑换金额',
            '使用用户',
            '使用人ID',
            '创建时间'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'red_packet_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $model = new GiftCardLogModel();
        $model->alias('log')
            ->leftJoin('gift_card gc', 'log.gift_id = gc.id')
            ->leftJoin('goods goods', 'gc.goods_id = goods.id')
            ->leftJoin('user user', 'user.id = log.user_id')
            ->where($where)
            ->field('gc.name,gc.recharge_num,gc.start_time,gc.end_time,log.exchange_amount,
            goods.name as goods_name,user.nickname as user_name,user.uid,
            log.id,log.code,log.create_time,log.update_time')
            ->chunk(500, function ($items) use ($myfile) {
                foreach ($items as $key => $value) {
                    $items[$key]['recharge_num'] = $items[$key]['recharge_num'] > 0 ? $items[$key]['recharge_num'] : '';
                    $items[$key]['limit_time'] = $items[$key]['start_time'] ? $items[$key]['start_time'].'至'.$items[$key]['end_time'] : '';
                    $items[$key]['user_name'] = $items[$key]['user_name'] ?? '';
                    $items[$key]['uid'] = $items[$key]['uid'] ?? '';
                    $items[$key]['exchange_amount'] = $items[$key]['exchange_amount'] > 0 ? $items[$key]['exchange_amount'] : '';
                    $i = $items[$key];
//
                    $data = [
                        $i['name'],
                        $i['goods_name'],
                        $i['recharge_num'],
                        $i['limit_time'],
                        (string)$i['code'],
                        $i['exchange_amount'],
                        $i['user_name'],
                        $i['uid'],
                        $i['create_time']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, ['log.gift_id desc', 'log.id desc']);
        fclose($myfile);

        return response()->download($file_name, '礼品卡列表' . date('Y-m-d') . '.csv');
    }

}
