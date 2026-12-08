<?php

namespace app\common\service;

use think\facade\Db;

class TaskService
{
    /**
     * 任务
     */
    public static function init_task($user_id)
    {
        $today_task = db('user_task')->where(['status' => 1])->where('type', 2)->select();
        foreach ($today_task as $v) {
            $exist = Db::name('user_task_log')->where([
                'user_id' => $user_id,
                'task_id' => $v['id'],
                'date'    => date('Y-m-d'),
            ])->find();
            if (!$exist) {
                $insertAll[] = [
                    'user_id'     => $user_id,
                    'task_id'     => $v['id'],
                    'type'        => $v['type'],
                    'date'        => date('Y-m-d'),
                    'target'      => $v['target'],
                    'create_time' => date('Y-m-d H:i:s'),
                ];
            }
        }
        if (!empty($insertAll)) {
            Db::name('user_task_log')->insertAll($insertAll);
        }

        return 1;
    }


    /**
     * @param $userId
     * @param $module   1=开箱,2=充值,3=对战,4=总任务奖励
     * @param $target   int 完成数量
     * @return void
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public static function process_task($userId, $module, $target = 1)
    {
        //初始化任务进度
        self::init_task($userId);
        $taskList = Db::name('user_task')->where('module', $module)->where('status', 1)->select()->toArray();
        foreach ($taskList as $task) {
            $where = [
                'user_id'  => $userId,
                'task_id'  => $task['id'],
                'complete' => 0
            ];
            $taskLogInfo = Db::name('user_task_log')->where($where)->find();
            if ($taskLogInfo) {
                $update = [];
                $update['finish_target'] = $taskLogInfo['finish_target'] + $target;
                if ($update['finish_target'] >= $taskLogInfo['target']) {
                    $update['complete'] = 2;
                    $update['finish_target'] = $taskLogInfo['target'];
                }
                Db::name('user_task_log')->where($where)->update($update);
            }
        }
    }

}
 