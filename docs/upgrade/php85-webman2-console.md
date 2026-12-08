# csgo_console 升级 PHP 8.5 + webman 2.2 执行记录

> 项目：`csgo_console`（swiftAdmin 后台，`app/` 47.7k 行 / 314 个 PHP 文件 / 258 个模板）
> 目标：PHP 7.4.33 + webman 1.4.3 → PHP 8.5.8 + webman 2.2.5
> 回滚点：tag `pre-php85`（升级前快照）

---

## 1. 结论

升级已完成并在本地隔离实例（PHP 8.5.8 静态版 / 端口 8901）跑通：

| 指标 | 结果 |
|---|---|
| PHP 8.5 语法检查（真实代码 431 个文件） | **0 错误**（5 个失败项均为 `developer/stubs` 代码生成器模板，7.4 下同样失败） |
| 路由全量探活 | **497 个动作，0 个 404** |
| 未登录探活 | 495 个 302（跳登录）+ 2 个 200，**0 个 5xx** |
| 登录后探活 | 316 个 200、178 个应用内 500（全部为缺参数/缺表，见 §7） |
| 模板编译（think-template 3.0.2） | **255 个 `.html`，0 失败** |
| 视图路径解析 | 251 处 `view()` 字面量，248 处命中，3 处既存死代码 |
| 队列拓扑 | 13 个业务队列全部声明成功，名称/durable/arguments 与 1.x 一致 |
| 延迟消息投递 | AMQP 投递 → 1.5s 后 ACK，链路通 |
| 运行时 `E_DEPRECATED` | 新增 **0 条** |

---

## 2. 依赖矩阵

| 包 | 升级前 | 升级后 |
|---|---|---|
| php | `>=7.4` | `>=8.5` |
| workerman/webman-framework | `1.4.3` | `^2.2`（→ 2.2.5） |
| workerman/workerman | 4.0.42（传递） | `^5.2`（→ 5.2.4） |
| topthink/think-orm | 2.0.54 | `^3.0`（→ 3.0.34） |
| topthink/think-validate / think-template | `^2.0` | `^3.0`（→ 3.0.2） |
| webman/console | `1.0.27` | `^2.3`（→ 2.3.0） |
| webman/think-orm / think-cache / redis-queue | `^1.0` / `^1.0` / `^1.2` | `^2.1` |
| webman/push | `^1.0` | `^1.1` |
| workbunny/webman-rabbitmq | `^1.0`（1.0.8） | `^3.2`（→ 3.2.0） |
| monolog/monolog | `^2.0` | `^3.13` |
| psr/container | `1.1.1` | `^2.0` |
| gregwar/captcha | `1.*` | `^2.1`（→ 2.1.1） |
| overtrue/pinyin | `^4.0` | `^6.0`（→ 6.0.2） |
| symfony/translation | `^5.4` | `^7.4` |
| symfony/var-dumper | `max/var-dumper ^1.2` | `^7.4` |
| tinywan/exception-handler | `^1.1` | `^1.6` |
| yansongda/pay | `~3.0.26` | `^3.7` |
| **新增** | — | `revolt/event-loop ^1.0`（Fiber 事件循环必需） |
| **移除** | `overtrue/wechat ~4.0`、`phpoffice/phpspreadsheet`、`xendit/xendit-php`、`max/var-dumper` | — |

移除依据：`overtrue/wechat` / `PhpOffice` / `Xendit` 在 `app`、`extend`、`process`、`config`、`plugin` 中**引用数均为 0**（微信/阿里支付已停用）。

`composer.json` 的 `autoload.files` 里 `./support/helpers.php` 已删除 —— 2.2.5 由框架自己的 `support/helpers.php` 通过 composer 加载，项目再带一份会 `Cannot redeclare`。

---

## 3. 骨架替换

| 文件 | 动作 |
|---|---|
| `support/bootstrap.php` | 换成 2.2.5 模板：`Worker::$eventLoopClass = Select`（未指定时）、`Config::clear()`、`support\App::loadAllConfig()`、`Middleware::load(..., $firm)`、末尾补回 `gateway_init()` |
| `support/Plugin.php` | 换成 2.x 版（`findHelper()` / `getPsr4()` / `findInstallFile()`）。旧版 `findHepler()` 拼写错误，`copy()` 会把目录当文件写，`composer update` 的 `post-package-update` 会中断 |
| `support/helpers.php` | **删除**（框架提供） |
| `support/ThinkOrm.php` | **删除**（2.x 由 `Webman\ThinkOrm\ThinkOrm` 引导） |
| `config/bootstrap.php` | 收敛为 `[support\bootstrap\Session::class, Webman\ThinkOrm\ThinkOrm::class]`；`support\bootstrap\LaravelDb`、`Webman\ThinkCache\ThinkCache`、`support\ThinkOrm` 均已不存在 |
| `webman`（CLI 入口） | 换成 api 项目版本：用 `$cli->createCommandInstance($command)` 注册命令，并在 CLI 阶段屏蔽 `E_DEPRECATED`、提前加载 `.env` + 时区 |

### 3.1 四个必须知道的 2.x 行为变更

**① 视图模板路径语义（会导致后台所有内页 500）**

| 调用 | 1.4.3 | 2.2.5 |
|---|---|---|
| `view('/system/user/index')` | `app/admin/view/system/user/index.html` ✅ | `{项目根}/system/user/index.html` ❌ |

2.x 把「`/` 开头」当作相对项目根目录。后台历史写法是 1.x 的「相对应用视图目录」，共 **105 处** `view('/xxx')`，直接升级会全部 `template not exists`。

解决：新增 `app/common/view/ThinkPHP.php`（`implements Webman\View`），`config/view.php` 的 `handler` 指向它。解析顺序：

1. 绝对存在的模板文件路径 → 取所在目录 + 文件名
2. 含 `/view/` 段（2.x 框架 `template_inputs()` 自动推导的 `/app/admin/view/x/y`）→ 按 2.x 语义
3. `/` 开头（无 `/view/` 段）→ **按 1.x 语义，相对 `app/{app}/view/`**
4. 其余 → 相对 `app/{app}/view/`（1.x 与 2.x 一致）

`assign()` 仍写 `$request->_view_vars`，不引入跨请求静态变量（常驻进程会串数据）。

**② 日志通道不再回退 default**

`webman/redis-queue` 2.x 的 `Client::connection()` 固定调用 `Log::channel('plugin.webman.redis-queue.default')`，而 2.x 的 `support\Log::channel()` 缺键直接抛 `Undefined array key`，会把 8 个消费进程全部打死。已在 `config/log.php` 显式声明该通道。

**③ 事件循环必须是 Fiber**

`workbunny/webman-rabbitmq` 3.x 基于 `workerman/coroutine`，建连（`await()`）要求处于 Fiber 上下文，否则 `RuntimeException: Not in fiber context`。
`config/server.php` 的 `event_loop` 由 `''` 改为 `Workerman\Events\Fiber::class`，并新增 `revolt/event-loop` 依赖。

**④ CLI 命令注册方式变了**

2.3 的 `webman/console` 通过 `$cli->createCommandInstance()` 注册，内部会兼容老式 `$defaultName` 静态属性；旧入口的 `new $command` 会让 `MakeConsumerCommand` 名字为空，启动直接抛
`LogicException: The command defined in "Webman\RedisQueue\Command\MakeConsumerCommand" cannot have an empty name`。

---

## 4. 队列抽象重构（webman-rabbitmq 1.x → 3.x）

3.x 废弃了 `FastBuilder`，队列/交换机/路由键不再由构造器自动推导，改为 `QueueBuilder` + `BuilderConfig`。

新增三个文件，把拓扑收敛为单一事实来源：

| 文件 | 职责 |
|---|---|
| `process/workbunny/rabbitmq/Queue.php` | 枚举，唯一拓扑注册表。`name()` = `process.workbunny.rabbitmq.<类名>`（**与 1.x `str_replace('\\','.',get_called_class())` 完全一致**）；`delayed()` 由类名 `BuilderDelayed` 后缀推导 |
| `process/workbunny/rabbitmq/BaseQueueBuilder.php` | 消费者基类，构造时由 `Queue::fromBuilderClass()` 反查拓扑并写入 `queueConfig`；提供 `instance()` 兜住 1.x 的 `X::instance()` 调用点 |
| `process/workbunny/rabbitmq/Mq.php` | 投递统一入口 `Mq::publish(Queue $q, array\|string $payload, int $delayMs = 0, array $log = [])`，延迟队列不传 delay 或普通队列传 delay 都会抛 `WebmanRabbitMQException` |

13 个消费者统一改为 `extends BaseQueueBuilder`，`handler(BunnyMessage, MqChannel, MqConnection)` 签名对齐 3.x，删除各自的 `prefetch_* / is_global / delayed` 属性（基类接管）。

`app/business.php::mq_sync_publish()` 同步为 **1.x/3.x 双版本兼容**版本（运行时 `method_exists($builder, 'getBuilderConfig')` 分支），保证共用层在 `csgo_pay` 等未升级项目里仍可用。

插件配置同步 3.x 结构：

- `app.php` → `['enable' => bool, 'logger' => null]`（1.x 的 host/port/账号迁到 `connections.php`）
- 新增 `connections.php`（连接池 + `restart_interval` + `client_properties`）、`bootstrap.php`（`ConnectionsManagement`）
- `process.php` → 13 个消费者，前置 `rabbitmq_switch` 开关判断

---

## 5. PHP 8.5 语法与运行时适配

| 项 | 处数 | 处理 |
|---|---|---|
| 隐式可空参数 `Type $x = null`（8.4 弃用） | 9 处 / 7 文件 | 加 `?`：`app/functions.php`、`app/BaseController.php`、`app/admin/library/Auth.php`、`app/admin/controller/developer/Curd.php`(2)、`app/common/library/Upload.php`(3)、`app/common/exception/ApiException.php`、`extend/WordAnalysis/Analysis.php` |
| `(double)` 强转（8.5 弃用） | 11 处 / 6 文件 | 改 `(float)` |
| `$str{0}` 大括号下标（8.0 移除） | 2 文件 | 直接删除 `extend/util/IDCard.php`、`extend/util/BigToGb.php`（全项目 0 引用） |
| `use support\Db;` 死导入 | 18 处 | 删除（`support\Db` 在 2.x 不存在；业务实际用 `think\facade\Db`） |
| `Monolog\Logger::DEBUG` 常量（monolog 3 移除） | 1 处 | 改 `Monolog\Level::Debug` |
| redis 端口/库号类型（8.1+ 扩展强制 int） | `config/redis.php`、`config/session.php` | 加 `(int)` |
| `Route::fallback` 回调参数无类型（2.x 要求类型声明，否则 404 变 400） | 1 处 | 改 `function (\Webman\Http\Request $request)` |
| overtrue/pinyin 6.x `abbr()` 返回 Collection、第二参变 bool | `extend/fast/Pinyin.php`、`app/functions.php::pinyin()` | 运行时 `method_exists($p, 'converter')` 双分支，4.x/6.x 行为一致 |
| think-cache 2.x 门面改名 `think\facade\Cache` → `support\think\Cache` | 全站 | 新增 `support/think_cache_compat.php` 做 `class_alias`，并在 `config/autoload.php` 的 `files` 注册；新增 `config/think-cache.php`（2.x 读 `think-cache` 键，1.x 是 `thinkcache`，两份取值保持一致，避免缓存静默切库） |
| session handler 类改名 | `config/session.php` | `Webman\Session\RedisSessionHandler` → `Workerman\Protocols\Http\Session\RedisSessionHandler` |
| 时区 | `config/app.php` | 保留 `default_timezone` 三项兜底（`getenv ?: config ?: 'Asia/Shanghai'`） |

---

## 6. 验证方法与结果

新增两个可复用的回归脚本：

```bash
# 1. 视图路径 + 全量模板编译
php tools/check_templates.php

# 2. 路由全量探活（第二个参数可选，带会话可验证登录后真实渲染）
php tools/check_routes.php http://127.0.0.1:8901
php tools/check_routes.php http://127.0.0.1:8901 "SAPHPID=<sid>"
```

`check_templates.php` 的关键点：做**大小写敏感**的文件存在性检查（逐级 `scandir`），因为生产是 Linux、本地 macOS 默认不敏感，会掩盖 `boxGrade` / `freeBox` 这类目录名不一致的问题。

`check_routes.php` 的关键点：swiftAdmin 的 `ExceptionHandler` 会把异常吞成 **HTTP 200 + `{"code":0,"msg":"Server error"}`**，只统计 5xx 会漏掉全部应用内错误，脚本单独把它标记为 599。

实跑环境：

- PHP 8.5.8（static-php-cli bulk，无 ext-mongodb）
- 隔离端口 8901，独立 pid，18 个 worker/进程全部 `[OK]`
- 本地 MySQL（`csgo`，前缀 `aa_`）、Redis 6379、RabbitMQ 5672 均可用

---

## 7. 登录后的 178 个应用内 500（非升级回归）

带会话跑 497 个动作，178 个返回 `Server error`。逐条归类后全部为下列四类，**没有一条是升级特征错误**（无 `Class not found`、无 `undefined method`、无 `template not exists`）：

| 类型 | 条数 | 说明 |
|---|---|---|
| `Undefined array key` / `Trying to access array offset on null` | 128 | 用 GET 直接访问了 POST-only 动作（`edit`/`del`/`copy` 等），缺少 `id` 等必填参数 |
| `Table doesn't exist`（`aa_luck_goods_config`、`aa_company`、`aa_goods_item`、`aa_view_box_statistics`…） | 30 | 本地测试库是 `aa_` 前缀且缺表/缺视图；生产是 `jk_` 前缀 |
| `fwrite()` / 导出类 | 5 | 导出 Excel 时写临时文件失败（沙箱限制） |
| 既存死代码 | 3 | `Index::baseconfig` 引用不存在的 `index/baseconfig.html`（实际文件是 `basecfg.html`）；`system/Department`、`system/Jobs` 引用的模板目录两套代码都没有 |

最后一条是**历史遗留**：旧仓库 `csgo_new/csgo_console` 里同样写 `view('/index/baseconfig')`、同样缺这两个模板目录，与本升级无关。后台菜单若还挂着这几项，需要补模板或下线入口。

---

## 8. 上线步骤

1. 备份当前 `vendor/` 与数据库；
2. 同步以下文件（`vendor/` 由 `composer install` 生成，不要手工拷）：
   - `composer.json` / `composer.lock`
   - `webman`、`support/`（`Plugin.php`、`bootstrap.php`、`think_cache_compat.php`，**删除** `helpers.php`、`ThinkOrm.php`）
   - `config/`：`app.php`、`autoload.php`、`bootstrap.php`、`log.php`、`redis.php`、`route.php`、`server.php`、`session.php`、`view.php`、`think-cache.php`（新增）
   - `config/plugin/`：`tinywan/exception-handler/app.php`、`workbunny/webman-rabbitmq/{app,process,connections,bootstrap}.php`
   - `app/common/view/ThinkPHP.php`（新增）
   - `process/workbunny/rabbitmq/`：`Queue.php`、`Mq.php`、`BaseQueueBuilder.php`（新增）+ 13 个消费者
   - `app/` 内 44 处适配（语法/导入/拼音/`mq_sync_publish`）
3. 服务端 `php -v` 必须是 **8.5**，且扩展齐全：`redis`、`bcmath`、`openssl`、`curl`、`gd`（验证码）、**`mongodb`**（见 §9）；
4. `composer install --no-dev --optimize-autoloader`；
5. 清 `runtime/views/`（旧路径编译出的缓存）；
6. `php webman restart`；
7. 校验顺序：
   - `php webman list` 能正常输出（验证 CLI 入口已换）
   - 启动表里 13 个 `plugin.workbunny.webman-rmq.*` 与 `plugin.webman.redis-queue.consumer` 全部 `[OK]`
   - 登录页能打开、能登录
   - 后台 5 个列表页（用户/管理员/机器人/对战/盒子）逐个点开
   - `rabbitmqctl list_queues name durable` 与升级前快照逐行比对
8. 灰度观察 30 分钟：`runtime/logs/webman-*.log` 中 `deprecated` 应为 0，`ErrorException` 不应出现 `plugin.webman.redis-queue.default` / `Not in fiber context`。

### 回滚

```bash
git checkout pre-php85 -- .   # 或整体回到 tag
composer install              # 恢复 1.4.3 依赖
php webman restart
```

队列拓扑未变（名称、durable、arguments 一致），**回滚不需要清理 RabbitMQ**，存量消息不会被 3.x 消费者吃掉（消费者 tag 相同，灰度期两边抢同一个队列属于预期行为，需注意消费位点）。

---

## 9. 已知遗留

| 项 | 影响 | 建议 |
|---|---|---|
| `ext-mongodb` 缺失 | ①启动即报 `Class "MongoDB\Driver\Command" not found`（`webman/think-orm` 的 `DbManager` 会对 `config/thinkorm.php` 里**所有**连接做心跳，`mongo` 连接每轮心跳抛一次，日志持续刷屏，但工作进程不受影响、HTTP 正常）；②`error_log_out()` 写 Mongo 报 `Class "MongoDB\Driver\BulkWrite" not found`；③`/admin/DebugLog` 页面不可用 | 生产 PHP 8.5 必须编译/安装 `mongodb` 扩展；本地静态版未带，无法验证。**不要通过删 `mongo` 连接配置来消音**，否则 `error_log_out` 会变成更难排查的 "connection not found" |
| `app/queue/redis/` 下插件消费者（`app/queue/redis/PromotionRechargeReorder.php`） | `redis-queue` 2.1.1 的 `Consumer` 接口签名未变，已适配；但 `redis-queue/app.php` 的 `enable` 仍为 `true`，若生产不需要应关闭 | 按业务确认 |
| 本地测试库缺表/缺视图 | §7 的 30 条 `Table doesn't exist` | 生产库为 `jk_` 前缀，需确认这些表/视图存在 |
| `developer/stubs/plugin_init/*` 5 个模板 | 7.4 下也 `parse error`（含占位符的代码生成模板，非真实 PHP） | 无需处理 |
| 后台首页 `index/index` 依赖完整 adminInfo | 手工构造的 session 缺 `face` 会 500 | 真实登录会写入完整字段，非问题 |

---

## 10. 附：本次踩坑清单（供其他 webman 1.x → 2.x 项目参考）

1. `support/helpers.php` 必须删，否则 `Cannot redeclare`；
2. `support\view\ThinkPHP` 的 `/` 开头语义变了，**这是 1.x 后台项目最常见的「全站 500」原因**；
3. `webman` CLI 入口不换，会因 `$defaultName` 失效导致启动即 `LogicException`；
4. `config/log.php` 缺插件通道键，会把消费进程静默打死；
5. `event_loop` 不设 Fiber，rabbitmq 3.x 消费者起不来；
6. `ExceptionHandler` 吞异常成 200 时，路由探活必须识别响应体，只看状态码会全部漏报；
7. macOS 大小写不敏感会掩盖 Linux 上的模板路径错误，校验脚本要做逐级 `scandir`。
