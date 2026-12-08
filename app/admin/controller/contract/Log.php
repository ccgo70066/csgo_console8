<?php

namespace app\admin\controller\contract;

use app\AdminController;
use app\common\model\contract\ContractLog as ContractLogModel;
use app\common\model\contract\ContractTier as ContractTierModel;
use app\common\model\user\User;
use support\Response;

/**
 * 合约记录
 * Class Log
 */
class Log extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new ContractLogModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['contract_log.user_id', '=', (int) $all['user_id']];
            }
            if (!empty($all['uid'])) {
                $userIds = User::where('uid', 'like', $all['uid'] . '%')->column('id');
                $where[] = ['contract_log.user_id', 'in', $userIds];
            }
            if (!empty($all['user_type'])) {
                $where[] = ['user.type', '=', (int) $all['user_type']];
            }
            // 代理用户口径与用户管理一致：parent_id=0 且 agent_id>0
            if (!empty($all['is_agent'])) {
                $where[] = ['user.parent_id', '=', 0];
                $where[] = ['user.agent_id', '>', 0];
            }
            if (isset($all['tier_id']) && '' !== $all['tier_id']) {
                $where[] = ['contract_log.tier_id', '=', (int) $all['tier_id']];
            }
            // 前端用 2 代表否（formSearch 会丢弃值为 0 的表单项）
            if (isset($all['is_hit']) && '' !== $all['is_hit']) {
                $where[] = ['contract_log.is_hit', '=', 2 === (int) $all['is_hit'] ? 0 : 1];
            }
            if (isset($all['is_bottom']) && '' !== $all['is_bottom']) {
                $where[] = ['contract_log.is_bottom', '=', 2 === (int) $all['is_bottom'] ? 0 : 1];
            }
            if (!empty($all['created_at'])) {
                $created = explode(' - ', $all['created_at']);
                $where[] = ['contract_log.created_at', 'between', [$created[0], $created[1]]];
            }

            $with  = ['user', 'tier', 'target'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('contract_log.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_uid']   = $item['user']['uid'] ?? '--';
                $item['user_name']  = $item['user']['nickname'] ?? '--';
                $item['user_type']  = $item['user']['type'] ?? 1;
                $item['is_agent']   = (empty($item['user']['parent_id']) && ($item['user']['agent_id'] ?? 0) > 0) ? 1 : 0;
                $item['tier_name']  = $item['tier']['tier_name'] ?? '--';
                $item['target_name'] = $item['target']['name'] ?? '';
                $item['target_image'] = !empty($item['target']['image']) ? cdnurl($item['target']['image']) : '';
                unset($item['user'], $item['tier'], $item['target']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/contract/log/index',
            [
                'log_id'    => input('log_id', ''),
                'user_id'   => input('user_id', ''),
                'tierList'  => ContractTierModel::column('tier_name', 'id'),
            ]
        );
    }
}
