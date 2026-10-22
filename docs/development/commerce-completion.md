# TechNovaWellness 开发交接

## 范围与结果

本分支以 REV `d785473` 为基线，保留地址簿、验证码和管理员订单功能。原 REV 工作区及其暂存文档删除没有改变。所有业务仍使用 CakePHP MVC/ORM、PHP、MySQL 事务和服务端模板。

- 正常环境不能使用验证码绕过；测试令牌只在 PHPUnit CLI 和严格布尔开关下生效。
- 购物车使用 `CartQuoteService` 读取服务端价格与可售库存，`Money` 以整数分计算。添加必须正整数；更新零删除；不静默删除下架商品。
- 付款前 `/checkout/review` 展示商品、数量、地址、免费配送及 AUD 总价。确认后价格/地址变化要求重新确认。
- 新会话仅使用 Stripe Test Mode 卡支付；免运费。不包含真实收款、退款、发货和物流。
- 客户 `/orders` 与管理员 `/admin/orders` 使用同一订单快照组件。客户归属限制在数据库查询内，其他人的订单返回 404。
- `/admin/checkouts` 显示待确认及需处理结账；不提供修改付款状态或退款按钮。

## 测试环境

应用运行最低 PHP 8.2；当前锁定的 PHPUnit 13.3.0 要求 PHP 8.4.1+，因此完整本地开发和测试安装使用 PHP 8.4.1+、项目锁定的 Composer 依赖、MariaDB 和 mysql/mysqladmin CLI。当前测试启动脚本针对 macOS 的 `/private/tmp`；其他平台需同时调整公开测试配置、测试工作进程和迁移测试中的临时 socket，不能改为现有开发数据库。

```bash
composer install --no-scripts
bin/test-commerce --do-not-record-test-run-history
php vendor/bin/phpcs --standard=phpcs.xml
```

PHPUnit 13 使用 `--do-not-record-test-run-history`；较旧的、锁文件允许的 PHPUnit 可不传该参数。测试 runner 仅创建并连接 `/private/tmp/technova-commerce-mysql/mysql.sock`，不监听 TCP。测试库为 `technova_commerce_test`；迁移测试另用 `technova_commerce_migration_test`，全部为虚构数据。

`tests/bootstrap.php` 只允许 PHPUnit CLI，并选择 `config/app_test.php`。此配置不加载 `.env` 或 `config/app_local.php`；数据库 URL 强制为空、缓存和日志使用内存、邮件使用 DebugTransport。测试通过模拟 Google/Stripe HTTP 响应验证业务，不需要私钥。

独立迁移测试：

```bash
bin/test-commerce --bootstrap tests/Support/migration_bootstrap.php tests/TestCase/Service/CommerceMigrationTest.php
```

注意：fixture 和迁移测试会重建/清理这些专用测试库，禁止将其配置指向其他数据库。`bin/test-commerce` 拒绝复用未带本测试标记的目录。

## 库存、支付与失败恢复

库存分为实际库存 `stock_quantity` 和预留量 `reserved_quantity`；可售量为两者之差。预留增加预留量，付款落库同时扣减实际库存和预留量，取消/过期只释放预留。

- 同客户创建通过客户行锁串行化；`active_customer_id` 唯一索引提供额外保证。
- 商品按 ID 排序锁定，报价直接读取锁定行，避免 REPEATABLE READ 使用旧价格；整单预留处于短事务。外部 HTTP 不在持锁事务中进行。
- 持久化 `request_key` 和原始创建参数；每次重试使用同一幂等键、相同参数（[Stripe 幂等请求说明](https://docs.stripe.com/api/idempotent_requests)）。会话期限设置为 35 分钟，给首次短暂重试保留 5 分钟余量，界面表示约 30 分钟。
- `creation_attempts` 在 HTTP 前持久化。只有首次请求明确拒绝且仍未绑定会话时可以立即释放；存在早先不确定请求或并发请求时保留预留。
- 超过安全的幂等键重试时间窗，不再重新 POST 创建，进入人工核对；不能冒险创建第二笔付款。
- 已验证的 Stripe ID 先独立绑定；订单、明细、库存转换及结账完成在同一事务提交。支付确认必须匹配本地客户、Session、请求标识、测试模式、AUD 和总额。
- Webhook 与返回页共用确认服务。重复、乱序或并发确认只生成一单。付款后商品改名、调价或下架不改变订单。
- 保存失败时事务回滚、保留预留，进入需处理状态；Webhook 返回可重试错误。不能把“未保存订单”解释成“未付款”。
- 取消为带 CSRF 的 POST，先确认 Stripe Session 已失效。访问取消页面本身不释放库存。
- 购物车行版本使支付期间的新选择保持不变；清理在订单提交后执行，同一付款只清理一次。付款后关闭浏览器，下次访问购物车也会处理已完成订单。

状态：`creating/open/processing/fulfilled/expired/failed/review`。预留状态：`none/held/consumed/released`。异常原因存储为可读代码，不向用户显示原始数据库或支付异常。

## 对账命令与运行环境配置

```bash
bin/cake checkout_reconcile
```

在已获准的 DEV/REV/UAT 环境，由维护者配置每分钟执行。这里没有创建任何系统定时任务或部署。命令核对创建中、确认中、过期和需处理记录；未决结果保留库存，已支付补齐订单，确认过期后释放。输出仅为结账编号和处理结果，不输出密钥或完整客户资料。

Stripe Webhook 接收：`checkout.session.completed`、`checkout.session.async_payment_succeeded`（兼容已有会话）、`checkout.session.expired`。新会话只允许卡支付。Webhook 签名必须有效；仅 `/stripe/webhook` 保留精确的 CSRF 豁免。

如创建响应丢失且已经超过幂等键安全重试窗口，维护者须在 Stripe 测试后台按本地请求标识核对；不能通过数据库手动释放库存或重新收费来绕过核对。

## 迁移与推广

新增两份迁移：交易快照/库存预留字段，以及持久化创建次数。迁移只从历史 checkout 快照恢复商品名称；没有历史名称的订单显示 Legacy Product #，不使用当前商品名称冒充。

切换前暂停新结账，运行对账关闭未付旧会话、补齐已付旧订单。未完成的旧结账会阻止新版创建。既有客户地址和购买快照保留。

回滚前必须处理所有未决支付与预留。存在 held 预留、没有 Stripe ID 的记录或未完成状态时，回滚被拒绝，恢复字段不应被提前删除。Sessionless 已终止记录需由维护者先按保留要求归档；不会自动删除。

本地开发没有合并、推送或部署。功能审查后进入 DEV；DEV→REV 和 REV→main 分别需要明确批准，main 对应 UAT。

## 验收范围与限制

自动测试覆盖整数金额、恶意输入、权限隔离、订单快照、真实独立数据库连接并发、事务回滚、会话恢复、重复回调、购物车清理和迁移生命周期。

仍需在单独获准并正确配置的 Stripe 测试环境执行人工端到端验收：正常卡付款、验证挑战、拒付、取消、35 分钟过期、Webhook 重送、关闭浏览器后查单、双客户争抢最后一件和双方页面核对。自动模拟测试不能代替这一验收。本次不读取项目私密配置、不触碰现有数据库或远程环境。

## 字段规则与六项验收映射

后端限制：姓名各 100 字符；地址行各 255；城市/州各 100；邮编 30；地址标签 50；邮箱 255。联系表单姓名 120、主题 180、正文 5000。电话最多 30 字符、包含 7–15 位数字，只接受普通空格和允许的电话标点，拒绝 CR/LF/Tab 及其他控制字符。字符串字段拒绝数组输入。邮箱去首尾空格、转小写；普通重复检查与唯一索引冲突使用相同的注册提示。

| 需求 | 实现与自动验收证据 | 仍需环境验收 |
|---|---|---|
| 1 验证码 | `RecaptchaServiceTest`、表单失败路径，严格测试开关与令牌 | 配置 Google 测试站点后验证页面交互 |
| 2 购物车 | `CartServiceTest`、`CartQuoteServiceTest`、`CartInputValidationTest`，版本清理、数量与库存边界 | 浏览器操作及提示展示 |
| 3 结账支付 | `CheckoutFlowTest`、`CheckoutLifecycleTest`、`CommerceConcurrencyTest`，服务端报价、预留与并发 | Stripe 正常付款、挑战、拒付及过期 |
| 4 订单保存 | `PaymentRecoveryTest`、`CheckoutBoundaryTest`、`OrderFulfillmentServiceTest`，事务失败恢复、重复及并发确认 | Stripe Webhook 重送与关闭浏览器后的对账 |
| 5 双方订单 | `CustomerOrdersControllerTest`、`AdminCheckoutsControllerTest`，归属隔离与快照 | 客户与管理员实际页面核对 |
| 6 基本表单 | `FormInputSafetyTest`、`FormPhoneValidationTest`、`FormRecoveryInputTest` | 由团队核对英文错误提示 |

表中测试证据来自虚构数据及模拟支付，人工验收未标为完成。自动迁移测试另覆盖空库、旧结构快照回填、索引及受保护的回滚。
