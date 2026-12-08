<?php

declare (strict_types=1);

namespace app\admin\controller;


use app\AdminController;
use support\Response;
use think\helper\Str;
use util\minio\Minio;
use app\admin\model\Activity as ActivityModel;
use app\common\ConstDefined\CommonConst;

/**
 * activity
 * 活动管理
 * Class Billboard
 * @package app\admin\controller
 */
class Activity extends AdminController
{

    /**
     * Billboard模型对象
     * @var \app\admin\model\Billboard
     */


    public function __construct()
    {
        parent::__construct();
        $this->model = new ActivityModel();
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
            $where = $this->buildSelectParams();
            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            }else {
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort,
                $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            foreach ($list as &$item) {
                $item['position_text'] = '';
                foreach (explode(',', $item['position']) as $position) {
                    $item['position_text'] .= $this->model->getPositionMap()[$position] . ',';
                }
                $item['position_text'] = rtrim($item['position_text'], ',');
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('', [
            'positionMap' => $this->model->getPositionMap(),
            'JumpActionList' => CommonConst::getAction()
        ]);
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
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            if(empty($post['position'])) {
                return $this->error('请选择展示位置');
            }
            if ($post['position'] && is_array($post['position'])) {
                $post['position'] = implode(',', $post['position']);
            }
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        $data = $this->getTableFields();

        return $this->view('', ['data' => $data,
                                'positionMap' => $this->model->getPositionMap(),
                                'JumpActionList' => CommonConst::getAction()

        ]);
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
            && in_array($this->dataLimitField, $this->model->getFields())) {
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
            if(empty($post['position'])) {
                return $this->error('请选择展示位置');
            }
            if ($post['position'] && is_array($post['position'])) {
                $post['position'] = implode(',', $post['position']);
            }
            if ($post['cover_image'] != $data['cover_image']) {
                $minio = new Minio();
                $minio->deleteObject($data['cover_image']);
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        return $this->view(Str::lower(request()->getController()) . '/add', [
            'data'        => $data,
            'positionMap' => $this->model->getPositionMap(),
            'JumpActionList' => CommonConst::getAction()
        ]);
    }


    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        $minio = new Minio();
        $minio->deleteObject($data['cover_image']);
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    //加载svga动画弹窗
    public function svga()
    {
        $id = input('id');
        $data = $this->model->find($id);
        if (!empty($data)) {
            $image = $data['cover_image'];
        }else {
            $image = '';
        }
        return $this->view('', ['image' => $image]);
    }
}
