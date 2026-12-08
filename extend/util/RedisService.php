<?php

namespace util;

use think\facade\Db;

class RedisService
{
    //常量命名规范：描述key的含义
    //key命名规范：业务模块：key描述.value描述.[key分割:]
    //哈希:用户基础数据列表(id、昵称、用户类型、头像)
    const USER_BASE_LISTS_KEY = 'user:base.lists:';
    //哈希:国家数据列表(code、lang、flag、name)
    const COUNTRY_LISTS_KEY = 'country:base.lists:';
    //哈希:礼物基础数据列表(id、名称、图片、价格、动画、印尼名称)
    const GIFT_BASE_LISTS_KEY = 'gift:base.lists:';
    //key:礼物lang-名称
    const GIFT_LANG_NAME_KEY = 'gift:lang.name:';

    /**
     * 获取用户基础数据缓存
     * @param int $userId 用户ID
     * @param string $key 需要获取key
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function getUserCache(int $userId, string $key)
    {
        $data = redis()->hGet(self::USER_BASE_LISTS_KEY . $userId, $key);
        if ($data) {
            return $data;
        } else {
            $user = Db::name('user')
                ->where('id', $userId)
                ->field('id,nickname,type,avatar')
                ->find();
            redis()->hMSet(self::USER_BASE_LISTS_KEY . $userId, $user);
            return $user[$key];
        }
    }

    /**
     * 获取国家缓存信息
     * @param string $countryCode 国家代码
     * @param string $key 需要获取key
     * @param string $lang 语言
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function getCountryCache(string $countryCode, string $key, string $lang = '')
    {
        $lang = $lang ?: request()->header('lang');
        $data = redis()->hGet(self::COUNTRY_LISTS_KEY . $countryCode . $lang, $key);
        if ($data) {
            return $data;
        } else {
            $res = Db::name('country')->alias('c')
                ->join('country_lang l', "c.code = l.country_code and l.lang ='{$lang}'", 'left')
                ->field('image as country_flag,IFNULL(l.name,name_app) as country_name')
                ->where(['c.code' => $countryCode])
                ->find() ?: ['country_flag' => '', 'country_name' => ''];
            redis()->hMSet(self::COUNTRY_LISTS_KEY . $countryCode . $lang, $res);
            return $res[$key];
        }
    }

    /**
     * 获取礼物基础数据缓存
     * @param int $giftId 礼物ID
     * @param string $key 需要获取key
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function getGiftCache(int $giftId, $key)
    {
        $data = redis()->hGet(self::GIFT_BASE_LISTS_KEY . $giftId, $key);
        if ($data) {
            return $data;
        } else {
            $gift = db('gift')
                ->field('id,name,image,price,animate,name_id')
                ->find($giftId);
            redis()->hMSet(self::GIFT_BASE_LISTS_KEY . $giftId, $gift);
            return $gift[$key];
        }
    }

    /**
     * 获取礼物lang名称
     * @param string $giftId 礼物id
     * @param string $lang 语言
     * @return mixed|string
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function getGiftLangNameCache(int $giftId, string $lang)
    {
        $data = redis()->Get(self::GIFT_LANG_NAME_KEY . $giftId . $lang);
        if ($data) {
            return $data;
        } else {
            $name = Db::name('gift_lang')
                ->where(['lang' => $lang])
                ->where(['gift_id' => $giftId])
                ->value('name') ?: '';
            redis()->Set(self::GIFT_LANG_NAME_KEY . $giftId . $lang, $name);
            return $name;
        }
    }
}
