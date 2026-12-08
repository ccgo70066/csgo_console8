<?php

declare(strict_types=1);

namespace app\admin\controller\payx;

use app\AdminController;
use app\common\model\payx\PayxOrder;
use app\common\model\user\UserBusiness;
use app\common\service\Common;
use think\db\exception\DbException;
use think\facade\Db;

/**
 * user_recharge
 * 充值记录
 */
class Order extends AdminController
{
    /**
     */
    public function __construct()
    {
        parent::__construct();
        $this->model = new PayxOrder();
    }

    /**
     * 默认生成的方法为index/add/edit/del/status 五个方法
     * 当创建CURD的时候，DIY的函数体和模板为空，请自行编写代码
     */


    public function index()
    {
        [$company, $methodList] = $this->payDict();

        if (request()->isAjax()) {
            $page = (int)input('page', 1);
            $limit = (int)input('limit', 10);
            $field = input('field', '');
            $order = input('order', '');

            $all = \request()->all();
            $where = $this->buildWhere($all);
            dump($where);

            $with = [
            ];

            $count = $this->listQuery()->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page = $count <= $limit ? 1 : $page;
            if ($field && $order) {
                // 列表的“回调时间”由 paid_at 提供（订单表无 callback_time 列），排序字段同步映射
                $field = $field === 'callback_time' ? 'paid_at' : $field;
                $sort = 'log.' . $field;
            } else {
                $sort = 'log.id';
                $order = 'desc';
            }

            $list = $this->formatRows(
                $this->listQuery()
                    ->field('log.*,user.join_time,user.uid,user.type as user_type')
                    ->field('m.name as method_name,m.icon as method_icon,m.currency_symbol')
                    ->where($where)
                    ->limit($limit)->page($page)
                    ->order($sort, $order)
                    ->select()->toArray(),
                $company,
                $methodList
            );

            //查询结果的总订单数
            $order_total = $this->model->alias('log')->with($with)
                ->leftJoin('user user', 'log.user_id = user.id')
                ->where('user.type', 1)
                ->where($where)
                ->count();

            if (array_key_exists('status', $all)) {
                if ($all['status'] == 1) {
                    $pay_success_total = $this->model->alias('log')->with($with)
                        ->leftJoin('user user', 'log.user_id = user.id')
                        ->where('user.type', 1)
                        ->where($where)
                        ->count();

                    $pay_success_amount = $this->model->alias('log')->with($with)
                        ->leftJoin('user', 'log.user_id = user.id')
                        ->where('user.type', 1)
                        ->where($where)
                        ->sum('amount');
                    $pay_failed_total = 0;
                    $pay_rate = $order_total > 0 ? ($pay_success_total / $order_total * 100) : 0;
                } else {
                    $pay_success_total = 0;
                    $pay_success_amount = 0;
                    $pay_failed_total = $this->model->alias('log')->with($with)
                        ->leftJoin('user', 'log.user_id = user.id')
                        ->where('user.type', 1)
                        ->where($where)
                        ->count();
                    $pay_rate = $order_total > 0 ? ($pay_success_total / $order_total * 100) : 0;
                }
            } else {
                $pay_success_total = $this->model->alias('log')->with($with)
                    ->leftJoin('user', 'log.user_id = user.id')
                    ->where('user.type', 1)
                    ->where($where)
                    ->where('log.status', 1)
                    ->count();
                $pay_success_amount = $this->model->alias('log')->with($with)
                    ->leftJoin('user', 'log.user_id = user.id')
                    ->where('user.type', 1)
                    ->where($where)
                    ->where('log.status', 1)
                    ->sum('amount');
                $pay_failed_total = $this->model->alias('log')->with($with)
                    ->leftJoin('user', 'log.user_id = user.id')
                    ->where('user.type', 1)
                    ->where($where)
                    ->where('log.status', '<>', 1)
                    ->count();
                $pay_rate = $order_total > 0 ? ($pay_success_total / $order_total * 100) : 0;
            }
            $summary = [
                'pay_success_total'  => $pay_success_total ?? 0,
                'pay_success_amount' => number_format($pay_success_amount ?? 0, 2),
                'pay_failed_total'   => $pay_failed_total ?? 0,
                'order_total'        => $order_total,
                'pay_rate'           => round($pay_rate, 2) . '%',
            ];
            $reData = [
                'summary_info' => $summary,
                'list_info'    => $list,
            ];
            return $this->success('查询成功', null, $reData, $count);
        }

        return $this->view('/payx/order/index', [
            'company'    => $company,
            'methodList' => $methodList,
        ]);
    }

    /**
     * 导出充值记录（与列表同一套筛选条件与展示字段，不分页）
     * @return \support\Response
     */
    public function export_all()
    {
        [$company, $methodList] = $this->payDict();
        $where = $this->buildWhere(\request()->all());

        $list = $this->formatRows(
            $this->listQuery()
                ->field('log.*,user.join_time,user.uid,user.type as user_type')
                ->field('m.name as method_name,m.icon as method_icon,m.currency_symbol')
                ->where($where)
                ->order('log.id', 'desc')
                ->select()->toArray(),
            $company,
            $methodList
        );

        //导出逻辑字段和数据
        $title = [
            '用户ID',
            '用户类型',
            '订单编号',
            '三方交易号',
            '状态',
            '支付渠道',
            '支付公司',
            '支付金额',
            '平台金额',
            '额外赠送',
            '创建时间',
            '回调时间',
            '交易时长(秒)',
            '类型',
            '注册时间',
            '促销码',
            '补单人员',
            '补单时间',
        ];

        $dir = BASE_PATH . '/runtime';
        $file_name_prefix = 'payx_order-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        $statusMaps = PayxOrder::statusMaps();
        $typeMaps = PayxOrder::typeMaps();
        foreach ($list as $item) {
            // 空值保持为空，不用 0 冒充一笔 0 元订单
            $payAmount = $item['pay_amount'] === null || $item['pay_amount'] === ''
                ? '' : (float)$item['pay_amount'] . $item['currency_symbol'];
            $data = [
                $item['user_id'],
                $item['user_type'] == 2 ? '主播' : '用户',
                $item['order_no'],
                $item['trade_no'] ?? '',
                $statusMaps[$item['status']] ?? $item['status'],
                $item['pay_channel_name'],
                $item['pay_company_name'],
                $payAmount,
                $item['amount'] === null || $item['amount'] === '' ? '' : (float)$item['amount'],
                $item['extra_amount'] === null || $item['extra_amount'] === '' ? '' : (float)$item['extra_amount'],
                $item['created_at'],
                $item['callback_time'],
                $item['trade_time'],
                $typeMaps[(int)($item['is_reorder'] ?? 0)] ?? '正常',
                $item['join_time'] ?? '',
                $item['promocode'] ?? '',
                $item['reorder_admin_name'],
                $item['reorder_at'] ?? '',
            ];
            array_walk_recursive($data, function (&$value) {
                $value = str_replace(',', '', (string)$value);
            });
            fwrite($myfile, implode(',', $data) . PHP_EOL);
        }

        fclose($myfile);
        return response()->download($file_name, '充值记录_' . date('Y-m-d') . '.csv');
    }

    /**
     * 支付公司、支付渠道字典（筛选下拉、列表与导出展示共用）
     * @return array [公司字典, 渠道字典]
     */
    private function payDict(): array
    {
        $company = Db::name('payx_company')->order('sort asc')->column('name,code', 'id');
        // 支付渠道（payx_method，订单 method_id 关联的就是它）
        $methodList = Db::name('payx_method')
            ->order('company_id asc, weigh asc, id asc')
            ->column('name,company_id', 'id');
        return [$company, $methodList];
    }

    /**
     * 构建筛选条件，列表与导出共用，保证两边口径一致
     * @param array $all 请求参数
     * @return array
     */
    private function buildWhere(array $all): array
    {
        $where = [];
        if (!empty($all['order_no'])) {
            $where[] = ['log.order_no', 'like', $all['order_no'] . '%'];
        }
        if (!empty($all['trade_no'])) {
            $where[] = ['log.trade_no', 'like', $all['trade_no']];
        }
        if (!empty($all['user_id'])) {
            $where[] = ['log.user_id', '=', (int)$all['user_id']];
        }

        // 支付公司：订单只记录 method_id，需先换算成该公司下的渠道 id 集合再过滤
        if (!empty($all['company_id'])) {
            $companyMethodIds = array_map(
                'intval',
                Db::name('payx_method')
                    ->where('company_id', (int)$all['company_id'])
                    ->column('id')
            );
            // 该公司下没有任何渠道时用 0 占位，保证查不到数据而不是退化成全量
            $where[] = ['log.method_id', 'in', $companyMethodIds ?: [0]];
        }
        // 支付渠道
        if (!empty($all['method_id'])) {
            $where[] = ['log.method_id', '=', (int)$all['method_id']];
        }

        if (array_key_exists('is_reorder', $all) && $all['is_reorder'] != '') {
            $where[] = ['log.is_reorder', '=', (int)$all['is_reorder']];
        }

        if (array_key_exists('status', $all) && $all['status'] != '') {
            $where[] = ['log.status', '=', (int)$all['status']];
        }
        if (!empty($all['create_time'])) {
            $created_at = explode(' - ', $all['create_time']);
            $where[] = ['log.created_at', 'between', [$created_at[0], $created_at[1]]];
        }
        if (!empty($all['callback_time'])) {
            $callback_time = explode(' - ', $all['callback_time']);
            // 订单表没有 callback_time 字段，支付完成时间取 paid_at
            $where[] = ['log.paid_at', 'between', [$callback_time[0], $callback_time[1]]];
        }
        if (!empty($all['join_time'])) {
            $join_times = explode(' - ', $all['join_time']);
            $where[] = ['user.join_time', '>=', $join_times[0]];
            $where[] = ['user.join_time', '<=', $join_times[1]];
        }
        if (!empty($all['uid'])) {
            $where[] = ['user.uid', '=', $all['uid']];
        }
        if (!empty($all['user_type'])) {
            $where[] = ['user.type', '=', $all['user_type']];
        }
        if (!empty($all['promocode'])) {
            $where[] = ['log.promocode', '=', $all['promocode']];
        }
        return $where;
    }

    /**
     * 列表基础查询：统一带上 user 与 payx_method 关联
     * @return \think\db\BaseQuery
     */
    private function listQuery()
    {
        return $this->model->alias('log')
            ->join('user', 'log.user_id = user.id', 'left')
            ->join('payx_method m', 'log.method_id = m.id', 'left');
    }

    /**
     * 列表/导出共用的展示字段加工
     * @param array $list
     * @param array $company    支付公司字典
     * @param array $methodList 支付渠道字典
     * @return array
     */
    private function formatRows(array $list, array $company, array $methodList): array
    {
        $adminLists = Db::name('admin')->column('name', 'id');
        // 后台充值（is_reorder=2）由 csgo_stats 库后台发起，操作人存的是 csgo_stats.admins.id，展示昵称（空则取账号）
        $statsAdminLists = [];
        foreach (Db::connect('csgo_stats')->name('admins')->column('nickname,username', 'id') as $adminId => $admin) {
            $statsAdminLists[(int)$adminId] = $admin['nickname'] !== '' ? $admin['nickname'] : $admin['username'];
        }
        foreach ($list as &$item) {
            // 支付完成时间取 paid_at（订单表无 callback_time 字段）
            $item['callback_time'] = $item['paid_at'];
            $item['trade_time'] = max(strtotime($item['paid_at'] ?? '') - strtotime($item['created_at']), 0);
            $methodId = (int)($item['method_id'] ?? 0);
            // 渠道(已删除的 method)在表里查不到，列表明示，便于排查孤儿订单
            $method = $methodList[$methodId] ?? null;
            if ($methodId <= 0) {
                // 订单没有关联渠道，渠道列显示为 -
                $item['pay_channel_name'] = '-';
            } else {
                $item['pay_channel_name'] = $method['name'] ?? ('未知渠道(#' . $methodId . ')');
            }
            // 「支付渠道」列由图标+渠道名拼成，取不到渠道时统一占位，避免前端渲染出 null 与碎图
            $item['method_name'] = $method['name'] ?? '-';
            $item['method_icon'] = ($method && !empty($item['method_icon'])) ? cdnurl($item['method_icon']) : '';
            $companyId = (int)($method['company_id'] ?? 0);
            $item['pay_company_name'] = $companyId ? ($company[$companyId]['name'] ?? '--') : '--';
            // 补单痕迹取真实列 reorder_admin/reorder_at（表里并没有 extend 列），按类型区分人员所属后台
            $adminId = (int)($item['reorder_admin'] ?? 0);
            $item['reorder_admin_name'] = (int)($item['is_reorder'] ?? 0) === 2
                ? ($statsAdminLists[$adminId] ?? '')
                : ($adminLists[$adminId] ?? '');
        }
        return $list;
    }


    // 补单
    public function reorder()
    {
        $id = \request()->input('id');
        if (empty($id)) {
            return $this->error('数据错误');
        }
        if (!request()->isPost()) {
            $order = $this->model->alias('log')
                ->join('user', 'log.user_id = user.id', 'left')
                ->field('log.*,user.uid')
                ->where('log.id', $id)->find();
            $order['platform_amount'] = (float)$order['platform_amount'];
            $order['amount'] = floatval($order['amount']);
            return $this->view('/payx/order/reorder', ['data' => $order]);
        }

        try {
            $trade_no = \request()->input('trade_no', '');
            $key = 'reorder_operation';
            if (cache($key)) {
                return $this->error('您的上一个操作还未操作完,请稍后再试!');
            }
            cache($key, 1, 50);
            // 补单
            $order = $this->model->whereIn('status', [0, 3, 4])->where('id', $id)->find();
            if (!$order) {
                throw new DbException('数据错误');
            }
            // 订单表没有 extend 列（写进去会被 think-orm 按表字段静默丢弃），补单痕迹记到真实列
            $order->reorder_admin = (int)(session('AdminLogin.id') ?? 0);
            $order->reorder_at = datetime();
            $order->reorder_amount = $order->amount;
            $order->amount = input('amount') ?: 0;
            $order->trade_no = $trade_no;
            $order->is_reorder = 1;
            $order->save();
            //UserBusiness::orderSuccess($order->order_no);
            mq_sync_publish(
                \process\workbunny\rabbitmq\OrderSuccess::instance(),
                json_encode(['order_no' => $order->order_no]),
                ['user_id' => 0, 'action' => 'order_success']
            );
            cache($key, null);
            return $this->success('操作成功');
        } catch (\Throwable $throwable) {
            cache($key, null);
            error_log_out($throwable);
            return $this->error($throwable->getMessage());
        }
    }
}
