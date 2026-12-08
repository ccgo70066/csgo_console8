<?php

namespace app\common\model\contract;

use think\Model;

/**
 * 合约档位配置 contract_tier
 * Class ContractTier
 */
class ContractTier extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'created_at';
    protected $updateTime = 'updated_at';
    protected $deleteTime = false;

    /**
     * 获取状态信息
     */
    public static function getStatusList()
    {
        $maps = [
            0 => ['title' => '启用', 'value' => '1', 'checked' => true],
            1 => ['title' => '禁用', 'value' => '0', 'checked' => false],
        ];
        return $maps;
    }
}
