<?php

namespace app\admin\controller\user;

use app\AdminController;
use app\common\model\user\UserDemo as UserDemoModel;
use app\common\model\user\UserDemoLog as UserDemoLogModel;
use support\Response;

/**
 * 用户演示组管理
 * Class Demo
 */
class Demo extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserDemoModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['user_demo.user_id', '=', (int) $all['user_id']];
            }
            // 状态为多选逗号串, 串中 2 代表暂停中(0), 规避前端 formSearch 丢弃 falsy 参数; -1 已删除直接使用
            if (isset($all['status']) && $all['status'] !== '') {
                $status = [];
                foreach (explode(',', (string) $all['status']) as $item) {
                    if ($item === '') {
                        continue;
                    }
                    $status[] = (int) $item === 2 ? 0 : (int) $item;
                }
                $where[] = $status
                    ? ['user_demo.status', 'in', array_unique($status)]
                    : ['user_demo.status', '<>', UserDemoModel::STATUS_DELETED];
            } else {
                // 默认不展示已删除记录
                $where[] = ['user_demo.status', '<>', UserDemoModel::STATUS_DELETED];
            }

            $with  = ['user', 'admin'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('user_demo.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                $admin = $item['admin'] ?? [];
                $item['operator_name'] = !empty($admin['nickname']) ? $admin['nickname'] : ($admin['name'] ?? '--');
                $range = is_string($item['box_price_range']) ? json_decode($item['box_price_range'], true) : $item['box_price_range'];
                $item['box_price_range'] = is_array($range) ? $range[0] . ' ~ ' . $range[1] : '--';
                unset($item['user'], $item['admin']);
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/user/demo/index');
    }

    public function add(): Response
    {
        if (request()->isPost()) {
            // 额度类字段不得大于上限, 剩余额度与额度同为可用金额, 一并限制
            foreach (['box_limit' => '箱子额度', 'upgrade_limit' => '升级额度',
                      'box_quota' => '箱子剩余额度', 'upgrade_quota' => '升级剩余额度'] as $field => $title) {
                $value = input($field);
                if ($value !== null && $value !== '' && (float) $value > UserDemoModel::QUOTA_MAX) {
                    return $this->error($title . '不能大于' . UserDemoModel::QUOTA_MAX);
                }
            }

            if ($this->model->where('user_id', (int) input('user_id'))
                    ->where('status', '<>', UserDemoModel::STATUS_DELETED)->count()) {
                return $this->error('用户ID重复');
            }

            return parent::add();
        }

        $data = $this->getTableFields();
        // 新增默认值: 额度40, 箱子价格区间0.01~40
        $data['box_price_min'] = '0.01';
        $data['box_price_max'] = '40';
        $data['box_limit']     = '40';
        $data['upgrade_limit'] = '40';

        return $this->view(
            '/user/demo/add',
            [
                'data'       => $data,
                'statusList' => UserDemoModel::getStatusList(),
            ]
        );
    }

    public function edit(): Response
    {
        if (request()->isPost()) {
            return parent::edit();
        }

        $data  = $this->model->find(input('id'));
        $range = is_string($data['box_price_range']) ? json_decode($data['box_price_range'], true) : $data['box_price_range'];
        $data['box_price_min'] = is_array($range) ? $range[0] : '';
        $data['box_price_max'] = is_array($range) ? $range[1] : '';

        return $this->view(
            '/user/demo/add',
            [
                'data'       => $data,
                'statusList' => UserDemoModel::getStatusList(),
            ]
        );
    }

    /**
     * 删除: 软删除, 状态置为已删除(-1)
     */
    public function del(): Response
    {
        $id = input('id');
        if (!is_array($id)) {
            $id = [$id];
        }

        try {
            $updated = $this->model->whereIn('id', $id)->update([
                'status'   => UserDemoModel::STATUS_DELETED,
                'operator' => request()->adminInfo['id'] ?? 0,
            ]);
        } catch (\Throwable $th) {
            error_log_out($th);
            return $this->error($th->getMessage());
        }

        return $updated === false ? $this->error() : $this->success();
    }

    /**
     * 额度变化日志
     * 路由名避开 log, 防止浏览器拦截插件按埋点规则拦下 /log? 请求
     */
    public function quotaLog(): Response
    {
        $demoId = (int) input('id');
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $model = new UserDemoLogModel();
            $count = $model->where('demo_id', $demoId)->count();
            $list  = $model->where('demo_id', $demoId)
                ->order('id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $typeList = UserDemoLogModel::getTypeList();
            foreach ($list as &$item) {
                $item['type_text'] = $typeList[$item['type']] ?? $item['type'];
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/user/demo/log', ['demoId' => $demoId]);
    }

    /**
     * 提交前置处理: 价格区间组装为json、新增时剩余额度默认等于额度、记录操作人
     */
    protected function preRuleOutFields($params): array
    {
        $params = parent::preRuleOutFields($params);

        // 编辑时仅允许修改箱子价格区间, 其余字段锁定不更新
        if (!empty($params['id'])) {
            foreach (['user_id', 'box_limit', 'box_quota', 'upgrade_limit', 'upgrade_quota', 'status'] as $locked) {
                unset($params[$locked]);
            }
        }

        $min = $params['box_price_min'] ?? '';
        $max = $params['box_price_max'] ?? '';
        $params['box_price_range'] = ($min === '' && $max === '')
            ? null
            : json_encode([(float) $min, (float) $max]);
        unset($params['box_price_min'], $params['box_price_max']);

        foreach (['box_limit', 'box_quota', 'upgrade_limit', 'upgrade_quota'] as $field) {
            if (isset($params[$field]) && $params[$field] === '') {
                $params[$field] = null;
            }
        }

        // 新增时剩余额度默认等于额度
        if (empty($params['id'])) {
            $params['box_quota']     = $params['box_quota'] ?? $params['box_limit'] ?? null;
            $params['upgrade_quota'] = $params['upgrade_quota'] ?? $params['upgrade_limit'] ?? null;
        }

        $params['operator'] = request()->adminInfo['id'] ?? 0;

        return $params;
    }
}
