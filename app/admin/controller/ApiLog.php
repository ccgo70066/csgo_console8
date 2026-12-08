<?php
declare (strict_types=1);
// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\admin\controller;


use app\AdminController;
use app\common\model\ApiLog as ApiLogModel;
use support\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

/**
 * api日志管理
 * Class User
 * @package app\common\model
 */
class ApiLog extends AdminController
{
    /**
     * @var array
     */


    // 初始化函数
    public function __construct()
    {
        parent::__construct();
        $this->model = new ApiLogModel();
    }

    /**
     * 获取资源
     * @return Response
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function index(): \support\Response
    {

        if (request()->isAjax()) {
            $post = \request()->all();
            $page = (int)input('page', 1);
            $limit = (int)input('limit',10);
            $where = [];
            if (!empty($post['uid'])) {
                $where[] = ['id', '=', $post['uid']];
            }
            if (!empty($post['user_id'])) {
                $where[] = ['user_id', '=', (int)$post['user_id']];
            }
            if (!empty($post['method'])) {
                $where[] = ['method', '=', $post['method']];
            }
            if (!empty($post['ip'])) {
                $where[] = ['ip', '=', $post['ip']];
            }
            if (!empty($post['controller'])) {
                $where[] = ['controller', '=', $post['controller']];
            }
            if (!empty($post['action'])) {
                $where[] = ['action', '=', $post['action']];
            }
            if (!empty($post['userId'])) {
                $where[] = ['userId', '=', (int)$post['userId']];
            }
            if (!empty($post['code'])) {
                $where[] = ['code', '=', (int)$post['code']];
            }
            if (!empty($post['create_time'])) {
                $time = explode(' - ', $post['create_time']);
                $where[] = ['create_time', 'BETWEEN',$time];
            }
            if (!empty($post['order_no'])) {
                $where[] = ['order_no', '=', (string)$post['order_no']];
            }
            if (!empty($post['api_code']) || (isset($post['api_code']) && $post['api_code']== '0')) {
                $where[] = ['api_code', '=', (int)$post['api_code']];
            }
            if (!empty($post['slow'])) {
                $where[] = ['slow', '=', 1];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $list = $this->model->where($where)->order('_id', 'desc')->limit($limit)->page($page)->select()->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/api_log/index', []);
    }


    /**
     * 详情
     */
    public function detail(){

        $id = input('id');
        $data = $this->model->find($id);

        return view('/api_log/detail', [
            'data' => $data,
        ]);

    }


    /**
     * 删除
     * @return Response|void
     */
    public function del()
    {
        $this->model->where('code', '>=', 0)->delete();
        return $this->success();
    }

}
