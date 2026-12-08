<?php
declare (strict_types = 1);
namespace app\admin\controller\goods;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use support\Response;
use util\minio\Minio;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use think\facade\Db;

/**
 * goods
 * 饰品管理
 * Class Goods
 * @package app\admin\controller
 */
class Category extends AdminController
{

    public function __construct()
    {
        parent::__construct();
        $this->model = new GoodsCategoryModel;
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
                $sort  = $field;
            } else {
                $sort = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
                $order = 'asc';
            }
            $subQuery = $this->model->field('id')->where($where)
                ->order('pid','asc')
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order('pid','asc')->order($sort, $order)->select()->toArray();
            $parentCate = $this->model->where('pid',0)->column('name','id');
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['num'] = 0;
                $item['pid_name'] = $item['pid'] ? $parentCate[$item['pid']] : '-';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/goods/category/index');
    }

    /**
     * 添加
     * @return Response|void
     */
    public function add()
    {
        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());
//            $post = $this->insert_before($post);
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
        $data = $this->getTableFields();
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        return $this->view('/goods/category/add', ['data' => $data]);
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
            dump($post);
            if (empty($post) || !is_array($post)) {
                return $this->error($post);
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        // 解析 name_json 为键值对供表单回显（并补齐 langArr 语言 key）
        $data['name_json'] = CommonConst::langRows($data['name_json'] ?? '');
        return $this->view('/goods/category/add', [
            'data' => $data
        ]);
    }


    /**
     * 删除
     */
    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        if (!$data) {
            return $this->error('该分类不存在或者已被删除');
        }
        $box = Db::name('goods')->where('category_id', $post['id'])->find();
        if ($box) {
            return $this->error('请先删除该分类下的饰品');
        }
        $this->model->where(['id' => $post['id'],])->delete();
        return $this->success('删除成功！');
    }

    //加载svga动画弹窗
    public function svga()
    {
        $id = input('id');
        $data = $this->model->find($id);
        if (!empty($data)) {
            $image = $data['image'];
        } else {
            $image = '';
        }
        return $this->view('/goods/category/svga', ['image' => getenv('cdn_url') . $image]);
    }
}
