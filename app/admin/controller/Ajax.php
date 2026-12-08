<?php
declare (strict_types = 1);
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
use app\common\library\ResultCode;
use app\common\library\Upload;
use app\common\model\user\User;

/**
 * Ajax类
 * Class Ajax
 * @package app\admin\controller
 */
class Ajax extends AdminController
{
    /**
     * 测试接口
     * @return \support\Response
     */
    public function index(): \support\Response
    {
        return json(ResultCode::SUCCESS);
    }

    /**
     * 文件上传
     * @return \support\Response|void
     * @throws \Exception
     */
    public function upload()
    {
        if (request()->isPost()) {
            $dir = input('dir') ?: (input('upload_dir')?: '') ;

            $file = Upload::instance()->upload($dir);
            if (!$file) {
                return $this->error(Upload::instance()->getError());
            }
            return json($file);
        }
    }

    /**
     * 远程下载图片
     * @return mixed
     */
    public function getImage()
    {
        if (request()->isPost()) {
            $file = Upload::instance()->download(input('url'));
            if (!$file) {
                return $this->error(Upload::instance()->getError());
            }
            return json($file);
        }
    }


    public function select_user()
    {
        $model = new User();
        if (request()->isAjax()) {
            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $all   = \request()->all();

            $where = [];
            if (!empty($all['user_id'])) {
                $where[] = ['user.id', '=', (int)$all['user_id']];
            }
            if (!empty($all['nickname'])) {
                $where[] = ['user.nickname', 'like', '%' . $all['nickname'] . '%'];
            }
            if (!empty($all['type'])) {
                $where[] = ['user.type', '=', $all['type']];
            }

            $count = $model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)
                ->where('user.status', 1)
                ->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $model->alias('user')
                ->leftJoin('user_business business', 'business.id = user.id')
                ->where($where)
                ->where('user.status', 1)
                ->field('user.id,user.id as user_id,user.nickname,user.avatar,user.type,user.status,user.is_online,user.join_time,user.login_time,
                business.amount,business.mall_amount,business.total_recharge,business.total_amount')
                ->order('user.id desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            foreach ($list as $key => $value) {
                $list[$key]['avatar']      = cdnurl($value['avatar']);
                $list[$key]['mall_amount'] = $value['mall_amount'] ?? 0;
                $list[$key]['amount']      = $value['amount'] ?? 0;
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/ajax/select_user',
            [
                'typeArray' => $model::getTypeMaps(),
                'user_id'   => (int)input('user_id', 0),
            ]
        );
    }

}
