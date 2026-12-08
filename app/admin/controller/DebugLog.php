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
use app\common\model\DebugLog2 as DebugLogModel;
use support\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;

/**
 * rpc 请求日志管理
 * Class User
 * @package app\common\model
 */
class DebugLog extends AdminController
{
    /**
     * @var array
     */


    // 初始化函数
    public function __construct()
    {
        parent::__construct();
        $this->model = new DebugLogModel();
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
            if (!empty($post['module'])) {
                // mongo 驱动 like 采用正则匹配，不支持 % 通配符，直接传关键词即为模糊匹配
                $where[] = ['module', 'like', preg_quote($post['module'], '/')];
            }
            if (!empty($post['mark'])) {
                $where[] = ['mark', '=', $post['mark']];
            }
            if (!empty($post['memo'])) {
                $where[] = ['memo', 'like', preg_quote($post['memo'], '/')];
            }
            if (!empty($post['create_time'])) {
                $time = explode(' - ', $post['create_time']);
                $where[] = ['create_time', 'BETWEEN', $time];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            // mongo 驱动按 id 排序无效，改用 _id（ObjectId 含时间戳，即为写入时序）
            $list = $this->model->where($where)->order('_id', 'desc')->limit($limit)->page($page)->select()->toArray();
            foreach ($list as &$item) {
                // mongo 中 extend 存储为数组，需序列化为字符串供表格展示
                if (is_array($item['extend'])) {
                    $item['extend'] = json_encode($item['extend'], JSON_UNESCAPED_UNICODE);
                }
                // 早期数据未写入 create_time，从 ObjectId 时间戳回补
                if (empty($item['create_time']) && !empty($item['id'])) {
                    $item['create_time'] = datetime((new \MongoDB\BSON\ObjectId($item['id']))->getTimestamp());
                }
            }
            unset($item);
            return $this->success('查询成功', null, $list, $count);
        }

        return view('/debug_log/index', []);
    }

    /**
     * 详情
     */
    public function detail()
    {
        $id = input('id');
        $data = $this->model->find($id);
        if (!$data) {
            return $this->error('not found');
        }
        $data = is_array($data) ? $data : $data->toArray();
        // mongo 中 extend 存储为数组，模板输出前需序列化为字符串
        if (isset($data['extend']) && is_array($data['extend'])) {
            $data['extend'] = json_encode($data['extend'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }
        // 早期数据未写入 create_time，从 ObjectId 时间戳回补
        if (empty($data['create_time']) && !empty($data['id'])) {
            $data['create_time'] = datetime((new \MongoDB\BSON\ObjectId($data['id']))->getTimestamp());
        }

        return view('/debug_log/detail', [
            'data' => $data,
        ]);
    }

}
