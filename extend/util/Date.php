<?php

namespace util;

class Date
{
    /**
     * 传入时间戳,计算距离现在的时间
     * @param number $timestamp 时间戳
     * @return string     返回多少以前
     */
    public function human_time($timestamp): string
    {
        $timestamp = (int)substr($timestamp, 0, 10);
        $int = time() - $timestamp;
        if ($int < 60) {
            $str = __('just now');
        }elseif ($int < 3600) {
            $str = __('%s minutes ago', floor($int / 60));
        }elseif ($int < 86400) {
            $str = __('%s hours ago', floor($int / 3600));
        }elseif ($int < 2678400) {    //31天
            $str = __('%s days ago', floor($int / 86400));
        }elseif ($int < 31536000) {  //365天
            $str = __('%s months ago', floor($int / 2678400));
        }else {
            $str = date('Y-m-d H:i:s', $timestamp);
        }
        return $str;
    }

    public static function format_second($second): string
    {
        if ($second <= 60) {
            $str = sprintf('%d秒', $second);
        }elseif ($second < 3600) {
            $str = sprintf('%.2f分钟', ($second / 60));
        }elseif ($second < 86400) {
            $str = sprintf('%.2f小时', ($second / 3600));
        }elseif ($second < 1728000) {
            $str = sprintf('%.2f天', ($second / 86400));
        }else {
            $str = sprintf('%.2f月', ($second / 86400 * 30));
        }
        return $str;
    }

    public static function convertToHoursMins($time, $format = '%02d:%02d')
    {
        if ($time < 1) {
            return;
        }
        $hours = floor($time / 60);
        $minutes = ($time % 60);
        return sprintf($format, $hours, $minutes);
    }

    /**
     * 获取当前时间到下一个整点时间的秒数
     * @param int $interval 整点间隔(分钟)
     * @return int
     */
    public static function get_next(int $interval = 30): int
    {
        $minute = (intval(date('i') / $interval) + 1) * 30;
        $date = strtotime("+{$minute}minute", strtotime(date('Y-m-d H:00:00')));
        return $date - time();
    }


    /**
     * 判断当前时间是否在区间内(支持跨天)
     * @param string $start 时分秒
     * @param string $end
     * @return bool
     */
    public static function isCurrentTimeInRange(string $start, string $end): bool
    {
        $currentTime = date('H:i:s');
        if ($start > $end) {
            return ($currentTime >= $start || $currentTime <= $end);
        }
        return ($currentTime >= $start && $currentTime <= $end);
    }


}
