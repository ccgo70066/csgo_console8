<?php
/**
 * 后台路由全量探活
 *
 * 扫描 app/admin/controller 下所有 public 方法，拼成 /admin/<目录>/<类>/<动作>，
 * 并发请求本地实例。未登录时：路由存在 → 302（跳登录）或 200；路由不存在 → 404。
 *
 * 用法：php tools/check_routes.php [baseUrl]
 */

$base = dirname(__DIR__);
$baseUrl = $argv[1] ?? 'http://127.0.0.1:8901';
// 可选：带会话 cookie 跑，能验证登录后页面的真实渲染（否则只验路由可达性）
$cookie = $argv[2] ?? '';

function studly(string $s): string
{
    return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $s)));
}

$root = $base . '/app/admin/controller';
$iter = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$urls = [];
foreach ($iter as $f) {
    if (!$f->isFile() || $f->getExtension() !== 'php') {
        continue;
    }
    $rel = str_replace([$root . '/', '.php'], '', str_replace('\\', '/', $f->getPathname()));
    if (str_contains($rel, 'developer/stubs/')) {
        continue;
    }
    $segments = explode('/', $rel);
    $class = array_pop($segments);
    $src = file_get_contents($f->getPathname());
    preg_match_all('/public function ([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/', $src, $m);
    foreach ($m[1] as $action) {
        if (in_array(strtolower($action), ['__construct', '__call', '__get', '__set'], true)) {
            continue;
        }
        $path = array_merge(['admin'], $segments, [$class, $action]);
        $urls[$baseUrl . '/' . implode('/', $path)] = true;
    }
}

$urls = array_keys($urls);
printf("待探活路由: %d 个\n", count($urls));

$mh = curl_multi_init();
$handles = [];
$results = [];
$concurrency = 16;
$queue = $urls;

$add = function () use (&$queue, &$handles, $mh, $concurrency, $cookie) {
    while (count($handles) < $concurrency && $queue) {
        $url = array_shift($queue);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_NOBODY         => false,
        ]);
        if ($cookie !== '') {
            curl_setopt($ch, CURLOPT_COOKIE, $cookie);
        }
        curl_multi_add_handle($mh, $ch);
        $handles[(int)$ch] = $url;
    }
};

$add();
do {
    curl_multi_exec($mh, $running);
    curl_multi_select($mh, 1.0);
    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        $url = $handles[(int)$ch];
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $body = curl_multi_getcontent($ch);
        // swiftAdmin 把异常吞成 HTTP 200 + {"code":0,"msg":"Server error"}，需要单独识别
        if ($code === 200 && str_contains((string)$body, '"msg":"Server error"')) {
            $code = 599;
        }
        $results[$url] = $code;
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        unset($handles[(int)$ch]);
        $add();
    }
} while ($handles || $queue);

$notFound = [];
$serverError = [];
$counts = [];
foreach ($results as $url => $code) {
    $counts[$code] = ($counts[$code] ?? 0) + 1;
    if ($code === 404) {
        $notFound[] = str_replace($baseUrl, '', $url);
    } elseif ($code >= 500 && $code !== 599) {
        $serverError[] = str_replace($baseUrl, '', $url) . " ($code)";
    }
}

ksort($counts);
echo "状态码分布: ";
foreach ($counts as $code => $n) {
    echo "$code=$n  ";
}
echo "\n";

if ($notFound) {
    echo "\n404 路由 (" . count($notFound) . "):\n";
    foreach ($notFound as $u) {
        echo "  ! $u\n";
    }
}
$swallowed = array_keys(array_filter($results, fn($c) => $c === 599));
if ($swallowed) {
    echo "\n应用内 500（HTTP 200 + Server error，" . count($swallowed) . "）:\n";
    foreach ($swallowed as $u) {
        echo "  x " . str_replace($baseUrl, '', $u) . "\n";
    }
}
if ($serverError) {
    echo "\n5xx 路由 (" . count($serverError) . "):\n";
    foreach ($serverError as $u) {
        echo "  ! $u\n";
    }
}
if (!$notFound && !$serverError && !$swallowed) {
    echo "\n结果: PASS（无 404 / 无 5xx）\n";
}
