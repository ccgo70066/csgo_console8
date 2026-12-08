<?php

declare(strict_types=1);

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
use app\common\model\ErrorLog as ErrorLogModel;
use support\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Db;

/**
 * 错误日志管理
 * Class User
 * @package app\common\model
 */
class ErrorLog extends AdminController
{
    /**
     * @var array
     */
    // 初始化函数
    public function __construct()
    {
        parent::__construct();
        $this->model = new ErrorLogModel();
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
            $limit = (int)input('limit', 10);
            $where = [];
            if (!empty($post['dir'])) {
                $where[] = ['dir', '=', $post['dir']];
            }
            if (!empty($post['error_message'])) {
                $where[] = ['error_message', 'like', rtrim(trim($post['error_message']))];
            }
            if (!empty($post['file'])) {
                $where[] = ['file', 'like', rtrim(trim($post['file']))];
            }
            if (!empty($post['create_time'])) {
                $time = explode(' - ', $post['create_time']);
                $where[] = ['create_time', 'BETWEEN',$time];
            }
            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $order = 'create_time';
            $list = $this->model->where($where)
                ->order($order, 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/error_log/index', []);
    }


    /**
     * 详情
     */
    public function detail()
    {
        $id = input('id');
        $data = $this->model->find($id);
        return view('/error_log/detail', [
            'data' => $data,
        ]);
    }
    
    public function del()
    {
        $this->model->where('_id','<>','0')->delete();
        return $this->success('删除成功');
    }
}
