<?php

namespace app\common\library;

use app\common\ConstDefined\GoodsConst;
use support\exception\BusinessException;
use think\facade\Cache;
use think\facade\Db;
use util\Util;

/**
 * 开箱子算法
 *
 * @desc
 * 普通用户: 获取箱子饰品列表->获取用户沉底次数->确认权重->计算结果
 * 主播用户: 获取箱子饰品列表->获取出红档位(符合则直接出红)->获取用户沉底次数->确认权重->加上档位上浮权重(红/金/紫)->计算结果
 */
class Lottery
{
    /** @var array 档位对应提升的比率, 针对红色/金色/紫色饰品按件生效 */
    protected static array $upLevel = [0 => 0, 1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5];

    /**
     * 开箱
     * @param int $userId
     * @param int $boxId
     * @return array 抽中饰品id, 是否沉底
     * @throws
     */
    public static function open(int $userId, int $boxId)
    {
        $redis = cache_handler();
        $user = Db::name('user')->where('id', $userId)->find();
        if (!$user) {
            throw new BusinessException(__('参数错误'));
        }
        $box = Db::name('box')->where('id', $boxId)->find();
        if (!$box) {
            throw new BusinessException(__('参数错误'));
        }

        $boxGoodsList = Db::name('box_goods')->alias('bg')
            ->join('goods g','bg.goods_id = g.id')
            ->where(['bg.box_id' => $boxId])
            ->field('bg.goods_id,bg.percentage,bg.is_bottom_times,bg.bottom_times,bg.price_type,bg.goods_color as color')
            ->select()->toArray();
        shuffle($boxGoodsList);

        $business = Db::name('user_business')->where('id', $userId)->find();
        $bottomFlag = false;
        $weight = []; // 概率
        // 主播用户有出金档位逻辑
        if ($user['type'] === 2 && $business['amount_level'] > 0 &&
            $redis->get("box_amount_level:$boxId:{$user['id']}") >= $business['amount_level']) {
            foreach ($boxGoodsList as $goods) {
                $goods['color'] == GoodsConst::COLOR_RED && $weight[$goods['goods_id']] = $goods['percentage'];
            }
            if ($weight) {
                self::boxCount($user, $boxId);
                $redis->del("box_amount_level:$boxId:{$user['id']}");
                return [self::lottery($weight), $bottomFlag,0,0];
            }
        }
        $bottomCount = $redis->get("box_bottom:$boxId:{$user['id']}");
        $userBoxGrade = Db::name('box_grade')
            ->where('status',1)
            ->where('min','<=',$business['open_box_count'])
            ->where('max','>=',$business['open_box_count'])
            ->order('sort desc')
            ->find();
        $isResetBottom = self::isResetBottom($userBoxGrade['ratio'] ?? 0);
        if ($isResetBottom) {
            $redis->del("box_bottom:$boxId:{$user['id']}");
            $bottomCount = 0;
        }
        $upWeigh = $jinWeigh = $ziWeigh = 0;
        if ($user['type'] === 2 && $box['play_type'] <> 3) {
            // 开箱: 出红/出金/出紫档位分别上浮对应颜色
            $upWeigh  = self::upWeight($business['box_play_level'] ?? 0);
            $jinWeigh = self::upWeight($business['box_play_level2'] ?? 0);
            $ziWeigh  = self::upWeight($business['box_play_level3'] ?? 0);
        } elseif ($user['type'] === 2 && $box['play_type'] === 3) {
            // 对战箱: 对战出红/出金/出紫档位分别上浮对应颜色
            $upWeigh  = self::upWeight($business['battle_level'] ?? 0);
            $jinWeigh = self::upWeight($business['battle_level2'] ?? 0);
            $ziWeigh  = self::upWeight($business['battle_level3'] ?? 0);
        }

        $colorUpWeighMap = [
            GoodsConst::COLOR_RED    => $upWeigh,   // 1=红色, 出红档位上浮
            GoodsConst::COLOR_GOLD   => $jinWeigh,  // 2=金色, 出金档位上浮
            GoodsConst::COLOR_PURPLE => $ziWeigh,   // 3=紫色, 出紫档位上浮
        ];
        foreach ($boxGoodsList as $goods) {
            $goodUpWeigh = $colorUpWeighMap[(int)$goods['color']] ?? 0;
            if ($user['type'] == 1 && $goods['is_bottom_times']) {
                $threshold = $goods['bottom_times'] ?: $box['bottom_times'];
                if ($bottomCount >= $threshold) {
                    $weight[$goods['goods_id']] = $goods['percentage'] + $goodUpWeigh;
                    $bottomFlag = true;
                }
            } elseif ($user['type'] == 2 && $goods['is_bottom_times'] &&
                $business['box_bottom_power'] == 0 &&
                in_array($box['play_type'], [1, 4])) {
                $threshold = $goods['bottom_times'] ?: $box['bottom_times'];
                if ($bottomCount >= $threshold) {
                    $weight[$goods['goods_id']] = $goods['percentage'] + $goodUpWeigh;
                    $bottomFlag = true;
                }
            } elseif ($user['type'] == 2 && $goods['is_bottom_times'] &&
                $business['battle_bottom_power'] == 0 &&
                $box['play_type'] == 3) {
                $threshold = $goods['bottom_times'] ?: $box['bottom_times'];
                if ($bottomCount >= $threshold) {
                    $weight[$goods['goods_id']] = $goods['percentage'] + $goodUpWeigh;
                    $bottomFlag = true;
                }
            } else {
                $weight[$goods['goods_id']] = $goods['percentage'] + $goodUpWeigh;
            }
        }
        self::boxCount($user, $boxId);
        Db::name('user_business')->where('id', $userId)->inc('open_box_count',1)->update();
        //ksort($weight);
        //dump($weight);
        return [self::lottery($weight), $bottomFlag,$userBoxGrade['id'] ?? 0,$isResetBottom];
    }


    /**
     * 档位值换算为上浮权重, 档位范围外(如后台误配 0 以上但超出 1~5)按 0 处理
     * @param int|mixed $level
     * @return int
     */
    private static function upWeight($level): int
    {
        return self::$upLevel[(int)$level] ?? 0;
    }

    /**
     * 沉底/出金计数
     * @param $userId
     * @param $boxId
     * @return void
     */
    private static function boxCount($user, $boxId): void
    {
        $userId = $user['id'];
        $bottomKey = "box_bottom:$boxId:$userId";
        $amountLevelKey = "box_amount_level:$boxId:$userId";
        $redis = cache_handler();

        $redis->incr($bottomKey);
        $redis->expire($bottomKey, strtotime('tomorrow') - time());
        if ($user['type'] === 2) {
            $redis->incr($amountLevelKey);
            $redis->expire($amountLevelKey, strtotime('tomorrow') - time());
        }
        $redis->sAdd('tag:' . md5("box_bottom:$boxId"), $bottomKey);
    }

    /**
     * 事务回滚时补偿 Redis 计数, 与 boxCount 相对应
     *
     * boxCount 对 Redis 沉底/出金计数的递增不受 DB 事务保护, 开箱事务回滚后需按已抽奖次数回退,
     * 否则沉底保底次数会出现偏差。回退时对不存在的键做保护, 不会将计数置为负数。
     *
     * @param int $userId 用户id
     * @param int $boxId  箱子id
     * @param int $times  已执行且需要回退的抽奖次数
     * @return void
     */
    public static function rollbackCount(int $userId, int $boxId, int $times): void
    {
        if ($times <= 0) {
            return;
        }
        $redis = cache_handler();
        $keys  = ["box_bottom:$boxId:$userId", "box_amount_level:$boxId:$userId"];
        foreach ($keys as $key) {
            for ($i = 0; $i < $times; $i++) {
                if ((int) $redis->get($key) <= 0) {
                    $redis->del($key);
                    break;
                }
                $redis->decr($key);
            }
        }
    }


    /**
     * 开奖
     * @param array $weigh 饰品中奖权重,key为饰品ID,value为饰品权重值 [ 1 => 38.83, 2 => 58.25, 3 => 2.91, ]
     * @return int|string
     */
    private static function lottery(array $weigh)
    {
        if (empty($weigh) || !$weigh) {
            throw new BusinessException('箱子配置错误');
        }
        $diff = 1;
        foreach ($weigh as $item) {
            if ($item != 0) {
                $multiples = str_replace('.', '', $item) / $item;
                $multiples > $diff && $diff = $multiples;
            }
        }
        $diff > 1 && $weigh = array_map(static function ($item) use ($diff) {
            return $item * $diff;
        }, $weigh);

        return Util::get_rand($weigh);
    }

    private static function isResetBottom($ratio)
    {
        if ($ratio <= 0) {
            return false;
        }
        return random_int(1,100) <= $ratio;
    }

}
