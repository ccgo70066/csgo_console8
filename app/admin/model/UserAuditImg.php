<?php

namespace app\admin\model;

use think\Model;
use think\facade\Db;


/**
 * user_audit_img
 * 头像审核
 * Class UserAuditImg
 * @package app\admin\model
 */
class UserAuditImg extends Model
{
    // 定义时间戳字段名
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $deleteTime = false;

    /**
     * 获取未审核的头像数量
     * @param int $type 1=用户,2=主播
     */
    public static function getCount()
    {
        $map = "status = 1";
        return  self::where($map)->count();
    }


    /**
     * 通过
     * @param $id
     * @return void
     * @throws
     */
    public static function through($id,$status)
    {
        self::where('id',$id)->update([
                                          'status' => $status,
                                          'audit'=>session('AdminLogin.id'),
                                          'audit_time'=>datetime()
                                      ]);

    }

}