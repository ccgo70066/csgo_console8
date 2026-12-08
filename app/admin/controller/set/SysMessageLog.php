<?php

declare (strict_types=1);

namespace app\admin\controller\set;


use app\AdminController;
use app\common\ConstDefined\CommonConst;
use support\Response;
use app\admin\model\set\SysMessageLog as SysMessageLogModel;

/**
 * 发布消息
 */
class SysMessageLog extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new SysMessageLogModel;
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
            $count = $this->model->where('is_all_user', 1)->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                $sort = $field;
            }else {
                $sort = 'id';
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where('is_all_user', 1)->where($where)->order($sort,
                $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            foreach ($list as &$value) {
                $value['action_text'] = CommonConst::getActionText($value['action']);
            }
            return $this->success('查询成功', null, $list, $count);
        }
        return $this->view('/set/sysMessageLog/index', ['JumpActionList' => CommonConst::getAction()]);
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
            if ($post['action'] == 'richText' ) {
                $post['action_url'] = $post['richText'];
            }
            $post['is_all_user'] =1;
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        $data = $this->getTableFields();
        $data['text_json'] = CommonConst::langRows($data['text_json'] ?? '');
        return $this->view(
            '/set/sysMessageLog/add',
            [
                'data'           => $data,
                'statusList'     => $this->model::getStatusList(),
                'JumpActionList' => CommonConst::getAction(true),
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

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        // 解析 text_json 为键值对供表单回显（并补齐 langArr 语言 key）
        $data['text_json'] = CommonConst::langRows($data['text_json'] ?? '');

        return $this->view(
            '/set/sysMessageLog/add',
            [
                'data'        => $data,
                'statusList'  => $this->model::getStatusList(),
                'JumpActionList' => CommonConst::getAction(true),
            ]
        );
    }
}
