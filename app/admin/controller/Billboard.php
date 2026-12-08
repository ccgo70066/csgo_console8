<?php

declare(strict_types=1);

namespace app\admin\controller;


use app\AdminController;
use app\common\model\box\Box;
use app\common\model\roll\Roll;
use support\Response;
use think\helper\Str;
use util\minio\Minio;
use Webman\Http\Request;
use app\admin\model\Billboard as BillboardModel;
use app\common\ConstDefined\CommonConst;
/**
 * billboard
 * 轮播管理
 * Class Billboard
 * @package app\admin\controller
 */
class Billboard extends AdminController
{
    /**
     * Billboard模型对象
     * @var \app\admin\model\Billboard
     */


    public function __construct()
    {
        parent::__construct();
        $this->model = new BillboardModel();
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
                $order = 'desc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();
            foreach ($list as &$item) {
                $item['image'] = cdnurl($item['image']);
            }

            return $this->success('查询成功', null, $list, $count);
        }
        return $this->view('', [
            'JumpActionList' => CommonConst::getAction(true)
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
            if ($post['action'] == 'richText') {
                $post['action_url'] = $post['richText'] ?? '';
            }
            if ($post['status'] == 1 && $post['action'] == 'details') {
                if (empty($post['action_url']) || !is_numeric($post['action_url'])) {
                    return $this->error('该roll房id设置错误');
                }
                $roll = Roll::where('id', (int)$post['action_url'])->where('is_show', 1)->count();
                if (!$roll) {
                    return $this->error('该roll房不存在');
                }
            }
            if ($post['status'] == 1 && $post['action'] == 'lottery') {
                if (empty($post['action_url']) || !is_numeric($post['action_url'])) {
                    return $this->error('该盒子id设置错误');
                }
                $box = Box::where('id', (int)$post['action_url'])->where('status', 1)->count();
                if (!$box) {
                    return $this->error('该盒子不存在或者已下架');
                }
            }
            $this->status = $this->model->create($post);
            return $this->status ? $this->success() : $this->error();
        }
        $data = $this->getTableFields();
        return $this->view('', [
            'data' => $data,
            'JumpActionList' => CommonConst::getAction(true),
            'langArr' => CommonConst::langArr(),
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
        if (
            !$this->auth->SuperAdmin() && $this->dataLimit
            && in_array($this->dataLimitField, $this->model->getFields())
        ) {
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
            if ($post['action'] == 'richText') {
                $post['action_url'] = $post['richText'] ?? '';
            }
            if ($post['status'] == 1 && $post['action'] == 'details') {
                if (empty($post['action_url']) || !is_numeric($post['action_url'])) {
                    return $this->error('该roll房id设置错误');
                }
                $roll = Roll::where('id', (int)$post['action_url'])->where('is_show', 1)->count();
                if (!$roll) {
                    return $this->error('该roll房不存在');
                }
            }
            if ($post['status'] == 1 && $post['action'] == 'lottery') {
                if (empty($post['action_url']) || !is_numeric($post['action_url'])) {
                    return $this->error('该盒子id设置错误');
                }
                $box = Box::where('id', (int)$post['action_url'])->where('status', 1)->count();
                if (!$box) {
                    return $this->error('该盒子不存在或者已下架');
                }
            }

            if ($post['image'] != $data['image']) {
                $minio = new Minio();
                $minio->deleteObject($data['image']);
            }
            $this->status = $this->model->update($post);
            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        return $this->view(Str::lower(request()->getController()) . '/add', [
            'data' => $data,
            'JumpActionList' => CommonConst::getAction(true),
            'langArr' => CommonConst::langArr(),
        ]);
    }


    public function del()
    {
        $post = \request()->post();
        $data = $this->model->find($post['id']);
        $minio = new Minio();
        $minio->deleteObject($data['image']);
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
        return $this->view('', ['image' => getenv('cdn_url') . $image]);
    }
}
