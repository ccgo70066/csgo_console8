<?php

namespace app\admin\controller\upgrade;

use app\AdminController;
use app\common\model\upgrade\UpgradeUserBottom as UpgradeUserBottomModel;
use support\Response;

/**
 * 升级沉底
 * Class Bottom
 */
class Bottom extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UpgradeUserBottomModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['upgrade_user_bottom.user_id', '=', (int) $all['user_id']];
            }

            $with  = ['user'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('upgrade_user_bottom.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as &$item) {
                $item['user_name'] = $item['user']['nickname'] ?? '--';
                unset($item['user']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/upgrade/bottom/index');
    }

    public function add(): Response
    {
        if (request()->isPost()) {
            if ($this->model->where('user_id', (int) input('user_id'))->count()) {
                return $this->error('该用户已存在沉底记录，请勿重复添加');
            }

            return parent::add();
        }

        return $this->view('/upgrade/bottom/add', ['data' => $this->getTableFields()]);
    }

    public function edit(): Response
    {
        if (request()->isPost()) {
            if ($this->model->where('user_id', (int) input('user_id'))
                    ->where('id', '<>', (int) input('id'))->count()) {
                return $this->error('该用户已存在沉底记录');
            }

            return parent::edit();
        }

        return $this->view('/upgrade/bottom/add', ['data' => $this->model->find(input('id'))]);
    }

    /**
     * 重置所有：删除全部升级沉底记录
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

            return $this->success('重置成功');
        }

        return $this->error();
    }
}
