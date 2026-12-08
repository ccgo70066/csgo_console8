<?php

declare(strict_types=1);

namespace app\admin\controller\statistics;

use app\AdminController;
use app\common\service\Common;
use think\facade\Db;

/**
 * 充值支付方式统计
 * 按天 × 支付方式聚合：每个支付方式每天一条记录（当日有下单才生成），实时读取充值订单表，充值发生后统计即更新
 * 每条记录：统计日期、支付方式名称、下单笔数、支付笔数（成功的）、支付总金额、支付率
 * 已删除（未知）的支付方式不计入统计
 * 排序：统计日期降序，其内启用中的支付方式优先，再按支付总金额降序
 */
class PayMethodStatistics extends AdminController
{
    /**
     * 渠道大类中文名
     */
    public static array $typeTexts = [
        1 => '法币',
        2 => '加密货币',
        3 => '礼品卡',
        4 => '皮肤',
    ];

    public function index()
    {
        if (request()->isAjax()) {
            [$rows, $count] = $this->getList();

            $page  = (int)input('page', 1);
            $limit = (int)input('limit', 20);
            $limit = is_empty($limit) ? 20 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = array_slice($rows, ($page - 1) * $limit, $limit);
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view('', [
            'typeTexts' => self::$typeTexts,
        ]);
    }

    /**
     * 组装统计列表（按天 × 支付方式实时聚合充值订单，返回全量数据）
     * @return array [rows, count]
     */
    private function getList(): array
    {
        $all = request()->all();

        // 支付方式基础信息（含名称、大类、启用状态、排序）
        $methodMap = Db::name('payx_method')
            ->field('id, name, type, weigh, status')
            ->select()
            ->toArray();
        $methodMap = array_column($methodMap, null, 'id');

        // 按天 × 支付方式聚合订单数据（仅普通用户、仅计入支付方式表中仍存在的支付方式，可选日期筛选）
        $orderWhere = [];
        if (!empty($all['date'])) {
            $dates   = explode(' - ', $all['date']);
            $start   = $dates[0];
            $end     = $dates[1] ?? $dates[0];
            // 补全到完整时间点，确保按 created_at datetime 区间筛选
            $start   = strlen($start) <= 10 ? $start . ' 00:00:00' : $start;
            $end     = strlen($end) <= 10 ? $end . ' 23:59:59' : $end;
            $orderWhere[] = ['o.created_at', 'between', [$start, $end]];
        }

        $aggRows = Db::name('payx_order')->alias('o')
            ->join('user u', 'u.id = o.user_id AND u.type = 1')
            // 已删除支付方式的孤儿订单（method_id 不在支付方式表内）不计入统计
            ->join('payx_method m', 'm.id = o.method_id')
            ->where($orderWhere)
            ->field('DATE(o.created_at) AS stat_date, o.method_id,'
                . 'COUNT(*) AS order_count,'
                . 'SUM(CASE WHEN o.status = 1 THEN 1 ELSE 0 END) AS success_count,'
                . 'SUM(CASE WHEN o.status = 1 THEN o.amount ELSE 0 END) AS success_amount')
            ->group('stat_date, o.method_id')
            ->select()
            ->toArray();

        $rows = [];
        foreach ($aggRows as $agg) {
            $methodId = (int)$agg['method_id'];
            // INNER JOIN 已保证支付方式存在，此处仅补名称、大类等基础信息
            if (!isset($methodMap[$methodId])) {
                continue;
            }
            $method = $methodMap[$methodId];

            // 名称 / 渠道大类筛选
            $name = (string)$method['name'];
            $type = (int)$method['type'];
            if (!empty($all['type']) && $type !== (int)$all['type']) {
                continue;
            }
            if (!empty($all['name']) && mb_stripos($name, $all['name']) === false) {
                continue;
            }

            $orderCount = (int)$agg['order_count'];
            $payCount   = (int)$agg['success_count'];
            $payAmount  = round((float)$agg['success_amount'], 2);
            $payRate    = $orderCount > 0 ? round($payCount / $orderCount * 100, 2) : 0;

            $rows[] = [
                'stat_date'   => (string)$agg['stat_date'],
                'method_id'   => $methodId,
                'method_name' => $name,
                'type'        => $type,
                'type_text'   => self::$typeTexts[$type] ?? '--',
                'status'      => (int)$method['status'],
                'weigh'       => (int)$method['weigh'],
                'order_count' => $orderCount,
                'pay_count'   => $payCount,
                'pay_amount'  => $payAmount,
                'pay_rate'    => $payRate,
            ];
        }

        // 统计日期降序 → 启用状态=1 的排在前面 → 支付总金额降序 → 排序权重 → ID 升序
        usort($rows, static function ($a, $b) {
            if ($a['stat_date'] !== $b['stat_date']) {
                return strcmp($b['stat_date'], $a['stat_date']);
            }
            if ($a['status'] !== $b['status']) {
                return $b['status'] <=> $a['status'];
            }
            if ($a['pay_amount'] !== $b['pay_amount']) {
                return $b['pay_amount'] <=> $a['pay_amount'];
            }
            if ($a['weigh'] !== $b['weigh']) {
                return $a['weigh'] <=> $b['weigh'];
            }
            return $a['method_id'] <=> $b['method_id'];
        });

        return [$rows, count($rows)];
    }

    /**
     * 导出 CSV
     */
    public function export()
    {
        [$list] = $this->getList();

        $title = ['统计日期', '支付方式名称', '渠道大类', '下单笔数', '支付笔数', '支付总金额', '支付率(%)'];

        $dir              = BASE_PATH . '/runtime';
        $file_name_prefix = 'pay_method_statistics-';
        Common::clearHistoryExportFile($dir, $file_name_prefix);
        $file_name = sprintf('%s/%s%s.csv', $dir, $file_name_prefix, datetime());
        $myfile    = fopen($file_name, 'w');
        fwrite($myfile, "\xEF\xBB\xBF");
        fwrite($myfile, implode(',', $title) . PHP_EOL);

        foreach ($list as $item) {
            $data = [
                $item['stat_date'],
                $item['method_name'],
                $item['type_text'],
                $item['order_count'],
                $item['pay_count'],
                $item['pay_amount'],
                $item['pay_rate'],
            ];
            array_walk_recursive($data, function (&$value) {
                $value = str_replace(',', '', (string)$value);
            });
            fwrite($myfile, implode(',', $data) . PHP_EOL);
        }

        fclose($myfile);
        return response()->download($file_name, '充值支付方式统计_' . date('Y-m-d') . '.csv');
    }
}
