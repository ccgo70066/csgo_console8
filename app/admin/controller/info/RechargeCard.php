<?php

declare(strict_types=1);

namespace app\admin\controller\info;

use app\admin\service\GiftCardService;
use app\admin\service\RechargeCardService;
use app\AdminController;
use app\common\model\goods\Goods;
use app\common\model\rechargeCard\RechargeCardLog;
use app\common\model\user\User as UserModel;
use app\common\service\Common;
use \app\common\model\pay\PayItem as PayItemModel;
use support\Response;
use app\common\model\rechargeCard\RechargeCard as RechargeCardModel;
use think\facade\Db;

/**
 * RechargeCard
 * 充值卡密管理
 * Class RechargeCard
 */
class RechargeCard extends AdminController
{
    /**
     * RechargeCard模型对象
     * @var \app\common\model\rechargeCard\RechargeCard
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new RechargeCardModel();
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

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = $field;
            } else {
                $sort = 'id';
                $order = 'desc';
            }

            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)
                ->order($sort, $order)
                ->select()->toArray();
            foreach ($list as &$item) {
                $item['end_time'] = $item['end_time'] ?? '--';
                $item['code'] = $item['code'] ?? '--';
                $item['leave_num'] = $item['used_num'] . '/' . ($item['total_num'] > 0 ? $item['total_num'] : '不限');
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/info/rechargeCard/index');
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
            if (empty($post['pay_item_id'])) {
                return $this->error('请选择充值卡密的支付项信息');
            }
            if (empty($post['end_time'])) {
                return $this->error('请设置卡密的到期时间');
            }
            if (!empty($post['end_time'])) {
                if ($post['end_time'] <= datetime()) {
                    return $this->error('结束时间应该大于当前时间');
                }
            }
            if ($post['total_num'] < 1) {
                return $this->error('充值卡密数量必需大于0');
            }

            if (empty($post['sort'])) {
                $post['sort'] = 100;
            }
            try {
                Db::startTrans();
                $rechargeCardId = $this->model->insertGetId($post);

                RechargeCardService::createRechargeCard(
                    $rechargeCardId,
                    $post['total_num']
                );
                Db::commit();
            } catch (\Exception $exception) {
                error_log_out($exception);
                Db::rollback();
                return $this->error('创建失败');
            }

            return $this->success();
        }

        $payItems = PayItemModel::alias('item')
            ->with(['paycard'])
            ->leftJoin('pay_channel channel', 'channel.id = item.channel_id')
            ->where('channel.pay_code', 'KAMI')
            ->where('item.status', 1)
            ->field('item.id,item.card_id')
            ->select()
            ->toArray();
        foreach ($payItems as &$payItem) {
            $payItem['item_id'] = $payItem['id'];
            $payItem['price'] = $payItem['paycard']['amount'];
            unset($payItem['paycard']);
        }
        $data = $this->getTableFields();
        return $this->view(
            '/info/rechargeCard/add',
            [
                'data' => $data,
                'statusList' => $this->model::getStatusList(),
                'payCards'   => $payItems,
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
            if (empty($post['pay_item_id'])) {
                return $this->error('请选择充值卡密的支付项信息');
            }

            if (empty($post['end_time'])) {
                return $this->error('请设置卡密的到期时间');
            }

            if (!empty($post['end_time'])) {
                if ($post['end_time'] <= datetime()) {
                    return $this->error('结束时间应该大于当前时间');
                }
            }

            $isChange = false;
            if ($post['total_num'] < 1) {
                return $this->error('礼品卡数量必需大于0');
            }
            if ($post['end_time'] && $post['end_time']<>$data['end_time']) {
                $isChange = true;
            }
            if ($post['total_num'] && $post['total_num']<>$data['total_num']) {
                $isChange = true;
            }
            if (empty($post['sort'])) {
                $post['sort'] = 100;
            }

            if ($isChange) {
                $hasCardLog = RechargeCardLog::where('recharge_card_id', $id)->whereNotNull('user_id')->count();
                if ($hasCardLog) {
                    return $this->error('此卡密已被用户领取，不能被修改！');
                }
                try {
                    Db::startTrans();
                    RechargeCardLog::where('recharge_card_id', $id)->delete();
                    RechargeCardService::createRechargeCard(
                        $id,
                        $post['total_num']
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

        $payItems = PayItemModel::alias('item')
            ->with(['paycard'])
            ->leftJoin('pay_channel channel', 'channel.id = item.channel_id')
            ->where('channel.pay_code', 'KAMI')
            ->where('item.status', 1)
            ->field('item.id,item.card_id')
            ->select()
            ->toArray();
        foreach ($payItems as &$payItem) {
            $payItem['item_id'] = $payItem['id'];
            $payItem['price'] = $payItem['paycard']['amount'];
            unset($payItem['paycard']);
        }
        return $this->view(
            '/info/rechargeCard/add',
            [
                'data' => $data,
                'statusList' => $this->model::getStatusList(),
                'payCards'   => $payItems,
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
            return $this->error('该卡密不存在或者已被删除');
        }
        $hasRedPackets = RechargeCardLog::where('recharge_card_id', $post['id'])->whereNotNull('user_id')->count();
        if ($hasRedPackets) {
            return $this->error('该卡密已使用，无法删除');
        }
        $this->model->where(['id' => $post['id'],])->delete();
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
            $card_id= input('card_id', '');
            $where = $this->buildSelectParams();

            if (!empty($card_id)) {
                if (!is_numeric($card_id)) {
                    return $this->error('礼品卡ID请输入数字');
                }
                $where[] = ['log.recharge_card_id', '=', $card_id];
            }

            $model = new RechargeCardLog();
            $count = $model->alias('log')
                ->leftJoin('recharge_card gc', 'log.recharge_card_id = gc.id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where($where)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort  = 'log'.$field;
            } else {
                $sort = 'log.id';
                $order = 'asc';
            }
            $list = $model->alias('log')
                ->leftJoin('recharge_card gc', 'log.recharge_card_id = gc.id')
                ->leftJoin('user', 'user.id = log.user_id')
                ->where($where)
                ->field('log.id,log.code,log.user_id,log.is_used,log.create_time,
                gc.amount as card_amount,gc.name as card_name,user.nickname as user_name,user.uid')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/info/rechargeCard/log',
            [
                'card_id' => (int)input('card_id') ?? '',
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
                $cardId = $this->model->insertGetId($data);
                RechargeCardService::createRechargeCard(
                    $cardId,
                    $data['total_num']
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
    public function export_unused()
    {
        $id = input('card_id');
        $data = $this->model->find($id);
        if (!$data) {
            return $this->error('该卡密不存在或者已被删除');
        }

        //导出逻辑字段和数据
        $title = [
            '秘钥',
            '金额',
            '有效期'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'recharge_card_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $model = new RechargeCardLog();
        $model->alias('log')
            ->leftJoin('recharge_card gc', 'log.recharge_card_id = gc.id')
            ->where('log.recharge_card_id', $id)
            ->whereNull('log.user_id')
            ->field('log.id,gc.amount as card_amount,log.code as card_code,gc.end_time')
            ->chunk(500, function ($items) use ($myfile) {
                foreach ($items as $key => $value) {
                    $i = $items[$key];
                    $data = [
                        $i['card_code'],
                        $i['card_amount'],
                        $i['end_time']
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'log.id', 'asc');
        fclose($myfile);

        return response()->download($file_name, '卡密列表-未使用（' .$data["name"]. '）' . date('Y-m-d') . '.csv');
    }

    public function export_all()
    {
        $id = input('card_id');
        $data = $this->model->find($id);
        if (!$data) {
            return $this->error('该卡密不存在或者已被删除');
        }

        //导出逻辑字段和数据
        $title = [
            '卡密名称',
            '金额',
            '秘钥',
            '到期时间',
            '使用用户',
            '使用人ID',
            '创建时间',
            '使用时间'
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'recharge_card_list-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, "w");
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $model = new RechargeCardLog();
        $model->alias('log')
            ->leftJoin('recharge_card gc', 'log.recharge_card_id = gc.id')
            ->leftJoin('user user', 'user.id = log.user_id')
            ->where('log.recharge_card_id', $id)
            ->field('gc.name as card_name,gc.amount as card_amount,gc.end_time,
            user.nickname as user_name,user.uid,
            log.id,log.code as card_code,log.create_time,log.update_time')
            ->chunk(500, function ($items) use ($myfile) {
                foreach ($items as $key => $value) {
                    $i = $items[$key];
//
                    $data = [
                        $i['card_name'],
                        $i['card_amount'],
                        $i['card_code'],
                        $i['end_time'],
                        $i['user_name'],
                        $i['uid'],
                        $i['create_time'],
                        $i['update_time'],
                    ];

                    array_walk_recursive($data, function (&$value) {
                        $value = str_replace(',', '', $value);
                    });
                    fwrite($myfile, implode(',', $data) . PHP_EOL);
                }
            }, 'log.id', 'asc');
        fclose($myfile);

        return response()->download($file_name, '卡密列表（' .$data["name"]. '）' . date('Y-m-d') . '.csv');
    }

}
