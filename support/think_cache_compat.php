<?php
/**
 * 兼容层：webman/think-cache 2.x 起门面类由 think\facade\Cache 改为 support\think\Cache。
 *
 * 共用层（app/functions.php、app/common/**、app/business.php）会单向同步到仍在使用
 * 1.x 插件的 csgo_console / csgo_pay，所以不在业务代码里改类名，只在 api 侧注册类别名。
 * 待 console / pay 二期升级完成后可删除本文件。
 */
if (!class_exists('think\facade\Cache', false) && class_exists(\support\think\Cache::class)) {
    class_alias(\support\think\Cache::class, 'think\facade\Cache');
}
