<?php

declare (strict_types=1);

namespace app\admin\controller\payx;

use app\AdminController;
use app\common\model\payx\PayxGiftcardItem as PayxGiftcardItemModel;
use app\common\model\payx\PayxMethod as PayxMethodModel;
use support\Response;

/**
 * payx_giftcard_item
 * 礼品卡面值
 * <!---->
 * Class GiftcardItem
 * @package app\admin\controller\payx
 */
class GiftcardItem extends AdminController
{
    /**
     * 视图目录（Str::snake(GiftcardItem) = giftcard_item）
     */
    protected $viewDir = 'payx/giftcard_item';

    /**
     * PayxGiftcardItem模型对象
     * @var \app\common\model\payx\PayxGiftcardItem
     */

    public function __construct()
    {
        parent::__construct();
        $this->model = new PayxGiftcardItemModel;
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
                $sort = $field;
            } else {
                $sort = 'weigh';
                $order = 'asc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();

            $methodList = PayxMethodModel::column('name', 'id');
            foreach ($list as &$item) {
                $item['method_name'] = $methodList[$item['method_id']] ?? '--';
            }
            unset($item);

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view($this->viewDir . '/index');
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

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view($this->viewDir . '/add', ['data' => $this->getTableFields()]);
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

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        return $this->view($this->viewDir . '/add', [
            'data' => $data
        ]);
    }

    /**
     * 数据预处理：可空字段空字符串转 null，避免严格模式写入报错
     *
     * @param array $post
     * @return array
     */
    public function insert_before(array $post = []): array
    {
        foreach (['image', 'background', 'color'] as $field) {
            if (array_key_exists($field, $post) && $post[$field] === '') {
                $post[$field] = null;
            }
        }
        return $post;
    }

}
