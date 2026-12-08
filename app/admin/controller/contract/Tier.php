<?php

namespace app\admin\controller\contract;

use app\AdminController;
use app\common\model\contract\ContractTier as ContractTierModel;
use support\Response;

class Tier extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new ContractTierModel();
    }

    public function index()
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['tier_name'])) {
                $where[] = ['tier_name', 'like', $all['tier_name'] . '%'];
            }
            if (isset($all['is_active']) && '' !== $all['is_active']) {
                $where[] = ['is_active', '=', (int) $all['is_active']];
            }

            $count    = $this->model->where($where)->count();
            $limit    = is_empty($limit) ? 10 : $limit;
            $page     = $count <= $limit ? 1 : $page;
            $subQuery = $this->model->field('id')->where($where)->order('id', 'asc')->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list     = $this->model->where('id in' . $subQuery)->order('id', 'asc')->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/contract/tier/index');
    }

    /**
     * 添加资源
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post     = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view(
            '/contract/tier/add',
            [
                'data'       => $this->getTableFields(),
                'statusList' => $this->model::getStatusList(),
            ]
        );
    }

    /**
     * 编辑资源
     * @return Response|void
     */
    public function edit()
    {
        $id   = input('id');
        $data = $this->model->find($id);

        if (request()->isPost()) {
            $post     = $this->preRuleOutFields(\request()->post());
            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post     = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view(
            '/contract/tier/add',
            [
                'data'       => $data,
                'statusList' => $this->model::getStatusList(),
            ]
        );
    }

    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    /**
     * 状态开关（is_active 字段）
     */
    public function status()
    {
        if (request()->isAjax()) {
            try {
                $this->status = $this->model->where('id', input('id'))->update(['is_active' => input('status')]);
            } catch (\Throwable $th) {
                error_log_out($th);
                return $this->error($th->getMessage());
            }

            if ($this->status) {
                return $this->success();
            }
        }

        return $this->error();
    }

}
