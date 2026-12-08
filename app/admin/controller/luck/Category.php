<?php
declare (strict_types = 1);
namespace app\admin\controller\luck;

use app\AdminController;
use app\common\model\goods\GoodsCategory;
use support\Response;
use app\common\model\luck\LuckGoodsCategory as LuckGoodsCategoryModel;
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
        $this->model = new LuckGoodsCategoryModel;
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
                ->order($sort, $order)
                ->limit($limit)
                ->page($page)
                ->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
                $item['num'] = 0;
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/luck/category/index');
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

            if (!count($post['goods_category_ids'])) {
                return $this->error('请勾选饰品分类');
            }

            $luckCategoryIdArrs = $this->model->where('status', 1)
                ->whereNotNull('goods_category_ids')
                ->column('goods_category_ids');
            $luckCategoryIds = [];
            if (count($luckCategoryIdArrs)) {
                foreach ($luckCategoryIdArrs as $luckCategoryIdArr) {
                    $luckCategoryIdArr = explode(',', $luckCategoryIdArr);
                    foreach ($luckCategoryIdArr as $luckCategoryId) {
                        $luckCategoryIds[] = $luckCategoryId;
                    }
                }
            }
            if ($post['goods_category_ids']) {
                if ($luckCategoryIds) {
                    foreach ($luckCategoryIds as $item) {
                        if (in_array($item, $post['goods_category_ids'])) {
                            return $this->error('勾选饰品分类已被使用，请选择其他分类');
                        }
                    }
                }
                $post['goods_category_ids'] = implode(',', $post['goods_category_ids']);
            }

            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }

        return $this->view(
            '/luck/category/add',
            [
                'data' => $this->getTableFields(),
                'categoryList' => GoodsCategory::list()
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
            if (!count($post['goods_category_ids'])) {
                return $this->error('请勾选饰品分类');
            }

            $luckCategoryIdArrs = $this->model->where('status', 1)
                ->where('id', '<>', $id)
                ->whereNotNull('goods_category_ids')
                ->column('goods_category_ids');
            $luckCategoryIds = [];
            if (count($luckCategoryIdArrs)) {
                foreach ($luckCategoryIdArrs as $luckCategoryIdArr) {
                    $luckCategoryIdArr = explode(',', $luckCategoryIdArr);
                    foreach ($luckCategoryIdArr as $luckCategoryId) {
                        $luckCategoryIds[] = $luckCategoryId;
                    }
                }
            }
            if ($post['goods_category_ids']) {
                if ($luckCategoryIds) {
                    foreach ($luckCategoryIds as $item) {
                        if (in_array($item, $post['goods_category_ids'])) {
                            return $this->error('勾选饰品分类已被使用，请选择其他分类');
                        }
                    }
                }
                $post['goods_category_ids'] = implode(',', $post['goods_category_ids']);
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }
        return $this->view(
            '/luck/category/add',
            [
            'data' => $data,
            'categoryList' => GoodsCategory::list()
            ]
        );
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
        $goodsId = Db::name('luck_goods')->column('goods_id');
        if ($goodsId) {
            $categoryIds = Db::name('goods')->whereIn('id', array_unique($goodsId))->column('category_id');
            $luckCategoryIdArrs = $this->model->where('status', 1)
                ->whereNotNull('goods_category_ids')
                ->column('goods_category_ids');
            $luckCategoryIds = [];
            if (count($luckCategoryIdArrs)) {
                foreach ($luckCategoryIdArrs as $luckCategoryIdArr) {
                    $luckCategoryIdArr = explode(',', $luckCategoryIdArr);
                    foreach ($luckCategoryIdArr as $luckCategoryId) {
                        $luckCategoryIds[] = $luckCategoryId;
                    }
                }
            }
            if ($luckCategoryIds) {
                foreach ($luckCategoryIds as $item) {
                    if (in_array($item, array_unique($categoryIds))) {
                        return $this->error('请先删除该分类下的饰品');
                    }
                }
            }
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
        return $this->view('/luck/category/svga', ['image' => getenv('cdn_url') . $image]);
    }
}
