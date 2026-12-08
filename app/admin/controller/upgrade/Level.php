<?php

namespace app\admin\controller\upgrade;

use app\AdminController;
use app\common\model\upgrade\UpgradeLevel as UpgradeLevelModel;
use support\Response;

/**
 * 升级分级
 * Class Level
 */
class Level extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->model = new UpgradeLevelModel();
    }

    public function index(): Response
    {
        if (request()->isAjax()) {
            return parent::index();
        }

        return $this->view('/upgrade/level/index');
    }

    public function add(): Response
    {
        if (request()->isPost()) {
            return parent::add();
        }

        return $this->view(
            '/upgrade/level/add',
            [
                'data'       => $this->getTableFields(),
                'statusList' => UpgradeLevelModel::getStatusList(),
            ]
        );
    }

    public function edit(): Response
    {
        if (request()->isPost()) {
            return parent::edit();
        }

        return $this->view(
            '/upgrade/level/add',
            [
                'data'       => $this->model->find(input('id')),
                'statusList' => UpgradeLevelModel::getStatusList(),
            ]
        );
    }
}
