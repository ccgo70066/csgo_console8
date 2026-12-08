<?php
declare (strict_types = 1);
namespace app\admin\controller\system;

use app\AdminController;
use app\common\model\system\SysNotices as SysNoticesModel;
use Webman\Http\Request;

/**
 * SysNotices
 * 运行日志
 * @author  meystack <
 * @version 1.0
 */
class SysNotices extends AdminController
{
    /**
     * SysNotices模型对象
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new SysNoticesModel;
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
            $type = input('type', '');

            $where = $this->buildSelectParams();
            if (!empty($type)) {
                $where[] = ['type', '=', $type];

                SysNoticesModel::whereIn('type', [0, $type])
                    ->whereNull('admin_id')
                    ->update(['admin_id'=> session('AdminLogin.id') ?? 0]);
            }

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
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/system/sys_notices/index',
            [
                'type' => (int)input('type') ?? '',
            ]
        );
    }
}
