<?php

declare(strict_types=1);

namespace app\admin\controller\user;

use app\AdminController;
use app\common\ConstDefined\CommonConst;
use app\common\model\user\User;
use app\common\model\user\UserBusinessLogV2 as UserBusinessLogModel;
use think\facade\Db;

/**
 * UserBusinessLog
 * 用户-业务明细列表
 * Class UserBusinessLog
 * @package app\admin\controller
 */
class UserBusinessLogV2 extends AdminController
{
    /**
     * UserBusinessLog模型对象
     * @var \app\common\model\user\UserBusinessLog
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new UserBusinessLogModel();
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
//           $where = $this->buildSelectParams();

            $where = [];
            $all = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['user_id', '=', $all['user_id']];
            }

            if (isset($all['cate'])) {
                $where[] = ['cate', '=', $all['cate']];
            }

            if (isset($all['from'])) {
                $where[] = ['from', '=', $all['from']];
            }

            if (!empty($all['create_time'])) {
                $create_time = explode(' - ', $all['create_time']);
                $where[] = ['create_time', 'between', [$create_time[0], $create_time[1]]];
            }

            $count = $this->model->where($where)->count();
            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            $order = !array_key_exists('sort', $this->model->getFields()) ? 'id' : 'sort';
            $subQuery = $this->model->field('id')
                ->where($where)
                ->order($order, 'desc')
                ->limit($limit)
                ->page($page)
                ->buildSql();
            $subQuery = '( SELECT object.id FROM ' . $subQuery . ' AS object )';
            $list = $this->model->with(['user'])
                ->where('id in' . $subQuery)
                ->order($order, 'desc')
                ->select()
                ->toArray();
            $adminLists = Db::name('admin')->column('name', 'id');
            foreach ($list as &$item) {
//                if ($item['change'] == 0) {
//                    $item['origin_amount'] = '--';
//                    $item['amount']        = '--';
//                    $item['change']        = '--';
//                }
                $item['origin_amount'] = CommonConst::displayPrice($item['origin_amount']);
                $item['origin_mall_amount'] = CommonConst::displayPrice($item['origin_mall_amount'], 2);
                $item['change_amount'] = CommonConst::displayPrice($item['change_amount']);
                $item['change_mall_amount'] = CommonConst::displayPrice($item['change_mall_amount'], 2);
                $item['amount'] = CommonConst::displayPrice($item['amount']);
                $item['admin_name'] = $adminLists[$item['admin_id']] ?? '';
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('', ['user_id' => (int)input('user_id')]);
    }
}
