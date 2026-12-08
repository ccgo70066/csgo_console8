<?php

namespace app\admin\controller\system;

use app\admin\model\UserAuditImg as UserAuditImgModel;
use app\AdminController;
use app\common\service\BaseService;
use support\Response;
use think\facade\Db;
use think\helper\Str;
use util\minio\Minio;

class Userauditimg extends AdminController
{
    /**
     * UserAuditImg模型对象
     * @var \app\admin\model\UserAuditImg
     */

    public function __construct()
    {
        parent::__construct();
        $this->model = new UserAuditImgModel;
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
            if ($status != -1) {
                if (!empty($status)) {
                    $where[] = ['uai.status', '=', $status];
                } else {
                    $where[] = ['uai.status', '=', 1];
                }
            }


            $count = $this->model->alias('uai')->leftJoin('user', 'user.id = uai.user_id')->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $order = !array_key_exists('sort', $this->model->getFields()) ? 'uai.id' : 'sort';
            $list = $this->model->alias('uai')
                ->leftJoin('user user', 'user.id = uai.user_id')
                ->leftJoin('admin admin', 'admin.id = uai.audit')
                ->field('admin.name as audit_name,uai.status,user.uid,uai.id,uai.type,uai.u_type,uai.user_id,uai.img_url,uai.used_img_url,user.nickname,uai.audit_time,uai.create_time,uai.update_time')
                ->where($where)
                ->order($order, 'desc')
                ->limit($limit)
                ->page($page)
                ->select()->toArray();

            foreach ($list as &$item) {
                $item['img_url'] = cdnurl($item['img_url']);
                $item['used_img_url'] = cdnurl($item['used_img_url']);
            }


            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('/system/userauditimg/index');
    }


    /**
     * 编辑
     * @return Response|void
     */
    public function edit()
    {
        $id = input('id');
        $data = $this->model->alias('uai')
            ->leftJoin('user user', 'user.id = uai.user_id')
            ->field('user.id as user_id,user.uid,uai.id,uai.img_url,uai.used_img_url')->where('uai.id', $id)->find();

        if (request()->isPost()) {
            $post = $this->preRuleOutFields(\request()->post());

            $post['audit'] = session('AdminLogin.id');
            $post['audit_time'] = datetime();
            $this->status = $this->model->update($post);
            Db::name('user')->where('id', $data['user_id'])->update(['ava_status' => $post['status']]);
            if ($post['status'] == 2 && $data['uid'] && $data['img_url']) {
                Db::name('user')->where('id', $data['user_id'])->update(['avatar' => $data['img_url']]);
                Db::name('battle_ranking_list')->where('user_id', $data['user_id'])->update(['avatar' => $data['img_url']]);
                BaseService::sendNotice($data['user_id'], 'Your avatar has been approved!');
                clear_cache($data['user_id']);
//                Gateway::sendToUid($data['user_id'], Message::json(Message::CMD_USER_INFO));
            }

            if ($post['status'] == 3) {
                BaseService::sendNotice($data['user_id'], 'Your avatar is not compliant, please upload a new one!');
            }


            return $this->status ? $this->success() : $this->error();
        }

        /**
         * 默认共享模板
         */
        return $this->view(Str::lower(request()->getController()) . '/add', [
            'data' => $data
        ]);
    }


    /**
     * 删除
     */
    public function del()
    {
        $post = (array)input('id');

        foreach ($post as $v) {
            $data = $this->model->find($v);

            Db::name('user_audit_img')->delete(['id' => $v,]);
            $origin_data = $this->model->where('user_id', $data['user_id'])->where('status', 2)->find();
            if (empty($origin_data)) {
                $avatar_arr = config('site.default_avatar');
                $avatar_img = $avatar_arr[array_rand($avatar_arr)];

                Db::name('user')->where('id', $data['user_id'])->update(['avatar' => $avatar_img, 'ava_status' => 3]);
            } else {
                Db::name('user')->where('id', $data['user_id'])->update(['avatar' => $origin_data['img_url'], 'ava_status' => 3]);
            }

            $minio = new Minio();
            $minio->deleteObject($data['img_url']);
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
                    if ($status == 2) {
                        $this->model->where('user_id', $data['user_id'])->where('status', $status)->delete();
                    }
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
