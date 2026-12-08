<?php
/**
 * 后台视图路径与模板编译回归校验
 *
 * 1. 把控制器里所有 view('...') / $this->view('...') 的字面量，交给
 *    app\common\view\ThinkPHP::resolve() 解析，检查落盘文件是否存在（大小写敏感，
 *    生产 Linux 大小写敏感，本地 macOS 不敏感会掩盖问题）；
 * 2. 用 think-template 3.x 全量解析 app/**\/*.html，捕获标签/语法错误。
 *
 * 用法：/path/to/php85 tools/check_templates.php
 */

$base = dirname(__DIR__);
require $base . '/vendor/autoload.php';

/** 大小写敏感的文件存在性检查 */
function exact_file(string $path): bool
{
    $path = str_replace('\\', '/', $path);
    $prefix = str_starts_with($path, '/') ? '/' : '';
    $parts = array_values(array_filter(explode('/', $path), fn($p) => $p !== ''));
    $cur = $prefix;
    foreach ($parts as $part) {
        $entries = @scandir($cur === '' ? '.' : $cur);
        if ($entries === false || !in_array($part, $entries, true)) {
            return false;
        }
        $cur = rtrim($cur, '/') . '/' . $part;
    }
    return is_file($cur);
}

use app\common\view\ThinkPHP as ViewHandler;

$resolve = new ReflectionMethod(ViewHandler::class, 'resolve');
$resolve->setAccessible(true);

$controllerRoot = $base . '/app';
$iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($controllerRoot, FilesystemIterator::SKIP_DOTS));

$calls = [];   // [模板串, 来源文件, 应用名]
foreach ($iter as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') {
        continue;
    }
    $path = str_replace('\\', '/', $f->getPathname());
    if (strpos($path, '/developer/stubs/') !== false || strpos($path, '/view/') !== false) {
        continue;
    }
    $src = file_get_contents($path);
    // view('/x') / view('x')
    if (preg_match_all("/\bview\(\s*'([^']*)'/", $src, $m)) {
        foreach ($m[1] as $t) {
            $calls[] = [$t, $path];
        }
    }
}

// 推断每个控制器的默认视图目录：app/<app>/view/，admin 域为 app/admin/view/
$missing = [];
$ok = 0;
foreach ($calls as [$template, $file]) {
    if ($template === '' || str_contains($template, '$')) {
        continue; // 动态模板串无法静态校验
    }
    $defaultViewPath = $base . '/app/admin/view/';
    [$viewPath, $tpl] = $resolve->invoke(null, $template, $defaultViewPath);
    $full = rtrim($viewPath, '/') . '/' . $tpl . '.html';
    if (exact_file($full)) {
        $ok++;
    } else {
        $missing[] = str_replace($base, '', $file) . '  →  ' . str_replace($base, '', $full) . "   (原串: $template)";
    }
}

printf("视图调用字面量: %d 处，命中 %d 处，缺失 %d 处\n", count($calls), $ok, count($missing));
foreach (array_slice($missing, 0, 20) as $m) {
    echo "  ! $m\n";
}

// ---- 模板编译校验 ----
$options = [
    'view_path'  => $base . '/app/admin/view/',
    'cache_path' => sys_get_temp_dir() . '/tplcheck/',
    'view_suffix' => 'html',
];
$config = require $base . '/config/view.php';
$options = array_merge($options, $config['options'] ?? []);

// taglib 依赖 app/functions.php 等运行时函数，这里只做语法级解析
$tplFiles = [];
$it2 = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/app', FilesystemIterator::SKIP_DOTS));
foreach ($it2 as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'html') {
        continue;
    }
    // developer/stubs 是代码生成器模板（含占位符、引用生成后的 layout），跳过
    if (strpos(str_replace('\\', '/', $f->getPathname()), '/developer/stubs/') !== false) {
        continue;
    }
    $tplFiles[] = $f->getPathname();
}

$errs = [];
$parsed = 0;
$tpl = new think\Template($options);
foreach ($tplFiles as $tf) {
    try {
        $content = file_get_contents($tf);
        $tpl->parse($content);
        $parsed++;
    } catch (Throwable $e) {
        $errs[] = str_replace($base, '', $tf) . ' => ' . get_class($e) . ': ' . $e->getMessage();
    }
}

printf("\n模板解析: %d 个，成功 %d，失败 %d\n", count($tplFiles), $parsed, count($errs));
foreach (array_slice($errs, 0, 10) as $e) {
    echo "  ! $e\n";
}

echo ($missing === [] && $errs === []) ? "\n结果: PASS\n" : "\n结果: FAIL\n";
