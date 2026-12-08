<?php

declare (strict_types=1);

namespace app\admin\controller\payx;

use app\AdminController;
use app\common\model\payx\PayxMethod as PayxMethodModel;
use app\common\model\payx\PayxCompany as PayxCompanyModel;
use app\common\model\payx\Country as CountryModel;
use support\Response;
use think\helper\Str;
use think\facade\Db;

/**
 * payx_method
 * 充值渠道
 * <!---->
 * Class Method
 * @package app\admin\controller\payx
 */
class Method extends AdminController
{
    /**
     * PayxMethod模型对象
     * @var \app\common\model\payx\PayxMethod
     */

    public function __construct()
    {
        parent::__construct();
        $this->model = new PayxMethodModel;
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

            $companyList = PayxCompanyModel::selectList();
            $countryList = CountryModel::selectList();
            foreach ($list as &$item) {
                $item['company_name'] = $companyList[$item['company_id']] ?? '--';
                $item['type_text'] = PayxMethodModel::TYPE_LIST[$item['type']] ?? '--';
                $item['wallet_type_text'] = PayxMethodModel::WALLET_TYPE_LIST[$item['wallet_type']] ?? '--';
                $item['icon'] = cdnurl($item['icon']);
                // 支持国家：逗号分隔的国家ID映射为名称
                $countryNames = [];
                foreach (array_filter(explode(',', (string)($item['country_ids'] ?? ''))) as $cid) {
                    $countryNames[] = $countryList[$cid] ?? $cid;
                }
                $item['country_names'] = $countryNames ? implode('，', $countryNames) : '--';
            }
            unset($item);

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

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        return $this->view(Str::lower(request()->getController()) . '/add', [
            'data' => $data
        ]);
    }

    /**
     * 数据预处理：可空数值字段空字符串转 null，避免严格模式写入报错
     *
     * @param array $post
     * @return array
     */
    public function insert_before(array $post = []): array
    {
        foreach (['amount_min', 'amount_max', 'rate', 'wallet_type'] as $field) {
            if (array_key_exists($field, $post) && $post[$field] === '') {
                $post[$field] = null;
            }
        }
        if (array_key_exists('company_id', $post) && $post['company_id'] === '') {
            $post['company_id'] = 0;
        }
        // 支持国家：仅保留正整数ID，去重后统一存为逗号分隔字符串（提交可能为数组或字符串）
        if (array_key_exists('country_ids', $post)) {
            $countryIds = is_array($post['country_ids']) ? $post['country_ids'] : explode(',', (string)$post['country_ids']);
            $countryIds = array_values(array_unique(array_filter(array_map('intval', $countryIds))));
            $post['country_ids'] = $countryIds ? implode(',', $countryIds) : '';
        }
        return $post;
    }

    /**
     * 删除资源
     * @return Response|void
     */
    public function del()
    {
        $post = \request()->post();
        $id = $post['id'] ?? input('id');
        $network = Db::name('payx_network')->where('method_id', $id)->find();
        $giftcardItem = Db::name('payx_giftcard_item')->where('method_id', $id)->find();
        if ($network || $giftcardItem) {
            return $this->error('请先删除该充值渠道下面的网络或礼品卡明细');
        }
        $this->model->where(['id' => $id])->delete();
        return $this->success('删除成功！');
    }

}
