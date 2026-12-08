<?php

namespace app\common\model\payx;

use think\Model;

/**
 * country
 * 国家表
 * Class Country
 */
class Country extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';

    /**
     * 国家下拉列表：id => 显示名（优先中文名，回退英文名/本地名）
     * @return array
     */
    public static function selectList(): array
    {
        $list = self::order('weigh asc')->field('id,name,name_en,name_zh')->select()->toArray();
        $data = [];
        foreach ($list as $item) {
            $name = $item['name_zh'] ?: ($item['name_en'] ?: $item['name']);
            $data[$item['id']] = $name;
        }
        return $data;
    }

    /**
     * 供 xmSelect 组件使用的数据：[{name, value}]，value 为国家 id
     * @return array
     */
    public static function selectOptions(): array
    {
        $options = [];
        foreach (self::selectList() as $id => $name) {
            $options[] = ['name' => $name, 'value' => (string)$id];
        }
        return $options;
    }

}
