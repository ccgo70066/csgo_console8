<?php

namespace app\common\ConstDefined;

class CommonConst
{
    const lang = ['en', 'ru', 'es', 'pt', 'de'];
    const currency = ['usd', 'rub', 'brl',];

    /**
     * 多语言回显行：已有语言在前，补齐 langArr 中缺少的语言 key
     * @param string|array|null $json
     * @return array
     */
    public static function langRows($json)
    {
        $decoded = is_array($json) ? $json : (json_decode((string)$json, true) ?: []);
        return $decoded + array_fill_keys(CommonConst::lang, '');
    }

    public static function displayPrice($amount, $precision = 2)
    {
        $currency = get_currency();
        if (!in_array($currency, CommonConst::currency) || $currency == 'usd') {
            return $amount;
        }
        $amount = floatval(bcmul($amount, get_site_config('usd_' . $currency), $precision));
        return $amount;
    }

    public static function cnyToUsd($amount)
    {
        return bcdiv(bcdiv($amount, 6.8, 4), '1', 2);
    }

    public static function restoreDollar($amount, $currency = null)
    {
        !$currency && $currency = get_currency();
        $currency = strtolower((string)$currency);
        if (!in_array($currency, CommonConst::currency) || $currency == 'usd') {
            return $amount;
        }
        return bcdiv($amount, get_site_config('usd_' . $currency) ?: 1, 2);
    }

    /** 给socket使用多货币类型取价 */
    public static function priceArr($amount)
    {
        $arr = [];
        foreach (CommonConst::currency as $item) {
            $arr[$item] = $item == 'usd' ? $amount :
                bcdiv(bcmul($amount, get_site_config('usd_' . $item) ?: 1, 4), '1', 2);
        }
        return $arr;
    }

    public static function getUsdRate($currency = null)
    {
        !$currency && $currency = get_currency();
        if ($currency == 'usd') {
            return 1;
        }
        return get_site_config('usd_' . $currency);
    }

    public static function getAction($richText = false): array
    {
        $data = [
            ['action' => '', 'name' => '无', 'text' => '无跳转动作', 'actionUrl' => 0, 'input_text' => ''],
            ['action' => 'inner', 'name' => '内部链接', 'text' => '跳转到内部模块', 'actionUrl' => 1, 'input_text' => '跳转到内部模块'],
            ['action' => 'outer', 'name' => '外部链接', 'text' => '新窗口打开链接', 'actionUrl' => 1, 'input_text' => '新窗口打开链接'],
        ];
        if ($richText) {
            $data[] = ['action' => 'richText', 'name' => '富文本编辑', 'text' => '富文本编辑', 'actionUrl' => 1, 'input_text' => '富文本编辑'];
            $data[] = ['action' => 'copy', 'name' => '复制促销码', 'text' => '复制促销码', 'actionUrl' => 1, 'input_text' => '复制促销码'];
        }
        return $data;
    }

    public static function getActionText($action): string
    {
        $list = [
            ''         => '无',
            'roll'     => '指定Roll房',
            'battle'   => '对战',
            'url'      => '指定URL链接',
            'richText' => '富文本编辑',
        ];
        return $list[$action] ?? '';
    }

    public static function getDateZone($datetime)
    {
        $tz = new \DateTimeZone(date_default_timezone_get());
        return (new \DateTime($datetime, $tz))->format('Y-m-d H:i:sP');
    }
}
