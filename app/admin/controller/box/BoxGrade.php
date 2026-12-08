<?php

namespace app\admin\controller\box;

use app\AdminController;
use app\common\model\box\BoxGrade as BoxGradeModel;
use support\Response;
use app\common\model\box\BoxCategory as BoxCategoryModel;


class BoxGrade extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new BoxGradeModel();
    }
    
    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */
    public function index()
    {
        if (request()->isAjax()) {
            $page   = (int) input('page', 1);
            $limit  = (int) input('limit', 10);
            $field  = input('field', '');
            $order  = input('order', '');
            $status = input('status', 999);
            
            $where = [];
            $all   = \request()->all();
            if (!empty($all['name'])) {
                $where[] = ['name', 'like', $all['name'] . '%'];
            }
            if ($status <> 999) {
                $where[] = ['status', '=', $status];
            }
            $count    = $this->model->where($where)->count();
            $limit    = is_empty($limit) ? 10 : $limit;
            $page     = $count <= $limit ? 1 : $page;
            $sort     = 'sort desc';
            $order    = '';
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list     = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }
        
        return $this->view(
            '/box/boxGrade/index',
            [
                'categoryArray' => BoxCategoryModel::list(),
            ]
        );
    }
    
    
    /**
     * 添加资源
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
            $post     = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        
        return $this->view(
            '/box/boxGrade/add',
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
        
        // 限制数据调用
        if (!$this->auth->SuperAdmin() && $this->dataLimit
            && in_array($this->dataLimitField, $this->model->getFields())) {
            if ($data[$this->dataLimitField] != request()->adminInfo['id']) {
                return $this->error('没有权限');
            }
        }
        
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
        
        /**
         * 默认共享模板
         */
        return $this->view(
            '/box/boxGrade/add',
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
    
}
