<?php

namespace app\admin\controller\upgrade;

use app\AdminController;
use app\common\model\contract\ContractTier as ContractTierModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\upgrade\UpgradeLog as UpgradeLogModel;
use support\Response;

/**
 * 升级记录
 * Class Log
 */
class Log extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UpgradeLogModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            $page  = (int) input('page', 1);
            $limit = (int) input('limit', 10);

            $where = [];
            $all   = \request()->all();
            if (!empty($all['user_id'])) {
                $where[] = ['upgrade_log.user_id', '=', (int) $all['user_id']];
            }
            if (!empty($all['user_type'])) {
                $where[] = ['user.type', '=', (int) $all['user_type']];
            }
            // 代理用户口径与用户管理一致：parent_id=0 且 agent_id>0
            if (!empty($all['is_agent'])) {
                $where[] = ['user.parent_id', '=', 0];
                $where[] = ['user.agent_id', '>', 0];
            }
            if (isset($all['tier_id']) && '' !== $all['tier_id']) {
                $where[] = ['upgrade_log.tier_id', '=', (int) $all['tier_id']];
            }
            // 前端用 2 代表否（formSearch 会丢弃值为 0 的表单项）
            if (isset($all['is_hit']) && '' !== $all['is_hit']) {
                $where[] = ['upgrade_log.is_hit', '=', 2 === (int) $all['is_hit'] ? 0 : 1];
            }
            if (!empty($all['created_at'])) {
                $created = explode(' - ', $all['created_at']);
                $where[] = ['upgrade_log.created_at', 'between', [$created[0], $created[1]]];
            }

            $with  = ['user', 'tier'];
            $count = $this->model->withJoin($with, 'left')->where($where)->count();

            $limit = is_empty($limit) ? 10 : $limit;
            $page  = $count <= $limit ? 1 : $page;

            $list = $this->model->withJoin($with, 'left')
                ->where($where)
                ->order('upgrade_log.id', 'desc')
                ->limit($limit)
                ->page($page)
                ->select()
                ->toArray();

            // 投入饰品(goods_ids)、目标饰品(target_ids)、补偿饰品(segment_id) 均为 id 串，
            // 与 goods 连表别名冲突，统一批量取名/图
            $goodsIds = [];
            foreach ($list as $item) {
                foreach (explode(',', (string) $item['goods_ids']) as $gid) {
                    if ((int) $gid > 0) {
                        $goodsIds[] = (int) $gid;
                    }
                }
                foreach (explode(',', (string) $item['target_ids']) as $tid) {
                    if ((int) $tid > 0) {
                        $goodsIds[] = (int) $tid;
                    }
                }
                if (!empty($item['segment_id'])) {
                    $goodsIds[] = (int) $item['segment_id'];
                }
            }
            $goodsRows  = $goodsIds ? GoodsModel::where('id', 'in', array_unique($goodsIds))->column('name,image', 'id') : [];
            $goodsNames = array_map(static fn($row) => $row['name'] ?? '', $goodsRows);

            foreach ($list as &$item) {
                $item['user_name']    = $item['user']['nickname'] ?? '--';
                $item['user_type']    = $item['user']['type'] ?? 1;
                $item['is_agent']     = (empty($item['user']['parent_id']) && ($item['user']['agent_id'] ?? 0) > 0) ? 1 : 0;
                $item['tier_name']    = $item['tier']['tier_name'] ?? '--';
                $investIds = array_filter(array_map('intval', explode(',', (string) $item['goods_ids'])));
                $item['goods_name']   = implode('，', array_map(fn($gid) => $goodsNames[$gid] ?? $gid, $investIds));
                $item['goods_images'] = array_values(array_filter(array_map(static function ($gid) use ($goodsRows) {
                    return !empty($goodsRows[$gid]['image']) ? cdnurl($goodsRows[$gid]['image']) : '';
                }, $investIds)));
                $item['segment_name'] = $goodsNames[(int) $item['segment_id']] ?? '';
                $ids = array_filter(array_map('intval', explode(',', (string) $item['target_ids'])));
                $item['target_names'] = implode('，', array_map(fn($tid) => $goodsNames[$tid] ?? $tid, $ids));
                unset($item['user'], $item['tier']);
            }
            return $this->success('查询成功', null, $list, $count);
        }

        return $this->view(
            '/upgrade/log/index',
            [
                'user_id'   => input('user_id', ''),
                'tierList'  => ContractTierModel::column('tier_name', 'id'),
            ]
        );
    }
}
