<?php

namespace app\admin\controller\goods;

use app\AdminController;
use app\common\model\goods\GoodsRecoveryWhite as GoodsRecoveryWhiteModel;
use app\common\model\user\User;
use support\Response;

/**
 * 饰品取回白名单
 * Class GoodsRecoveryWhite
 */
class GoodsRecoveryWhite extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new GoodsRecoveryWhiteModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['goods_recovery_white.user_id', '=', (int) $all['user_id']];
            }

            $with  = ['user'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('goods_recovery_white.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            $agentIds = [];
            foreach ($list as &$item) {
                $user = $item['user'] ?? [];
                $item['user_name']     = $user['nickname'] ?? '--';
                $item['user_type']     = (int)($user['type'] ?? 0);
                // 代理口径同用户管理：parent_id=0 且 agent_id>0
                $item['is_agent']      = empty($user['parent_id']) && !empty($user['agent_id']) ? 1 : 0;
                $item['agent_id']      = (int)($user['agent_id'] ?? 0);
                $item['channel_code']  = $user['channel_code'] ?? '';
                if (!$item['is_agent'] && $item['agent_id'] > 0) {
                    $agentIds[] = $item['agent_id'];
                }
                unset($item['user']);
            }
            unset($item);

            // 上级代理昵称：整页一次批量查询
            $agentNames = $agentIds ? User::whereIn('id', array_unique($agentIds))->column('nickname', 'id') : [];
            foreach ($list as &$item) {
                $item['agent_name'] = $item['is_agent'] || empty($item['agent_id'])
                    ? '--'
                    : ($agentNames[$item['agent_id']] ?? '--');
            }
            unset($item);

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/goods/recovery_white/index');
    }

    public function add(): Response
    {
        if (request()->isPost()) {
            if ($this->model->where('user_id', (int) input('user_id'))->count()) {
                return $this->error('该用户已在白名单中，请勿重复添加');
            }

            return parent::add();
        }

        return $this->view('/goods/recovery_white/add', ['data' => $this->getTableFields()]);
    }

    /**
     * 删除所有：清空取回白名单
     */
    public function reset(): Response
    {
        if (request()->isPost()) {
            try {
                $this->model->where('id', '>', 0)->delete();
            } catch (\Throwable $th) {
                error_log_out($th);
                return $this->error($th->getMessage());
            }

            return $this->success('删除成功');
        }

        return $this->error();
    }
}
