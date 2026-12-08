<?php

namespace fast;

/**
 * 中文转拼音类
 */
class Pinyin
{

    /**
     * 获取文字的拼音
     * @param string  $chinese   中文汉字
     * @param boolean $onlyfirst 是否只返回拼音首字母
     * @param string  $delimiter 分隔符
     * @param bool    $ucfirst   是否首字母大写
     * @return string
     */
    public static function get($chinese, $onlyfirst = false, $delimiter = '', $ucfirst = false)
    {

        $pinyin = new \Overtrue\Pinyin\Pinyin();

        // 4.x 返回字符串、6.x 返回 Collection（abbr 第二参变为 bool），按运行时能力分支
        $isV6 = method_exists($pinyin, 'converter');
        if ($onlyfirst) {
            $result = $isV6
                ? (string)$pinyin->abbr($chinese)->join($delimiter)
                : $pinyin->abbr($chinese, $delimiter);
        } else {
            $result = $isV6
                ? (string)\Overtrue\Pinyin\Pinyin::converter()->noPunctuation()->noTone()->convert($chinese)->join($delimiter)
                : $pinyin->permalink($chinese, $delimiter);
        }
        if ($ucfirst && $delimiter !== '') {
            $pinyinArr = explode($delimiter, $result);
            $result = implode($delimiter, array_map('ucfirst', $pinyinArr));
        }

        return $result;
    }

}
