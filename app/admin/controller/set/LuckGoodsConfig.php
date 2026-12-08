<?php
declare (strict_types = 1);
namespace app\admin\controller\set;

use app\AdminController;
use app\common\model\user\User as UserModel;
use support\Response;
use app\common\model\luck\LuckGoodsConfig as LuckGoodsConfigModel;
use think\facade\Db;

/**
 * LuckGoodsConfig
 * 幸运饰品配置管理
 * Class LuckGoodsConfig
 */
class LuckGoodsConfig extends AdminController
{

    public function __construct()
    {
        parent::__construct();
        $this->model = new LuckGoodsConfigModel;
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
                $sort  = $field;
            } else {
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'asc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/set/luckGoodsConfig/index');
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

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view(
            '/set/luckGoodsConfig/add',
            [
                'data' => $this->getTableFields(),
                'statusList' => $this->model::getStatusList(),
                'userTypes' => UserModel::getTypeMaps(),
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

        /**
         * 默认共享模板
         */
        return $this->view(
            '/set/luckGoodsConfig/add',
            [
                'data' => $data,
                'statusList' => $this->model::getStatusList(),
                'userTypes' => UserModel::getTypeMaps(),
            ]
        );
    }

    /**
     * 重置沉底次数
     */
    public function clearBottomData()
    {
        $post = \request()->post();
        $ids = $post['ids'];
        if (!count($ids)) {
            return $this->error('参数错误');
        }

        try {
            foreach ($ids as $id) {
                $pattern = "luck_goods_config:$id";
                cache_clear($pattern);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
            return $this->error($exception->getMessage());
        }
        return $this->success('操作成功！');
    }
}
