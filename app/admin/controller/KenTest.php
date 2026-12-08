<?php

declare(strict_types=1);

// +----------------------------------------------------------------------
// | swiftAdmin 极速开发框架 [基于WebMan开发]
// +----------------------------------------------------------------------
// | Copyright (c) 2020-2030 http://www.swiftadmin.net
// +----------------------------------------------------------------------
// | swiftAdmin.net High Speed Development Framework
// +----------------------------------------------------------------------
// | Author: meystack <coolsec@foxmail.com> Apache 2.0 License
// +----------------------------------------------------------------------
namespace app\admin\controller;

use app\admin\controller\box\Box;
use app\admin\service\AnchorService;
use app\admin\service\RollService;
use app\AdminController;
use app\admin\service\GoodsService;
use app\common\library\ChinaName;
use app\common\model\box\Box as BoxModel;
use app\common\model\roll\RollGoodsMiddle;
use app\common\service\AutoRoomOpen;
use fast\Http;
use support\Response;
use think\Exception;
use think\facade\Db;

class KenTest extends AdminController
{
    public $noNeedAuth = ['*'];

    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        return 'ok';
    }
}
