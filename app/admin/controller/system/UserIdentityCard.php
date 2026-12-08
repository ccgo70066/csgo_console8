<?php

namespace app\admin\controller\system;

use app\admin\model\UserIdentityCard as UserIdentityCardModel;
use app\AdminController;
use app\common\service\BaseService;
use support\Response;
use think\facade\Db;
use think\helper\Str;
use util\minio\Minio;

class UserIdentityCard extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserIdentityCardModel;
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
            $uid = input('uid', '');
            $status = input('status', '');
            $where = [];

            if (!empty($uid)) {
                $where[] = ['uai.user_id', '=', $uid];
            }
            if (!empty($status)) {
                $where[] = ['uai.status', '=', $status];
            }


            $count = $this->model->alias('uai')->leftJoin('user', 'user.id = uai.user_id')->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $order = !array_key_exists('sort', $this->model->getFields()) ? 'uai.id' : 'sort';
            $list = $this->model->alias('uai')
                ->leftJoin('user user', 'user.id = uai.user_id')
                ->leftJoin('admin admin', 'admin.id = uai.audit')
                ->field('admin.name as audit_name,uai.status,user.uid,uai.id,uai.u_type,uai.user_id,uai.back,uai.front,user.nickname,uai.audit_time,uai.create_time,uai.update_time,uai.number,uai.real_name')
                ->where($where)
                ->order('uai.audit =1 desc')
                ->order($order, 'desc')
                ->limit($limit)
                ->page($page)
                ->select()->toArray();

            foreach ($list as &$item) {
                $item['back'] = cdnurl($item['back']);
                $item['front'] = cdnurl($item['front']);
            }


            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/system/useridentitycard/index');
    }

    /**
     * 删除
     */
    public function del()
    {
        $post = (array)input('id');

        foreach ($post as $v) {
            $data = $this->model->find($v);

            Db::name('user_identity')->delete(['id' => $v,]);
//            Db::name('user')->where('id', $data['user_id'])->update(['identity' => 1]);
            $minio = new Minio();
            $minio->deleteObject($data['front']);
            $minio->deleteObject($data['back']);
        }

        return $this->success('删除成功！');
    }

    /**
     * 通过
     * @return Response|void
     */
    public function through()
    {
        if (request()->isAjax()) {
            $ids = (array)input('id');
            $status = input('status', 2);
            if (empty($ids)) {
                return $this->error('请选择要操作的数据后再试');
            }
            foreach ($ids as $id) {
                $data = $this->model->find($id);


                if (!$data || $data['status'] != 1) {
                    continue;
                }
                try {
                    $this->model->through($id, $status);
                    if ($status == 2) {
                        Db::name('user')->where('id', $data['user_id'])->update(['identity' => $data['number'], 'real_name' => $data['real_name']]);
                        BaseService::sendNotice($data['user_id'], 'Real-name authentication approved!');
                    } elseif ($status == 3) {
                        BaseService::sendNotice($data['user_id'], 'Real-name authentication failed!');
                    }
                } catch (\Throwable $th) {
                    error_log_out($th);
                    return $this->error($th->getMessage());
                }
            }
            return $this->success();
        }
        return $this->error();
    }

    public function nothrough()
    {
        if (request()->isAjax()) {
            $ids = (array)input('id');
            $status = input('status', 3);
            if (empty($ids)) {
                return $this->error('请选择要操作的数据后再试');
            }
            foreach ($ids as $id) {
                $data = $this->model->find($id);
                if (!$data || $data['status'] != 1) {
                    continue;
                }
                try {
                    $this->model->through($id, $status);
                    Db::name('user')->where('id', $data['user_id'])->update(['ava_status' => $status]);
                    if ($status == 2) {
                        Db::name('user')->where('id', $data['user_id'])->update(['avatar' => $data['img_url']]);
                        Db::name('battle_ranking_list')->where('user_id', $data['user_id'])->update(['avatar' => $data['img_url']]);
                        BaseService::sendNotice($data['user_id'], 'Your avatar has been approved!');
                    } elseif ($status == 3) {
                        BaseService::sendNotice($data['user_id'], 'Your avatar is not compliant, please upload a new one!');
                    }
                } catch (\Throwable $th) {
                    return $this->error($th->getMessage());
                }
            }
            return $this->success();
        }
        return $this->error();
    }

}
