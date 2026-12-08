<?php

declare (strict_types=1);

namespace app\admin\controller\payx;

use app\AdminController;
use app\common\model\payx\PayxOrder as PayxOrderModel;
use app\common\model\payx\PayxPromocode as PayxPromocodeModel;
use app\common\model\user\User as UserModel;
use support\Response;

/**
 * payx_promocode
 * 促销码
 * <!---->
 * Class Promocode
 * @package app\admin\controller\payx
 */
class Promocode extends AdminController
{
    /**
     * 视图目录（Str::snake(Promocode) = promocode）
     */
    protected $viewDir = 'payx/promocode';

    /**
     * PayxPromocode模型对象
     * @var \app\common\model\payx\PayxPromocode
     */

    public function __construct()
    {
        parent::__construct();
        $this->model = new PayxPromocodeModel;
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
                $sort = 'id';
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();

            // 映射所属用户昵称、类型文本
            $userIds = array_values(array_filter(array_unique(array_column($list, 'user_id'))));
            $userList = $userIds ? UserModel::whereIn('id', $userIds)->column('nickname', 'id') : [];
            foreach ($list as &$item) {
                $item['user_name'] = $item['user_id'] ? ($userList[$item['user_id']] ?? '--') : '通用';
                $item['type_text'] = PayxPromocodeModel::TYPE_LIST[$item['type']] ?? '--';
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

            // 促销码唯一校验
            if ($this->model->where('code', $post['code'])->find()) {
                return $this->error('促销码已存在');
            }

            // 比例类型校验上限
            $check = $this->checkRatioLimit($post);
            if ($check !== true) {
                return $this->error($check);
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

            // 促销码唯一校验（排除自身）
            if ($this->model->where('code', $post['code'])->where('id', '<>', $post['id'])->find()) {
                return $this->error('促销码已存在');
            }

            // 比例类型校验上限
            $check = $this->checkRatioLimit($post);
            if ($check !== true) {
                return $this->error($check);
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
     * 删除资源
     * 已有使用次数的促销码不允许删除，避免历史订单的优惠数据失去来源
     * @return Response|void
     */
    public function del()
    {
        $ids = array_values(array_filter((array)input('id')));
        if (empty($ids)) {
            return $this->error('请选择要操作的数据后再试');
        }

        foreach ($ids as $id) {
            $data = $this->model->find($id);
            if (!$data) {
                return $this->error('该促销码不存在或者已被删除');
            }

            // 使用次数字段可能失真（清零或手工维护），再以成功订单数兜底校验
            if ((int)$data['use_count'] > 0 || $this->getUsedOrderCount((string)$data['code']) > 0) {
                return $this->error("促销码[{$data['code']}]已有使用次数，无法删除");
            }
        }

        $this->status = $this->model->whereIn('id', $ids)->delete();
        return $this->status ? $this->success('删除成功！') : $this->error();
    }

    /**
     * 统计促销码关联的成功订单数
     * 订单表促销码为用户下单时输入，大小写形式均需匹配
     *
     * @param string $code
     * @return int
     */
    private function getUsedOrderCount(string $code): int
    {
        if ($code === '') {
            return 0;
        }
        $codes = array_values(array_unique([strtoupper($code), strtolower($code)]));
        return PayxOrderModel::where('status', 1)->whereIn('promocode', $codes)->count();
    }

    /**
     * 校验：优惠类型为比例时，value 不能大于系统配置 promocode_max_limit
     *
     * @param array $post
     * @return string|bool 通过返回 true，否则返回错误信息
     */
    private function checkRatioLimit(array $post)
    {
        if (($post['type'] ?? '') != 1) {
            return true;
        }
        $maxLimit = (float)get_site_config('promocode_max_limit');
        if ($maxLimit <= 0) {
            return true;
        }
        $value = (float)($post['value'] ?? 0);
        if ($value > $maxLimit) {
            return "比例不能大于系统配置上限({$maxLimit})";
        }
        return true;
    }

    /**
     * 数据预处理：促销码去空格大写；可空数值字段空串转 null，非空数值字段空串归 0，避免严格模式写入报错
     *
     * @param array $post
     * @return array
     */
    public function insert_before(array $post = []): array
    {
        if (array_key_exists('code', $post) && is_string($post['code'])) {
            $post['code'] = mb_strtoupper(trim($post['code']));
        }
        foreach (['use_count', 'total_amount'] as $field) {
            if (array_key_exists($field, $post) && $post[$field] === '') {
                $post[$field] = null;
            }
        }
        foreach (['user_id', 'value'] as $field) {
            if (array_key_exists($field, $post) && $post[$field] === '') {
                $post[$field] = 0;
            }
        }
        return $post;
    }

}
