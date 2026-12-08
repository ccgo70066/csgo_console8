<?php

declare(strict_types=1);

namespace app\admin\controller\user;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\model\user\UserFilter as UserFilterModel;
use support\Response;

/**
 * UserFilter
 * 用户-用户分组
 * Class UserFilter
 * @package app\admin\controller\user
 */
class UserFilter extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserFilterModel();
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
            $where = $this->buildSelectParams();
            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $subQuery = $this->model->field('id')->where($where)
                ->order('id', 'desc')
                ->limit($limit)
                ->page($page)
                ->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order('id', 'desc')->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/user/userFilter/index');
    }

    /**
     * 添加资源
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $post = $this->preFilterFields($post);
            if (!is_array($post)) {
                return $this->error($post);
            }

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        $data = $this->getTableFields();
        $data['message_json'] = CommonConst::langRows($data['message_json'] ?? '');
        return $this->view(
            '/user/userFilter/add',
            [
                'data'               => $data,
                'conditionJson'      => json_encode(UserFilterModel::getDefaultCondition(), JSON_UNESCAPED_UNICODE),
                'conditionTypes'     => json_encode(UserFilterModel::getConditionTypes(), JSON_UNESCAPED_UNICODE),
                'conditionOperators' => json_encode(UserFilterModel::getOperators(), JSON_UNESCAPED_UNICODE),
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
        if (!$data) {
            return $this->error('该分组不存在或者已被删除');
        }

        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
            $post = $this->preFilterFields($post);
            if (!is_array($post)) {
                return $this->error($post);
            }

            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        // 解析 message_json 为键值对供表单回显（并补齐 langArr 语言 key）
        $data['message_json'] = CommonConst::langRows($data['message_json'] ?? '');

        // 规则json回显, 缺失时使用默认规则
        $conditionJson = $data['condition_json'];
        if (empty($conditionJson) || json_decode((string)$conditionJson, true) === null) {
            $conditionJson = json_encode(UserFilterModel::getDefaultCondition(), JSON_UNESCAPED_UNICODE);
        }

        return $this->view(
            '/user/userFilter/add',
            [
                'data'               => $data,
                'conditionJson'      => $conditionJson,
                'conditionTypes'     => json_encode(UserFilterModel::getConditionTypes(), JSON_UNESCAPED_UNICODE),
                'conditionOperators' => json_encode(UserFilterModel::getOperators(), JSON_UNESCAPED_UNICODE),
            ]
        );
    }

    /**
     * 过滤表外字段并校验规则json
     * @param array $post
     * @return array|string
     */
    protected function preFilterFields(array $post)
    {
        $post = array_intersect_key($post, array_flip(['id', 'name', 'message_json', 'condition_json', 'status']));

        if (trim((string)($post['name'] ?? '')) === '') {
            return '名称不能为空';
        }

        // 提示语多语言json, 非法时置空
        if (isset($post['message_json']) && json_decode((string)$post['message_json'], true) === null) {
            $post['message_json'] = null;
        }

        // 规则json校验并按类型定义归一化
        $condition = json_decode((string)($post['condition_json'] ?? ''), true);
        if (!is_array($condition)) {
            return '自动筛选条件格式不正确';
        }
        $types = array_keys(UserFilterModel::getConditionTypes());
        $operators = array_keys(UserFilterModel::getOperators());
        $result = [];
        foreach ($condition as $item) {
            if (!is_array($item) || !in_array($item['type'] ?? '', $types, true)) {
                continue;
            }
            $row = [
                'type'     => $item['type'],
                'operator' => in_array($item['operator'] ?? '', $operators, true) ? $item['operator'] : '>=',
                'value'    => is_numeric($item['value'] ?? null) ? $item['value'] + 0 : 0,
            ];
            if ($item['type'] === 'custom_play_amount') {
                $row['start'] = (string)($item['start'] ?? '');
                $row['end'] = (string)($item['end'] ?? '');
            }
            $row['switch'] = (int)($item['switch'] ?? 0) ? 1 : 0;
            $result[] = $row;
        }
        $post['condition_json'] = json_encode($result, JSON_UNESCAPED_UNICODE);

        return $post;
    }
}
