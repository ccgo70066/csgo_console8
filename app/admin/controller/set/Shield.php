<?php
declare (strict_types = 1);
namespace app\admin\controller\set;
use app\AdminController;
use app\common\model\set\Shield as ShieldModel;
use support\Response;


/**
 * shield
 *
 * <!---->
 * Class Shield
 * @package app\admin\controller
 */
class Shield extends AdminController
{
    /**
     * Shield模型对象
     * @var \app\common\model\Shield
     */

    public function __construct()
    {
        parent::__construct();

        $this->model = new ShieldModel;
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
                $order = 'asc';
            }
            $subQuery = $this->model->field('id')->where($where)->order($sort, $order)->limit($limit)->page($page)->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->where('id in' . $subQuery)->order($sort, $order)->select()->toArray();

            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('');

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
            //   isset($post['name']) && $post['name'] == strtolower($post['name']);
            //  $this->status = $this->model->create($post);

            //批量添加关键词
            if(array_key_exists('name',$post)){
                if(is_array($post['name'])){
                    foreach ($post['name'] as $k=>$v){
                        $insert=[


                            "name" => strtolower($v),
                        ];
                        $this->status = $this->model->create($insert);
                    }

                }
            }

            return $this->status ? $this->success() : $this->error();
        }

        return $this->view('', ['data' => $this->getTableFields()]);
    }
}
