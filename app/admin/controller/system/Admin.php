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

namespace app\admin\controller\system;

use app\AdminController;
use app\admin\service\AdminTwoFactorService;
use app\common\model\system\Jobs;
use app\common\model\system\Department;
use app\common\model\system\Admin as AdminModel;
use app\common\model\system\AdminGroup as AdminGroupModel;
use app\common\model\system\AdminAccess as AdminAccessModel;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Cache;
use Webman\Http\Request;

/**
 * 管理员管理
 * Class Admin
 * @package app\admin\controller\system
 */
class Admin extends AdminController
{

    /**
     * 用户管理组
     * @var null
     */
    protected $group = null;

    /**
     * 用户岗位
     * @var null
     */
    public $jobs = null;

    /**
     * 用户部门
     * @var null
     */
    public $department = null;

    // 初始化函数
    public function __construct()
    {
        parent::__construct();
        $this->model = new AdminModel();
    }

    /**
     * 获取资源列表
     */
    public function index()
    {
        $this->jobs = Jobs::select()->toArray();
        $this->group = AdminGroupModel::select()->toArray();
        $this->department = Department::getListTree();

        // 判断isAjax
        if (request()->isAjax()) {

            // 获取数据
            $post = \request()->all();
            $page = (int)request()->input('page') ?? 1;
            $limit = (int)request()->input('limit') ?? 10;
            //$status = !empty($post['status']) ? $post['status'] - 1 : 1;

            // 生成查询条件
            $where = array();
            if (!empty($post['name'])) {
                $where[] = ['name', 'like', $post['name'] . '%'];
            }

            if (!empty($post['dep'])) {
                $where[] = ['department_id', 'find in set', $post['dep']];
            }

            if (!empty($post['group_id'])) {
                $where[] = ['group_id', 'find in set', $post['group_id']];
            }
            if (!empty($post['status'])) {
                $status = (int)$post['status'] - 1;
                $where[] = ['status', '=',$status];
            }

            // 生成查询数据
           // $where[] = ['status', '=', $status];
            $count = $this->model->where($where)->count();
            $page = ($count <= $limit) ? 1 : $page;
            $list = $this->model->where($where)->order("id desc")->withoutField('pwd,two_factor_secret')->limit($limit)->page($page)->select()->toArray();

            // 循环处理数据
            foreach ($list as $key => $value) {
                // 二次验证绑定状态：有绑定时间才视为绑定完成
                $list[$key]['two_factor'] = empty($value['two_factor_time']) ? 0 : 1;

                $groupIDs = explode(',', $value['group_id']);
                foreach ($groupIDs as $field => $id) {
                    // 查找组
                    $result = list_search($this->group, ['id' => $id]);
                    if (!empty($result)) {
                        $list[$key]['group'][$field] = $result;
                    }
                }

                if (!empty($list[$key]['group'])) {
                    $list[$key]['group'] = list_sort_by($list[$key]['group'], 'id');
                }

                $authNodes = $this->auth->getRulesNode($value['id']);
                $list[$key][AUTH_RULES] = $authNodes[$this->auth->authPrivate];

                $authNodes = $this->auth->getRulesNode($value['id'], AUTH_CATE);
                $list[$key][AUTH_CATE] = $authNodes[$this->auth->authPrivate];
            }

            return $this->success('查询成功', null, $list, $count);
        }

        return view('/system/admin/index', [
            'jobs' => $this->jobs,
            'group' => $this->group,
            'department' => json_encode($this->department),
        ]);
    }

    /**
     * 添加管理员
     * @return \support\Response
     */
    public function add(): \support\Response
    {
        if (request()->isPost()) {

            // 验证数据
            $post = request()->post();
            $post['name']= trim($post['name']);
            $post = request_validate_rules($post, get_class($this->model));
            if (!is_array($post)) {
                return $this->error($post);
            }

            $where[] = ['name', '=', $post['name']];
            if ($this->model->where($where)->find()) {
                return $this->error('该账号名已被使用！');
            }


            // 管理员加密
            $post['pwd'] = encryptPwd($post['pwd']);
            $post['create_ip'] = request()->getRealIp();
            if ($post['email']){
                if(!validateEmail($post['email'])){
                    return $this->error('邮箱格式不正确！');
                }
            }
            $data = $this->model->create($post);

            if (!is_empty($data->id)) {
                $access['admin_id'] = $data->id;
                $access['group_id'] = $data->group_id;
                AdminAccessModel::insert($access);
                return $this->success('添加管理员成功！');
            } else {
                return $this->error('添加管理员失败！');
            }
        }
        $data = $this->getTableFields();
        $group = AdminGroupModel::select()->toArray();

        // 获取用户组
        return view('/system/admin/add', ['data' => $data,'group' => $group]);
    }

    /**
     * 更新管理员
     */
    public function edit()
    {
        $id = request()->input('id');
        $data = $this->model->find($id);
        if (request()->isPost()) {

            if (!empty($id) && is_numeric($id)) {

                // 验证数据
                $post = request()->all();
                $post['name']= trim($post['name']);
                
                $post = request_validate_rules($post, get_class($this->model), 'edit');
                if (!is_array($post)) {
                    return $this->error($post);
                }

                if (!empty($post['pwd'])) {
                    $post['pwd'] = encryptPwd($post['pwd']);
                } else {
                    unset($post['pwd']);
                }

                if ($this->model->update($post)) {
                    $access['group_id'] = $post['group_id'];
                    AdminAccessModel::where('admin_id', $id)->update($access);
                    return $this->success('更新管理员成功！');
                } else {
                    return $this->error('更新管理员失败');
                }
            }
        }
        $group = AdminGroupModel::select()->toArray();

        // 获取用户组
        return view('/system/admin/add', ['data' => $data,'group' => $group]);
    }

    /**
     * 编辑权限
     */
    public function editRules()
    {
        if (request()->isPost()) {
            return $this->_update_RuleCates();
        }
    }

    /**
     * 编辑栏目权限
     */
    public function editCates()
    {
        return $this->_update_RuleCates(AUTH_CATE);
    }

    /**
     * 更新权限函数
     * @access      protected
     * @param string $type
     * @return      \support\Response|void
     */
    protected function _update_RuleCates(string $type = AUTH_RULES)
    {
        if (request()->isPost()) {

            $admin_id = input('admin_id');
            $rules = request()->post($type) ?? [];

            if (!empty($admin_id) && $admin_id > 0) {

                $access = $this->auth->getRulesNode($admin_id, $type);
                $rules = array_diff($rules, $access[$this->auth->authGroup]);

                // 权限验证
                if (!$this->auth->checkRuleOrCateNodes($rules, $type, $this->auth->authPrivate)) {
                    return $this->error('没有权限!');
                }

                // 获取个人节点
                $differ = array_diff($access[$this->auth->authPrivate], $access[$this->auth->authGroup]);
                $current = [];
                if (!$this->auth->superAdmin()) {
                    $current = $this->auth->getRulesNode();
                    $current = array_diff($differ, $current[$this->auth->authPrivate]);
                }

                $rules = array_unique(array_merge($rules, $current));
                $AdminAccessModel = new AdminAccessModel();
                $data = [
                    "$type" => implode(',', $rules)
                ];

                if ($AdminAccessModel->where('admin_id', $admin_id)->save($data)) {
                    return $this->success('更新权限成功！');
                }

                return $this->error('更新权限失败！');
            }
        }
    }

    /**
     * 获取用户权限树
     * getAdminRules
     * @return mixed
     */
    public function getPermissions()
    {
        $list = [];
        if (\request()->isAjax()) {
            $type = input('type', 'menu');
            $group = input('group', 0);
            if ($type == 'menu') {
                return $this->auth->getRulesMenu();
            } else {
                try {
                    $list = $this->auth->getRuleCatesTree($type, $group ? $this->auth->authGroup : $this->auth->authPrivate);
                } catch (\Exception $e) {
                    return $this->error($e->getMessage());
                }
                return $list;
            }
        }
        return $list;
    }

    /**
     * 模版页面
     */
    public function theme()
    {
        return view('/system/admin/theme');
    }

    /**
     * 消息模板
     */
    public function message()
    {
        // 配置消息
        $msg = [
            'msg' => [
                '0' => [
                    'title' => '你收到了几份周报！',
                    'type' => '周报类型',
                    'create_time' => '1周前',
                ],
                '1' => [
                    'title' => '你收到了来自女下属的周报',
                    'type' => '周报类型',
                    'create_time' => '2周前',
                ]
            ],
            'comment' => [
                '0' => [
                    'title' => '一个领导评论了你',
                    'content' => '小伙子不错，继续努力！',
                    'create_time' => '1周前',
                ]
            ],
            'things' => [
                '0' => [
                    'title' => '客户说尽快修复瞟了么APP闪退的问题...',
                    'type' => '0',
                    'create_time' => '1周前',
                ],
                '1' => [
                    'title' => '秦老板和经销商的下季度合同尽快签订！',
                    'type' => '1',
                    'create_time' => '2周前',
                ]
            ],
        ];


        return view('/system/admin/message', [
            'list' => $msg
        ]);
    }

    /**
     * 个人中心
     * @param Request $request
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function center(Request $request): \support\Response
    {

        if (request()->isPost()) {
            $post = request()->post();
            $post['id'] = $request->adminId;
            if ($this->model->update($post)) {
                return $this->success();
            }

            return $this->error();
        }

        $title = [];
        $data = $this->model->find($request->adminId);
        if (!empty($data['group_id'])) {
            $group = AdminGroupModel::field('title')
                ->whereIn('id', $data['group_id'])
                ->select()
                ->toArray();
            foreach ($group as $key => $value) {
                $title[$key] = $value['title'];
            }
        }

        $data['group'] = implode('－', $title);
        $data['tags'] = empty($data['tags']) ? $data['tags'] : unserialize($data['tags']);
        return view('/system/admin/center', [
            'data' => $data
        ]);
    }

    /**
     * 修改个人资料
     */
    public function modify(Request $request)
    {
        if (request()->isAjax()) {
            $post = request()->post();
            $id = $request->adminId;
            try {
                //code...
                switch ($post['field']) {
                    case 'face':
                        $id = $this->model->update(['id' => $id, 'face' => $post['face']]);
                        break;
                    case 'mood':
                        $id = $this->model->update(['id' => $id, 'mood' => $post['mood']]);
                        break;
                    case 'tags':
                        if (\is_empty($post['tags'])) {
                            break;
                        }
                        $data = $this->model->field('tags')->find($id);
                        if (!empty($data['tags'])) {
                            $tags = unserialize($data['tags']);
                            if (!empty($post['del'])) {
                                foreach ($tags as $key => $value) {
                                    if ($value == $post['tags']) {
                                        unset($tags[$key]);
                                    }
                                }
                            } else {
                                $merge = array($post['tags']);
                                $tags = array_unique(array_merge($merge, $tags));
                                if (count($tags) > 10) {
                                    throw new \Exception('最多拥有10个标签！');
                                }
                            }
                            $tags = serialize($tags);
                        } else {
                            $tags = serialize(array($post['tags']));
                        }
                        $id = $this->model->update(['id' => $id, 'tags' => $tags]);
                        break;
                    default:
                        # code...
                        break;
                }
            } catch (\Exception $e) {
                return $this->error($e->getMessage());
            }

            return $id ? $this->success() : $this->error();
        }
    }

    /**
     * 修改密码
     * @return mixed
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function pwd(Request $request): \support\Response
    {
        if (request()->isPost()) {

            $pwd = input('pwd');
            $post = request()->except(['pwd']);
            if ($post['pass'] !== $post['repass']) {
                return $this->error('两次输入的密码不一样！');
            }

            // 查找数据
            $where[] = ['id', '=', $request->adminId];
            $where[] = ['pwd', '=', encryptPwd($pwd)];
            $result = $this->model->where($where)->find();

            if (!empty($result)) {
                $this->model->where($where)->update(['pwd' => encryptPwd($post['pass'])]);
                return $this->success('更改密码成功！');
            } else {
                return $this->error('原始密码输入错误');
            }
        }

        return view('/system/admin/pwd');
    }

    /**
     * 语言配置
     * @return mixed
     * @throws \think\Exception
     */
    public function language()
    {
        $language = input('l');
        $env = base_path() . '/.env';
        $array = parse_ini_file($env, true);
        $array['lang_default_lang'] = $language;
        $content = parse_array_ini($array);
        request()->session()->set('lang', $language);
        if (write_file($env, $content)) {
            return json(['success']);
        }
    }

    /**
     * 更改状态
     * @return \support\Response
     */
    public function status()
    {
        $id = input('id');
        if ($id == 1) {
            return $this->error('超级管理员不能更改状态！');
        }
        $array['id'] = $id;
        $array['status'] = input('status');
        if ($this->model->update($array)) {
            return $this->success('修改成功！');
        }

        return $this->error('修改失败,请检查您的数据！');
    }

    /**
     * 删除管理员
     * @return mixed
     * @throws \think\db\exception\DbException
     */
    public function del()
    {
        $id = input('id');
        !is_array($id) && ($id = array($id));
        if (!empty($id) && is_array($id)) {

            // 过滤权限
            if (in_array("1", $id)) {
                return $this->error('禁止删除超管帐号！');
            }

            // 删除用户
            if ($this->model->destroy($id)) {
                $arr = implode(',', $id);
                $where[] = ['admin_id', 'in', $arr];
                AdminAccessModel::where($where)->delete();
                return $this->success('删除管理员成功！');
            }
        }

        return $this->error('删除管理员失败，请检查您的参数！');
    }

    /**
     * 重置管理员的二次验证绑定，重置后下次登录需重新绑定验证器
     * @return \support\Response
     */
    public function twoFactorReset(): \support\Response
    {
        $ids = array_filter(array_map('intval', (array)input('id')));
        if (empty($ids)) {
            return $this->error('请选择要重置的管理员！');
        }

        if (in_array(1, $ids) && !$this->auth->SuperAdmin()) {
            return $this->error('无权重置超级管理员的二次验证！');
        }

        try {
            $count = AdminTwoFactorService::reset($ids);
        } catch (\Throwable $th) {
            error_log_out($th);
            return $this->error($th->getMessage());
        }

        return $this->success($count
            ? '重置成功，该账号下次登录需重新绑定验证器！'
            : '该账号尚未绑定验证器，无需重置！');
    }

    /**
     * 清理系统缓存
     * @return \support\Response
     */
    public function clear(): \support\Response
    {
        if (request()->isAjax()) {

            $type = input('type');

            try {

                // 清理内容
                if ($type == 'all' || $type == 'content') {
                    $session = session(AdminSession);
                    // \think\facade\Cache::clear();
                    request()->session()->set(AdminSession, $session);
                }

                // 清理模板
                if ($type == 'all' || $type == 'template') {
                    recursive_delete(root_path('runtime/views'));
                }

                // 清理插件缓存
                if ($type == 'all' || $type == 'plugin') {
                    plugin_refresh_hooks();
                }

            } catch (\Throwable $th) {
                return $this->error($th->getMessage());
            }
        }

        return $this->success('清理缓存成功，请刷新页面！');
    }
}
