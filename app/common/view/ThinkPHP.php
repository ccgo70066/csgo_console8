<?php
/**
 * swiftAdmin 后台视图处理器（webman 2.x 兼容层）
 *
 * 背景：webman 2.0 改了「/ 开头」模板串的解析语义。
 *   1.x：view('/system/user/index') → app/{app}/view/system/user/index.html
 *   2.x：view('/system/user/index') → base_path('system/user')/index.html（必然不存在）
 *
 * 后台历史写法是 1.x 的「相对应用视图目录」，共 105 处 view('/xxx')，
 * 直接升级会导致全部内页 500（template not exists）。故在此保留 1.x 语义，
 * 同时兼容 2.x 框架自身产生的三种形式：
 *   1. /app/admin/view/system/user/index（template_inputs 自动推导，含 /view/ 段）
 *   2. 绝对模板文件路径
 *   3. 不带前导斜杠的相对路径（2.x 默认行为，与 1.x 一致）
 */

namespace app\common\view;

use think\Template;
use Webman\View;

class ThinkPHP implements View
{
    /**
     * Assign. 变量挂到当前请求上，随请求结束销毁，避免常驻进程串数据
     * @param string|array $name
     * @param mixed $value
     * @return void
     */
    public static function assign(string|array $name, mixed $value = null): void
    {
        $request = request();
        if (!$request) {
            return;
        }
        $request->_view_vars = array_merge((array)($request->_view_vars ?? []), is_array($name) ? $name : [$name => $value]);
    }

    /**
     * Render.
     * @param string $template
     * @param array $vars
     * @param string|null $app
     * @param string|null $plugin
     * @return string
     */
    public static function render(string $template, array $vars, ?string $app = null, ?string $plugin = null): string
    {
        $request = request();
        $plugin = $plugin === null ? ($request->plugin ?? '') : $plugin;
        $app = $app === null ? ($request->app ?? '') : $app;
        $configPrefix = $plugin ? "plugin.$plugin." : '';
        $viewSuffix = config("{$configPrefix}view.options.view_suffix", 'html');
        $baseViewPath = $plugin ? base_path() . "/plugin/$plugin/app" : app_path();
        $defaultViewPath = $app === '' ? "$baseViewPath/view/" : "$baseViewPath/$app/view/";

        [$viewPath, $template] = static::resolve($template, $defaultViewPath);

        $defaultOptions = [
            'view_path'  => $viewPath,
            'cache_path' => runtime_path() . '/views/',
            'view_suffix' => $viewSuffix,
        ];
        $options = array_merge($defaultOptions, config("{$configPrefix}view.options", []));
        $views = new Template($options);

        if (isset($request->_view_vars)) {
            $vars = array_merge((array)$request->_view_vars, $vars);
        }

        ob_start();
        try {
            $views->fetch($template, $vars);
        } finally {
            $content = ob_get_clean();
        }
        return $content;
    }

    /**
     * 解析模板串 → [视图根目录, 模板相对名]
     *
     * @param string $template 模板串
     * @param string $defaultViewPath 应用默认视图目录（app/{app}/view/）
     * @return array
     */
    protected static function resolve(string $template, string $defaultViewPath): array
    {
        $template = trim($template);
        if ($template === '') {
            return [$defaultViewPath, ''];
        }

        // ① 绝对模板文件路径：直接取所在目录 + 文件名（去掉后缀）
        if (str_starts_with($template, '/') && is_file($template)) {
            $suffix = pathinfo($template, PATHINFO_EXTENSION);
            $name = pathinfo($template, PATHINFO_FILENAME);
            return [rtrim(dirname($template), '/') . '/', $suffix ? $name : basename($template)];
        }

        // ② webman 2.x 框架内部形式：/app/admin/view/xxx/yyy
        if (str_contains($template, '/view/')) {
            [$prefix, $sub] = explode('/view/', $template, 2);
            $prefix = trim($prefix, '/');
            $viewPath = ($prefix === '' ? base_path() : base_path() . $prefix . '/') . 'view/';
            return [$viewPath, $sub];
        }

        // ③ 「/ 开头」= 1.x 语义：相对应用视图目录
        if (str_starts_with($template, '/')) {
            return [$defaultViewPath, ltrim($template, '/')];
        }

        // ④ 其余：相对应用视图目录（2.x 与 1.x 一致）
        return [$defaultViewPath, $template];
    }
}
