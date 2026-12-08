<?php

declare (strict_types=1);

namespace app\admin\controller\payx;

use app\AdminController;
use app\common\model\payx\PayxCompany as PayxCompanyModel;
use support\Response;
use think\helper\Str;
use think\facade\Db;

/**
 * payx_company
 * 支付公司
 * <!---->
 * Class Company
 * @package app\admin\controller\payx
 */
class Company extends AdminController
{
    /**
     * PayxCompany模型对象
     * @var \app\common\model\payx\PayxCompany
     */

    public function __construct()
    {
        parent::__construct();
        $this->model = new PayxCompanyModel;
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    public function index()
    {
        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit',10);
            $field = input('field', '');
            $order = input('order', '');
            $where = $this->buildSelectParams();
            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if($field && $order){
                $sort  = $field;
            }else{
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view();
    }


    /**
     * 添加资源
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $post = $this->insert_before($post);
            if ($this->dataLimit) {
                $post[$this->dataLimitField] = request()->adminInfo['id'];
            }

            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }

            $post['name'] = mb_strtoupper($post['name']);
            $post['code'] = mb_strtoupper($post['code']);
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view('', ['data' => $this->getTableFields()]);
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
            $post = $this->insert_before($post);
            $validate = $this->isValidate ? get_class($this->model) : $this->isValidate;
            $post = request_validate_rules($post, $validate, $this->scene);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }

            $post['name'] = mb_strtoupper($post['name']);
            $post['code'] = mb_strtoupper($post['code']);
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        $data['extend_json'] && $data['extend_json'] = unserialize($data['extend_json']);
        return $this->view(Str::lower(request()->getController()) . '/add', [
            'data' => $data
        ]);
    }

    /**
     * 数据预处理
     *
     * @param array $post
     * @return array
     */
    public function insert_before(array $post = []): array
    {
        if (!empty($post['extend_json'])) {
            $extend = [];
            foreach ($post['extend_json']['key'] as $key => $value) {
                $extend[$value] = $post['extend_json']['value'][$key];
            }
            $post['extend_json'] = serialize($extend);
        }
        return $post ?: [];
    }


    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $payx_method = Db::name('payx_method')->where('company_id', $post['id'])->find();
        if ($payx_method) {
            return $this->error('请先删除该支付公司下面的支付方式');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

}
