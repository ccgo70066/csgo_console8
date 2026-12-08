<?php

namespace app\admin\service;

use app\common\ConstDefined\GoodsConst;
use app\common\model\box\Box as BoxModel;
use app\common\model\box\BoxGoods as BoxGoodsModel;
use app\common\model\goods\Goods as GoodsModel;
use app\common\model\goods\GoodsCategory as GoodsCategoryModel;
use app\common\model\goods\GoodsRecovery as GoodsRecoveryModel;
use app\common\model\goods\GoodsRecoveryOrder;
use app\common\model\log\UserBag;
use app\common\model\roll\Roll as RollModel;
use app\common\model\roll\RollGoods as RollGoodsModel;
use app\common\model\user\UserBusiness;
use app\common\service\V5Service;
use app\Constant\GoodsConstant;
use support\exception\BusinessException;
use think\facade\Db;

/**
 * 饰品服务：平台价格同步、取回订单状态同步
 * 取回采购（即时/预约）的查价、下单与订单记录落库链路见 RecoveryPurchaseService
 */
class GoodsService
{
    /** 人民币兑美元汇率（与饰品市场价换算口径保持一致） */
    const CNY_TO_USD_RATE = 6.8;

    /** V5 在售信息查询单次条数上限 */
    const SYNC_PAGE_SIZE = 20;

    /** 按分类批量同步市场价任务在 redis 中的 key */
    const BATCH_SYNC_TASK_KEY = 'goods:batch_sync_market_price';

    /** 任务状态存活秒数，每执行一批刷新一次；计划任务停跑超过该时长后任务自动失效 */
    const BATCH_SYNC_TASK_TTL = 3600;

    /** 定时全量同步任务当日已提交的 redis 标记 key，值为日期 */
    const AUTO_SYNC_PUSHED_KEY = 'goods:auto_sync_pushed_date';

    /** 定时全量同步过程中价格有变动的饰品 id 集合 key */
    const AUTO_SYNC_CHANGED_KEY = 'goods:auto_sync_changed_ids';

    /*
     * 更新平台价格
     */
    public static function changeGoodsPrice($goodsIds)
    {
        try {
            $list = GoodsModel::whereIn('id', $goodsIds)
                ->where('status', 1)
                ->where('is_jkb', 0)
                ->field('id,is_price_change,original_price')
                ->select()
                ->toArray();
            $goodsData = [];
            foreach ($list as $item) {
                $show_price = bcmul($item['original_price'], 1.2, 2);
                if ($show_price == 0) {
                    $show_price = 1;
                }
                $goodsData[] = [
                    'id'              => $item['id'],
                    'show_price'      => $show_price,
                    'is_price_change' => 0,
                    'is_loss'         => 0,
                ];
            }

            $goodsModel = new GoodsModel();
            if (count($goodsData)) {
                $goodsModel->saveAll($goodsData);

                $boxIds = BoxGoodsModel::whereIn('goods_id', $goodsIds)->column('box_id');
                BoxModel::whereIn('id', array_unique($boxIds))->update(['is_price_change' => 1]);

                $rollIds = RollGoodsModel::whereIn('goods_id', $goodsIds)->column('roll_id');
                $rollIds = array_unique($rollIds);
                RollModel::whereIn('id', $rollIds)->where('status', 2)->update(['is_price_change' => 1]);

                //同步roll信息（总价值、饰品数量）
                foreach ($rollIds as $rollId) {
                    $data = ['id' => $rollId];
                    mq_sync_publish(
                        \process\workbunny\rabbitmq\SyncRollDateBuilderDelayed::instance(),
                        json_encode($data),
                        ['user_id' => 0, 'action' => 'sync_roll_date'],
                        ['x-delay' => 500]
                    );
                }
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    /**
     * 人民币（¥）换算美元（$）
     * V5接口返回的价格（minSellPrice/payAmount）单位为人民币元，
     * 而平台价（goods.original_price/show_price、goods_recovery.recovery_price）为美元，
     * 采购价、取回利润统一换算成美元后才能同币种准确计算
     * @param float|string $amount 人民币（¥）
     * @return string 美元（$）
     */
    public static function rmbToUsd($amount)
    {
        return bcdiv((string)$amount, (string)self::CNY_TO_USD_RATE, 2);
    }

    public static function usdToCny($amount)
    {
        return bcmul((string)$amount, (string)self::CNY_TO_USD_RATE, 2);
    }

    /**
     * 审核拒绝：饰品退回背包，仅本次确实发生退回时重算背包金额（申请提取时已扣减，退回后归还）
     * @param array $goodsRecovery goods_recovery 记录
     */
    public static function refuseRecoveryOrder($goodsRecovery)
    {
        $isReturned = UserBag::where('id', $goodsRecovery['bag_id'])
            ->where('take_delivery', '<>', 3)
            ->update(['take_delivery' => 3]);
        if ($isReturned) {
            UserBusiness::refreshBagAmount($goodsRecovery['user_id']);
        }
    }

    /**
     * 查询(v5)采购订单当前状态
     * @param $v5_order_no
     * @param $mch_order_no
     */
    public static function queryOrderStatus($v5_order_no, $mch_order_no)
    {
        try {
            $v5 = new V5Service();
            $result = $v5->queryOrder($mch_order_no);

            self::syncRecoveryOrder($result);
        } catch (\Throwable $exception) {
            error_log_out($exception);
        }
    }

    /**
     * 同步更新取回订单状态
     * @param $v5_order_no
     * @param $status
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function syncRecoveryOrderStatus($v5_order_no, $status)
    {
        $goodsRecovery = GoodsRecoveryModel::where('v5_order_no', $v5_order_no)->find();
        if (!$goodsRecovery) {
            return;
        }
        GoodsRecoveryModel::where('v5_order_no', $v5_order_no)->update(['status' => $status]);
        if ($status == 3) {
            //更新取回统计（背包金额已在申请提取时扣减，此处不再重复扣减）
            UserBusiness::where('id', $goodsRecovery['user_id'])
                ->inc('recovery_amount', $goodsRecovery['recovery_price'])
                ->inc('recovery_amount2', $goodsRecovery['purchase_price'])
                ->update();
            UserBag::where('id', $goodsRecovery['bag_id'])
                ->update(['take_delivery' => 2, 'retrieval_time' => datetime()]);
        } elseif ($status == 4) {
            $isReturned = UserBag::where('id', $goodsRecovery['bag_id'])
                ->where('take_delivery', '<>', 3)
                ->update(['take_delivery' => 3]);
            if ($isReturned) {
                UserBusiness::refreshBagAmount($goodsRecovery['user_id']);
            }
        }
    }


    public static function syncGoodsPrice($goodsIds)
    {
        try {
            // 排除已禁用饰品分类下的饰品
            $where = [];
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $goods = self::syncGoodsQuery(GoodsModel::whereIn('id', $goodsIds)->where($where))
                ->select()
                ->toArray();
            if (count($goods) > self::SYNC_PAGE_SIZE) {
                throw new BusinessException('一次不能超过20条数据');
            }
            self::writeMarketPrice($goods);
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            throw $exception;
        }
    }

    /**
     * 提交按分类批量同步市场价任务，由计划任务分批执行
     * 分类由操作人指定，因此不排除禁用分类
     * @param int $categoryId
     * @throws BusinessException
     */
    public static function pushBatchSyncTask(int $categoryId)
    {
        if ($task = self::getBatchSyncTask()) {
            if (!empty($task['auto'])) {
                throw new BusinessException('饰品市场价格全量同步进行中，请稍后再试');
            }
            $name = GoodsCategoryModel::where('id', $task['category_id'])->value('name');
            throw new BusinessException('分类【' . $name . '】的市场价格正在同步中，请稍后再试');
        }
        if (!self::syncGoodsQuery(self::batchSyncQuery($categoryId, 0))->count()) {
            throw new BusinessException('该分类暂无需要同步的饰品');
        }
        $result = redis()->set(
            self::BATCH_SYNC_TASK_KEY,
            json_encode(['category_id' => $categoryId, 'last_id' => 0]),
            ['nx', 'ex' => self::BATCH_SYNC_TASK_TTL]
        );
        if (!$result) {
            throw new BusinessException('同步任务提交失败，请稍后重试');
        }
    }

    /**
     * 进行中的批量同步任务
     * @return array|null ['category_id' => int, 'last_id' => int]
     */
    public static function getBatchSyncTask(): ?array
    {
        $task = json_decode((string)redis()->get(self::BATCH_SYNC_TASK_KEY), true);
        return is_array($task) ? $task : null;
    }

    /**
     * 计划任务：同步一批（SYNC_PAGE_SIZE 条）分类饰品市场价，跑完自动结束任务
     * 游标先于接口调用推进，单批失败只跳过该批，避免任务卡在同一批反复重试
     */
    public static function runBatchSyncTask()
    {
        $task = self::getBatchSyncTask();
        if (!$task) {
            return;
        }
        $goods = self::syncGoodsQuery(self::batchSyncQuery($task['category_id'], $task['last_id']))
            ->order('id', 'asc')
            ->limit(self::SYNC_PAGE_SIZE)
            ->select()
            ->toArray();
        if (!$goods) {
            redis()->del(self::BATCH_SYNC_TASK_KEY);
            if (!empty($task['auto'])) {
                self::finishAutoSyncTask();
            }
            return;
        }
        $task['last_id'] = intval(end($goods)['id']);
        redis()->setex(self::BATCH_SYNC_TASK_KEY, self::BATCH_SYNC_TASK_TTL, json_encode($task));
        try {
            $changedIds = self::writeMarketPrice($goods);
            if (!empty($task['auto'])) {
                if ($changedIds) {
                    redis()->sAdd(self::AUTO_SYNC_CHANGED_KEY, ...$changedIds);
                }
                redis()->expire(self::AUTO_SYNC_CHANGED_KEY, self::BATCH_SYNC_TASK_TTL);
            }
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    /**
     * 定时任务：提交非禁用分类饰品全量同步，复用按分类分批机制（category_id=0 表示全部分类）
     * 每分钟检查一次：当日已提交过或已有同步任务在跑则跳过，等到空档自动补提交
     */
    public static function pushAutoSyncTask()
    {
        if (redis()->get(self::AUTO_SYNC_PUSHED_KEY) == date('Y-m-d')) {
            return;
        }
        if (self::getBatchSyncTask()) {
            return;
        }
        redis()->set(self::BATCH_SYNC_TASK_KEY, json_encode(['category_id' => 0, 'last_id' => 0, 'auto' => 1]));
        redis()->expire(self::BATCH_SYNC_TASK_KEY, self::BATCH_SYNC_TASK_TTL);
        redis()->setex(self::AUTO_SYNC_PUSHED_KEY, 86400, date('Y-m-d'));
    }

    /**
     * 全量同步完成：为价格有变动的饰品更新平台价格，随后按新价格检查箱子玩家利润率
     */
    private static function finishAutoSyncTask()
    {
        $changedIds = array_map('intval', (array)redis()->sMembers(self::AUTO_SYNC_CHANGED_KEY));
        redis()->del(self::AUTO_SYNC_CHANGED_KEY);
        if (!$changedIds) {
            return;
        }
        sort($changedIds);
        // 分批更新平台价格，与后台手动"更新平台价格"同一链路
        foreach (array_chunk($changedIds, 100) as $chunk) {
            self::changeGoodsPrice($chunk);
        }
        debugLog('auto sync', 'change goods', $changedIds);
        BoxService::checkProfitRateAndDisable($changedIds);
    }

    /**
     * 分类待同步饰品查询条件：上架、非JKB、未删除，从 last_id 之后向后推进
     * category_id 为 0 表示全部非禁用分类（定时全量同步），指定分类时由操作人选择、不排除禁用分类
     * @param int $categoryId
     * @param int $lastId
     * @return \think\db\BaseQuery|GoodsModel|\think\Model
     */
    private static function batchSyncQuery(int $categoryId, int $lastId)
    {
        $query = GoodsModel::where('is_del', 0)->where('id', '>', $lastId);
        if (!$categoryId) {
            return $query->whereNotIn('category_id', GoodsCategoryModel::getDisabledCategoryIds());
        }
        return $query->where('category_id', $categoryId);
    }

    /**
     * 待同步饰品的基础条件与字段
     * @param $query
     * @return \think\db\BaseQuery|GoodsModel|\think\Model
     */
    private static function syncGoodsQuery($query)
    {
        return $query->where('status', GoodsConstant::STATUS_ON)
            ->where('is_jkb', 0)
            ->field('id,market_hash_name,original_price,show_price,pay_price');
    }

    /**
     * 按 V5 在售数据回写市场价与在售库存
     * @param array $goods 待同步饰品，需含 id、market_hash_name、pay_price
     * @return int[] 市场价有变动的饰品 id
     */
    private static function writeMarketPrice(array $goods)
    {
        $v5_service = new V5Service();
        $result = $v5_service->queryOnSaleInfo(array_column($goods, 'market_hash_name'));

        $goodsData = [];
        $changedIds = [];
        foreach ($goods as $good) {
            foreach ($result as $item) {
                if ($good['market_hash_name'] == $item['marketHashName']) {
                    $is_price_change = 0;
                    $minSellPrice = $item['minSellPrice'];
                    if ($good['pay_price'] <> $minSellPrice && $minSellPrice > 0) {
                        $is_price_change = 1;
                        $changedIds[] = intval($good['id']);
                    }
                    $original_price = $good['pay_price'];
                    $is_loss = 0;
                    if ($minSellPrice > 0) {
                        $original_price = $minSellPrice;
                        if ($minSellPrice > $good['pay_price']) {
                            $is_loss = 1;
                        }
                    }
                    $goodsData[] = [
                        'id'              => $good['id'],
                        'pay_price'       => $original_price,
                        'original_price'  => self::rmbToUsd($original_price),
                        'on_sale_stock'   => $item['onSaleStock'],
                        'is_price_change' => $is_price_change,
                        'is_loss'         => $is_loss,
                    ];
                    continue;
                }
            }
        }

        $goodsModel = new GoodsModel();
        if (count($goodsData)) {
            $goodsModel->saveAll($goodsData);
        }
        return $changedIds;
    }

    public static function syncGoodsStock()
    {
        // 排除已禁用饰品分类下的饰品
        $where = [];
        $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
        $goods = GoodsModel::where('status', GoodsConstant::STATUS_ON)
            ->where('is_jkb', 0)
            ->where($where)
            ->where('on_sale_stock', '=', 0)
            ->field('id,market_hash_name')
            //->limit(30)
            ->select()
            ->toArray();
        $marketHashNames = array_column($goods, 'market_hash_name');
        $chunks = array_chunk($marketHashNames, 20);
        foreach ($chunks as $chunk) {
            dump(count($chunk));
            $v5_service = new V5Service();
            $result = $v5_service->queryOnSaleInfo($chunk);
            foreach ($result as $item) {
                Db::name('goods')->where('market_hash_name', $item['marketHashName'])->update(['on_sale_stock' => $item['onSaleStock']]);
            }
        }
    }


    /**
     * 同步更新平台价格
     * @param $data
     * @return false|void
     */
    public static function setGoodsPrice($data)
    {
        $goodsId = $data['goods_id'];
        try {
            $goods = GoodsModel::where('id', $goodsId)
                ->field('id,is_price_change,original_price')
                ->where('status', GoodsConstant::STATUS_ON)
                ->where('is_price_change', GoodsConstant::PRICE_CHANGE_YES)
                ->where('is_jkb', 0)
                ->find();
            if (!$goods) {
                return false;
            }

            $show_price = bcmul($goods['original_price'], 1.2, 2);
            if ($show_price == 0) {
                $show_price = 1;
            }

            $updateGoodsData = [
                'show_price'      => $show_price,
                'is_price_change' => 0,
                'is_loss'         => 0,
            ];
            GoodsModel::where('id', $goodsId)->update($updateGoodsData);

            $boxId = BoxGoodsModel::where('goods_id', $goodsId)->value('box_id');
            BoxModel::where('id', $boxId)->update(['is_price_change' => 1]);

            $rollId = RollGoodsModel::where('goods_id', $goodsId)->value('roll_id');
            RollModel::where('id', $rollId)->where('status', 2)->update(['is_price_change' => 1]);
        } catch (\Exception $exception) {
            error_log_out($exception);
        }
    }

    /** 将所有饰品重新添加goods_item表 */
    public static function resetItem()
    {
        Db::name('goods_item')->where('id', '>', 0)->delete();
        $v5 = new V5Service();
        $page = 10;
        $data = [];
        for ($i = 1; $i < $page; $i++) {
            $result = $v5->getItemPoolBasicData($i);
            $page == 10 && $page = $result['total'] / 500 + 1;
            foreach ($result['items'] as $row) {
                $data[] = [
                    'item_type'          => $row['itemType'],
                    'update_date'        => $row['updateDate'],
                    'item_rarity'        => $row['itemRarity'],
                    'item_exterior_name' => $row['itemExteriorName'],
                    'item_quality_name'  => $row['itemQualityName'],
                    'item_weapon_name'   => $row['itemWeaponName'],
                    'item_quality'       => $row['itemQuality'],
                    'item_name'          => $row['itemName'],
                    'item_img'           => $row['itemImg'],
                    'market_hash_name'   => $row['marketHashName'],
                    'item_type_name'     => $row['itemTypeName'],
                    'item_rarity_name'   => $row['itemRarityName'],
                    'item_weapon'        => $row['itemWeapon'],
                    'consult_price'      => $row['consultPrice'],
                    'item_exterior'      => $row['itemExterior'],
                ];
            }
        }
        $rs = db('goods_item')->insertAll($data);
        return $rs;
    }

    public static function updateAllGoodsPrice()
    {
        $v5 = new V5Service();
        $page = 72;
        //$page = 1;
        $data = [];
        for ($i = 1; $i <= $page; $i++) {
            $result = $v5->getItemPoolBasicData($i);
            $page == 10 && $page = $result['total'] / 500 + 1;
            $priceMap = [];
            foreach ($result['items'] as $row) {
                $priceMap[$row['marketHashName']] = $row['consultPrice'];
            }
            self::updatePrice($priceMap);
            dump($i);
        }
        //$rs = db('goods_item')->insertAll($data);

        return $data;
    }


    /**
     * 按market_hash_name批量更新饰品价格
     * @param $data [["market_hash_name" => "h1", "price" => 1], ...]
     * @return void
     */
    public static function updatePrice($priceMap)
    {
        try {
            // 一次性查出所有候选饰品，避免500次单独查询（排除已禁用饰品分类下的饰品）
            $where = [];
            $where[] = ['category_id', 'not in', GoodsCategoryModel::getDisabledCategoryIds()];
            $goods = GoodsModel::whereIn('market_hash_name', array_keys($priceMap))
                ->field('id,market_hash_name,pay_price')
                ->where('is_price_change', 0)
                ->where($where)
                ->select()
                ->toArray();
            if (empty($goods)) {
                return;
            }
            $updateData = [];
            foreach ($goods as $good) {
                $price = $priceMap[$good['market_hash_name']];
                // 价格相等则跳过
                if ($good['pay_price'] == $price) {
                    continue;
                }
                $original_price = self::rmbToUsd($price);
                $updateData[] = [
                    'id'              => $good['id'],
                    'pay_price'       => $price,
                    'original_price'  => $original_price,
                    'show_price'      => bcmul($original_price, 1.2, 2),
                    'is_price_change' => 1,
                    'is_loss'         => $price > $good['pay_price'] ? 1 : 0,
                ];
            }
            // 分批写入，单事务包裹，减少500条逐一写入的开销
            Db::startTrans();
            try {
                foreach (array_chunk($updateData, 100) as $chunk) {
                    (new GoodsModel())->saveAll($chunk);
                }
                Db::commit();
            } catch (\Exception $e) {
                Db::rollback();
                throw $e;
            }
        } catch (\Exception|BusinessException $exception) {
            error_log_out($exception);
            dump($exception->getMessage());
        }
    }

    /** 查询新饰品, 将新饰品添加goods_item表 */
    public static function checkNewItem(): int
    {
        $v5 = new V5Service();
        $result = $v5->getItemPoolBasicData();
        $data = [];
        foreach ($result['items'] as $row) {
            $data[] = [
                'item_type'          => $row['itemType'],
                'update_date'        => $row['updateDate'],
                'item_rarity'        => $row['itemRarity'],
                'item_exterior_name' => $row['itemExteriorName'],
                'item_quality_name'  => $row['itemQualityName'],
                'item_weapon_name'   => $row['itemWeaponName'],
                'item_quality'       => $row['itemQuality'],
                'item_name'          => $row['itemName'],
                'item_img'           => $row['itemImg'],
                'market_hash_name'   => $row['marketHashName'],
                'item_type_name'     => $row['itemTypeName'],
                'item_rarity_name'   => $row['itemRarityName'],
                'item_weapon'        => $row['itemWeapon'],
                'consult_price'      => $row['consultPrice'],
                'item_exterior'      => $row['itemExterior'],
            ];
        }
        $rs = 0;
        $marketHashNames = array_column($data, 'market_hash_name');
        if (!empty($marketHashNames)) {
            $existNames = db('goods_item')->whereIn('market_hash_name', $marketHashNames)->column('market_hash_name');
            $insertData = [];
            foreach ($data as $item) {
                if (!in_array($item['market_hash_name'], $existNames)) {
                    $insertData[] = $item;
                }
            }
            if (!empty($insertData)) {
                $rs = db('goods_item')->insertAll($insertData);
            }
        }
        return $rs;
    }

    /** 更新goods_item表的数据到goods表 */
    public static function updateNewItem()
    {
        $new = Db::name('goods_item')->alias('g2')
            ->leftjoin('goods g', 'g2.market_hash_name=g.market_hash_name')
            ->field('g2.*')
            ->where('g.id is null')
            ->limit(10000)
            ->select();
        //return count($new);

        if (empty($new)) {
            return 0;
        }

        $rarity = array_flip(GoodsConst::getRarity());
        $exterior = array_flip(GoodsConst::getExterior());
        $quality = array_flip(GoodsConst::getQuality());
        $quality['高光时刻'] = 3;
        $quality['自定义'] = 1;
        $color = GoodsConst::rarityToColor();
        $category = Db::name('goods_category')->column('id', 'name');

        $data = [];
        foreach ($new as $item) {
            $rarity_id = $rarity[mb_substr($item['item_rarity_name'], 0, 2, 'UTF-8')] ?? 0;
            $data[] = [
                'market_hash_name' => $item['market_hash_name'],
                'category_id'      => $category[$item['item_type_name']] ?? 0,
                'origin_image'     => '',
                'image'            => $item['item_img'],
                'name'             => $item['item_name'],
                'name_ru'          => $item['item_name_ru'] ?? '',
                'exterior'         => $exterior[$item['item_exterior_name']] ?? '',
                'rarity'           => $rarity_id,
                'quality'          => $quality[$item['item_quality_name']] ?? 0,
                'color'            => $color[$rarity_id] ?? 4,
                'original_price'   => $item['consult_price'],
                'show_price'       => bcmul($item['consult_price'], 1.1, 2),
                'app_id'           => 730,
            ];
        }
        $count = Db::name('goods')->insertAll($data);
        return ($count);
    }

    public static function updateGoodsColor()
    {
        $rarityColor = GoodsConst::rarityToColor();
        foreach ($rarityColor as $key => $value) {
            Db::name('goods')->where('rarity', $key)->update(['color' => $value]);
            dump(db()->getLastSql());
        }
    }

    /**
     * 同步 V5 采购订单状态到取回订单，并落地终态关联更新
     * @param array $result V5 订单查询/回调返回结果
     * @return void
     */
    public static function syncRecoveryOrder($result)
    {
        // 订单号缺失时直接返回，避免空条件误更新全部取回订单
        $v5OrderNo = trim((string)($result['orderNo'] ?? ''));
        if ($v5OrderNo === '') {
            \support\Log::error('syncRecoveryOrder: 缺少 orderNo, result: ' . json_encode($result, JSON_UNESCAPED_UNICODE));
            return;
        }

        GoodsRecoveryOrder::where('v5_order_no', $v5OrderNo)
            ->update([
                'status'         => $result['orderStatus'] ?? 0,
                'status_msg'     => $result['orderStatusDesc'] ?? '',
                'deliver_status' => $result['deliverStatus'] ?? 1,
                // 移除默认值链式重复写法，仅在这里兜底一次
                'deliver_msg'    => $result['deliverStatusDesc'] ?? '暂无获取消息',
            ]);

        // 3/4/12 为 V5 终态（如已发货、交易失败等），需同步 goods_recovery/user_bag 等关联状态
        $orderStatus = (int)($result['orderStatus'] ?? 0);
        if (in_array($orderStatus, [3, 4, 12], true)) {
            self::syncRecoveryOrderStatus($v5OrderNo, $orderStatus);
        }
    }

}
