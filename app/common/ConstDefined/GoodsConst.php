<?php

namespace app\common\ConstDefined;

class GoodsConst
{
    const PRICE_TYPE_LAJI = 0;
    const PRICE_TYPE_PUTONG = 1;
    const PRICE_TYPE_ZHONGJI = 2;
    const PRICE_TYPE_GAOJI = 3;

    // box_goods.goods_color 枚举: 1=红色, 2=金色, 3=紫色, 4=蓝色, 5=白色
    const COLOR_RED = 1;
    const COLOR_GOLD = 2;
    const COLOR_PURPLE = 3;
    const COLOR_BLUE = 4;
    const COLOR_WHITE = 5;


    /**
     * 获取饰品名称字段表达式(按语言取值):
     * en=英文取 market_hash_name, zh开头=中文取 name, 其它语言取 name_json 中对应主语言码, 无值时回退英文
     * 兼容区域码(如 zh_CN、ru-RU), 取下划线/连字符前的主语言码进行匹配
     * @param string      $alias 表名或别名前缀,空字符串表示不带前缀
     * @param string|null $lang  语言,默认取当前请求语言
     * @return string 原始字段表达式,需配合 field/whereRaw 使用
     */
    public static function goodsNameField($alias = 'goods', $lang = null)
    {
        // 取首个非字母前的主语言码并转小写, 既兼容 zh_CN/ru-RU 又保证拼入 JSON 路径时只剩字母避免注入
        $lang = preg_replace('/[^a-z].*$/', '', strtolower((string)($lang ?: get_lang())));
        $prefix = $alias === '' ? '' : $alias . '.';
        if (strpos($lang, 'zh') === 0) {
            return $prefix . 'name';
        }
        if ($lang === '' || $lang === 'en') {
            return $prefix . 'market_hash_name';
        }
        // 其它语言取 name_json 对应主语言码,缺失或为空时回退英文 market_hash_name
        return "IFNULL(NULLIF(JSON_UNQUOTE(JSON_EXTRACT({$prefix}name_json, '\$.{$lang}')), ''), {$prefix}market_hash_name)";
    }

    /**
     * 获取饰品-品质
     * 品质：1=大师、2=违禁、3=隐秘、4=保密、5=受限、6=军规级、7=工业级、8=消费级、8=非凡、10=卓越、11=奇异、12=高级、13=普通级
     */
    public static function getRarity($key = null)
    {
        $maps = [
            1  => '大师',
            2  => '违禁',
            3  => '隐秘',
            4  => '保密',
            5  => '受限',
            6  => '军规',
            7  => '工业',
            8  => '消费',
            9  => '非凡',
            10 => '卓越',
            11 => '奇异',
            12 => '高级',
            13 => '普通'
        ];
        if ($key) {
            return $maps[$key] ?: '';
        } else {
            return $maps;
        }
    }

    /**
     * 获取饰品-类别
     * 饰品-类别：1=普通、2=StatTrak™、3=纪念品、4=★、5=★ StatTrak™
     */
    public static function getQuality($quality = null)
    {
        $maps = [
            1 => '普通',
            2 => 'StatTrak™',
            3 => '纪念品',
            4 => '★',
            5 => '★ StatTrak™',
        ];
        if ($quality) {
            return $maps[$quality];
        } else {
            return $maps;
        }
    }


    /**
     * 获取饰品-外观
     * 饰品-外观：1=崭新出厂、2=略有磨损、3=久经沙场、4=破损不堪、5=战痕累累、6=无涂装
     */
    public static function getExterior($key = null)
    {
        $maps = [
            1 => '崭新出厂',
            2 => '略有磨损',
            3 => '久经沙场',
            4 => '破损不堪',
            5 => '战痕累累',
            6 => '无涂装',
        ];
        if ($key) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }

    /**
     * 获取饰品-颜色
     * 饰品-颜色：1=金色、2=红色、3=粉色、4=紫色、5=蓝色、6=浅蓝色、7=白色
     */
    public static function getColorText($key = null)
    {
        $maps = [
            1 => '金色',
            2 => '红色',
            3 => '紫色',
            4 => '蓝色',
            5 => '白色',
        ];
        if ($key) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }

    public static function getColor($key = null)
    {
        $maps = [
            1 => '#DEAE51',
            2 => '#DE6B51',
            3 => '#B851DE',
            4 => '#519ADE',
            5 => '#FFFFFF',
        ];
        if ($key) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }

    public static function rarityToColor($key = null)
    {
        $maps = [
            1  => 1,
            2  => 1,
            3  => 2,
            4  => 3,
            5  => 4,
            6  => 4,
            7  => 5,
            8  => 5,
            9  => 2,
            10 => 4,
            11 => 3,
            12 => 5,
            13 => 5
        ];
        if ($key) {
            return $maps[$key];
        } else {
            return $maps;
        }
    }

}
