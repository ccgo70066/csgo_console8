<?php

namespace app\common\model\set;

use DfaFilter\SensitiveHelper;
use think\facade\Cache;
use think\Model;


class Shield extends Model
{

    // 表名
    protected $name = 'shield';

    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    protected $deleteTime = false;

    // 追加属性
    protected $append = [

    ];

    /**
     * 敏感词屏蔽
     * @param $content string 文本
     * @param $type string 类型:1=屏蔽词,2=替换词
     */
    public static function sensitive_filter($content, $type)
    {
        if (!$content) {
            return $content;
        }

        $tree = self::get_illegal_word($type);
        if (!$tree) {
            return $content;
        }
        $newContent = $content;
        $matchArr = SensitiveHelper::init()->setTree($tree)->getBadWord(strtolower($content), '#', true);
        if ($matchArr) {
            foreach ($matchArr as $value) {
                $newContent = str_ireplace($value, str_repeat('#', strlen($value)), $newContent);
            }
        }
        if ($content !=$newContent) {
            $checkStr =preg_replace('/([a-zA-Z][#]{1,10}|[#]{1,10}[a-zA-Z])/', '1', $newContent);
            if (strpos($checkStr,'#') ===false) {
                return $content;
            }
        }
        $newContent = preg_replace('/#/', '*', $newContent);

        return $newContent;
    }


    public static function get_illegal_word($type = 0)
    {
        //todo 缓存
        $query = self::order('create_time desc');
        if ($type) {
            $query = $query->where('type', $type);
        }
        $res = $query->column('name');
        return $res;
    }


}
