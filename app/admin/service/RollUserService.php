<?php

namespace app\admin\service;

use app\common\model\roll\RollUser as RollUserModel;

class RollUserService
{
    public function getItem($user_id, $roll_id)
    {
        return RollUserModel::where(['user_id' => $user_id,'roll_id' => $roll_id])->find('id');
    }

    public function insertRollUser($user_id, $roll_id)
    {
        $data = [
            'user_id'=>$user_id,
            'roll_id' => $roll_id,
        ];
        return RollUserModel::create($data);
    }
}
