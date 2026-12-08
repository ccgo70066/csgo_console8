<?php

namespace app\common\model\box;

use support\Db;
use think\Model;

/**
 * goods
 * 箱子分类
 * Class BoxCategory
 * @package app\common\model\goods
 */
class BoxCategory extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 获取列表数据
     */
    public static function list($type = 1)
    {
        $list = self::where('status', 1)->where('type', $type)->order('sort asc')->field('id,name,name_json')->select()->toArray();
        $lang = self::getCurrentLang();
        foreach ($list as &$item) {
            $nameJson = json_decode($item['name_json'] ?? '', true);
            if (is_array($nameJson)) {
                $item['name'] = $nameJson[$lang] ?? ($nameJson['zh'] ?? $item['name']);
            }
            unset($item['name_json']);
        }
        return $list;
    }

    /**
     * 获取分类数据
     */
    public static function getCategoryArray($type = 1)
    {
        $list = self::where('status', 1)->where('type', $type)->order('sort asc')->field('id,name,name_json')->select()->toArray();
        $lang = self::getCurrentLang();
        $result = [];
        foreach ($list as $item) {
            $name = $item['name'];
            $nameJson = json_decode($item['name_json'] ?? '', true);
            if (is_array($nameJson)) {
                $name = $nameJson[$lang] ?? ($nameJson['zh'] ?? $name);
            }
            $result[$item['id']] = $name;
        }
        return $result;
    }

    /**
     * 获取当前语言短码 (zh/en/id)
     */
    public static function getCurrentLang(): string
    {
        $locale = locale() ?: 'zh_CN';
        return substr($locale, 0, 2);
    }

    /**
     * 获取状态信息
     */
    public static function getIsFirstOpenList()
    {
        $maps = [
            0 => ['title' => '是', 'value' => '1', 'checked' => false],
            1 => ['title' => '否', 'value' => '0', 'checked' => true],
        ];
        return $maps;
    }
}
