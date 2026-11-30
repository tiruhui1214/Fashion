# HIFIVE — 安装、部署与使用指南

HIFIVE 是 PHP 8.2+、MariaDB 10.4+、HTML/CSS/JavaScript 编写的服装店课程项目，付款支持本地模拟或 Stripe 测试模式，不收真钱。普通顾客直接访问网站，无需安装软件；下面的设置步骤供组员和部署负责人使用。

| 你要做什么 | 阅读位置 |
|---|---|
| 直接使用共同网站 | [线上访问](#online) |
| 在自己的电脑开发 | [本地安装](#local) |
| 配置数据库／AI | [数据库](#database)、[AI](#ai) |
| 上传到 alwaysdata | [部署](#deployment) |
| 更新已有网站 | [安全更新](#updates) |
| 搬迁／备份 | [备份恢复](#backup) |
| 排查错误 | [常见问题](#troubleshooting) |
| 验证功能 | [测试](#testing) |
| 查改动／学习代码 | [CHANGELOG.md](CHANGELOG.md)、[代码讲解](docs/CODE-WALKTHROUGH.md) |

<a id="online"></a>
## 1. 线上访问与小组协作

共同网站：[https://hifive.alwaysdata.net/](https://hifive.alwaysdata.net/)，实际地址以账户所有者在 alwaysdata 的 Web > Sites 设置为准。

- 用户各自注册、登录；私人购物车、地址和订单按账号隔离。
- 网站、数据库、上传图片统一在服务器，电脑关机也可访问。
- 本地源码位置：`C:\xampp\htdocs\Fashion`；本地保存不会自动更新线上。
- 每人使用独立本地数据库开发，功能分支合并到 `testing` 后，由一名负责人部署共同网站。
- GitHub 同步代码，不同步数据库行、忽略的图片、密钥或 `.installed`。
- 已有品牌改为 HIFIVE，不要求数据库同名。已有 `forme` 或云端前缀数据库可继续使用。

<a id="features"></a>
## 2. 功能与重要规则

| 模块 | 功能 |
|---|---|
| Product | 分类、商品、图片及颜色/尺码 variant 管理，搜索、停用、每个 variant 的最低库存提醒 |
| Promotion | 优惠 CRUD/搜索、启用与日期限制、最低消费、结账验证和优惠快照 |
| Customer | 注册登录、个人电话、完整/默认地址、地址选择、后台顾客搜索与订单历史、停用 |
| Shopping cart | 数量、勾选/全选、所选金额、删除确认、仅购买和移除勾选项目 |
| Order | 模拟付款、订单搜索/状态筛选、状态操作记录、取消与库存恢复 |
| Review and Rating | 完成购买后评分评论、编辑、删除、审核隐藏/恢复、公开评论平均分和数量 |

推荐助手有两个独立入口：右下角浮动聊天，以及勾选购物车商品后的互补单品推荐。共享后台还支持首页/分类横幅和品牌/联系设置。

- 商品价格由服务器读取；颜色和尺码必须匹配同一个可用 variant。
- 购物车不预留库存。结账在事务及行锁下重新检查库存、价格和选择；发生变化需重新确认。
- PHP 金额用整数分计算。运费 RM8，折前商品小计达到 RM200 免运费；优惠不折扣运费。
- 一个订单使用一个百分比优惠。优惠码转大写、唯一，时间按马来西亚时间；结束时间精确到保存的时刻。
- 订单保留商品名称、颜色、尺码、图片、价格、送货地址、优惠码和金额快照。
- 相同成功结账请求不会重复创建订单。拒绝模拟付款不创建订单/付款，不扣库存、不清购物车。
- 订单按 Confirmed → Processing → Shipped → Completed 流转。只有 Confirmed/Processing 可以取消，库存只恢复一次。
- 管理员只能删除已取消的示范订单，删除不再次恢复库存。有购买历史的产品/variant 应停用，不物理删除；有订单的顾客不能物理删除。
- 评论要求完成购买，每个顾客每个商品一条；隐藏或顾客删除的评论不计入公开平均分。删除再重建评论不能绕过审核。
- 实际表结构采用 `users.role` 区分管理员/顾客，`cart_items.user_id` 保存购物车归属；一笔订单一条成功模拟付款，并有 `order_status_history`。报告 ERD 应按实际结构绘制。

<a id="local"></a>
## 3. 本地全新安装（已有资料不要走这一步）

1. 安装 [XAMPP](https://www.apachefriends.org/) 和 [VS Code](https://code.visualstudio.com/)，使用 PHP 8.2+、MariaDB 10.4+。XAMPP 的 MySQL 按钮通常运行 MariaDB。
2. 将源码放到 `C:\xampp\htdocs\Fashion`，确认 `index.php` 直接在这个目录，不要多套一层 Fashion。
3. 复制 `config.example.php` 为 `config.local.php`，填写本地数据库设置，使用空的新开发库。已有同名数据库先备份或换新库名。
4. 启动 XAMPP Apache 和 MySQL，不必启动 FileZilla/Mercury/Tomcat。
5. 打开 `http://localhost/Fashion/setup.php`，创建管理员，密码长度 10–72。安装器同时建立表和示例商品/海报，完成后生成 `.installed`。
6. 打开 `http://localhost/Fashion/`，登录后进入 Account → Manage store。另注册一个顾客账号测试购物流程。

不要双击 PHP，也不要用 VS Code Live Server 运行它。不需要 npm 或 Composer。使用云端数据库/API 时需要网络；本地规则推荐可不配置外部 AI。

<a id="database"></a>
## 4. 数据库与私人配置

| 文件 | 作用 | GitHub |
|---|---|---|
| `config.example.php` | 不含真实凭据的数据库模板 | 提交 |
| `config.local.php` | 当前安装的实际数据库连接 | 忽略 |
| `ai.example.php` | 不含真实 key 的 AI 模板 | 提交 |
| `ai.local.php` | 当前安装的实际 AI 设置 | 忽略 |
| `.installed` | 安装锁 | 忽略、部署时保留 |
| `uploads/` 内容 | 后台上传图片 | 通常忽略、单独备份 |

数据库配置示例（仅本地 XAMPP 默认环境）：

```php
<?php
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'hifive',
    'username' => 'root',
    'password' => '',
];
```

线上 Host/数据库名/用户名/密码从 alwaysdata 的 Databases > MySQL 取得，不使用本地 root/空密码。密码不是后台登录密码，也不是 SFTP 密码。

默认 SQL 中的旧数据库名是安装占位符，由 setup 按配置替换；不要仅为品牌改名而改 SQL 或已有数据库。账号改名后以后台显示的新连接资料更新配置。

只共享云端数据库、PHP 仍分别在各人电脑上运行时，数据行共享，但图片和 AI 配置仍不共享，且远程多次查询可能慢。共同测试使用整个线上网站。

<a id="ai"></a>
## 5. AI 配置与浮动聊天

1. 选择兼容 Chat Completions、JSON-object 输出和 `max_completion_tokens` 的 provider/model。
2. 复制 `ai.example.php` 为 `ai.local.php`，保留其他设置并填写：

```php
'enabled' => true,
'endpoint' => '服务商提供的HTTPS Chat Completions地址',
'api_key' => '实际key，仅放服务器',
'model' => '该账户可以调用的模型名称',
'cart_ai_enabled' => true,
'timeout_seconds' => 20,
```

3. 示例中的 `getenv` 支持 `FASHION_AI_KEY` 和 `FASHION_AI_MODEL`；只有实际 local 文件保留对应读取表达式时，环境变量才会生效。
4. 确认 PHP cURL、TLS 证书正常。不要关闭证书验证；按服务商能力设置预算/用量限制。
5. 登录顾客账号，打开右下角 Style assistant，输入颜色、尺码、风格、场合或每件预算，再多轮修改。商品链接不会静默加入购物车。

显示 **AI-assisted** 才表示模型参与；没有配置或服务失败时会明确显示 **Catalogue rules**，不能把规则推荐当作真实模型。规则识别常见中英文偏好，不是通用聊天模型。

候选只取已发布商品及启用、有库存的 variant。服务器执行偏好、排除条件、ID/重复项检查，刷新价格和可用性；无匹配不编造商品。互补角色从分类名称推断，无法识别的分类不乱猜。准备准确的分类、标签、照片及足够搭配商品。

购物车模型推荐可单独关闭；相同选择/商品/模型结果缓存约十分钟。聊天不依赖购物车。模型接收商品资料和有限对话，不接收顾客账号/地址/订单记录，也不能修改库存或价格。用户照片虚拟试衣尚未实现。

浮动面板只出现在顾客页面，管理员/setup 不显示。Enter 发送、Shift+Enter 换行、Escape 关闭、重置清除偏好和对话但不绕过冷却。打开状态按浏览器标签保存，对话保存在 PHP session，退出登录清除；需要 JavaScript。

`index.php?page=assistant_api` 是 JSON 接口。GET 读状态，POST message/reset 要求登录与 CSRF；请求 ID 去重。网络错误保留输入，可用 Refresh chat 获取服务器已完成的结果后再重试。旧 assistant 页面链接会转到首页打开面板。

不要把 key 放入 JS、GitHub、截图或报告。共享网站只需服务器一份配置，访客无需收到 key。接口说明：[Chat Completions](https://developers.openai.com/api/reference/resources/chat)。真实 provider 是否可用必须实际验证，历史 fixture 测试不能证明它。

<a id="deployment"></a>
## 6. alwaysdata 全站部署

入口：[后台](https://admin.alwaysdata.com/)、[FileZilla Client](https://filezilla-project.org/download.php?type=client)。下面按现有 `hifive` 账户举例，实际路径和凭据以后台为准。

### 6.1 已有云端数据库

云端已有商品/用户时先导出备份，然后直接使用现有连接。**不要重新导入旧 SQL，也不要运行 setup。** 如从未迁移数据库，按下一节“备份恢复”先导入一次到空云端库。

### 6.2 上传

1. 后台 Remote access > SSH/SFTP 允许用户连接。FileZilla > File > Site Manager：

   | 字段 | 示例 |
   |---|---|
   | Protocol | SFTP – SSH File Transfer Protocol |
   | Host | `ssh-hifive.alwaysdata.net` |
   | Port | `22` |
   | User / Password | SSH/SFTP 页面对应用户，不是数据库用户 |

2. 创建远程目录 `/home/hifive/www/fashion/`，上传 `index.php`、`setup.php`、`app/`、`assets/`、`database/`、根 `.htaccess`。首次迁移另外私下上传 `uploads/`、两个 local 配置和 `.installed`。
3. 目录应直接包含 `index.php`；确认隐藏文件和 `uploads/.htaccess` 都上传，Failed transfers 为空。不上传 `.git`、私人 SQL/压缩备份或日志。README/CHANGELOG/代码讲解可保留在代码仓库供组员使用。
4. 线上 `config.local.php` 指向云端库，AI 设置在服务器配置。后续上传不要覆盖这些服务器文件或删除新图片。

### 6.3 网站入口与 HTTPS

在 Web > Sites 编辑已有网站，不重复绑定同一地址：

| 字段 | 示例 |
|---|---|
| Addresses | `hifive.alwaysdata.net`（不含 https://） |
| Type | PHP |
| Root directory | `/home/hifive/www/fashion/`；若有固定 home 前缀，只填 `www/fashion/` |
| PHP version | 8.2 或以上支持版本 |

若同目录有默认欢迎页 `index.html`，将它改名。网站根目录是 fashion 时，公开网址不用加 `/fashion/`。

Environment > PHP 可设置账户版本和 php.ini，Web > Sites 可有单站覆盖。确认 `pdo_mysql`、`curl`、`mbstring`、`fileinfo` 可用。默认上传额度若已足够不用降低；需要时设置：

```ini
upload_max_filesize = 5M
post_max_size = 16M
```

单张图片由应用限制为 5 MB，post 限制需容纳整个表单。保留正常目录权限，不设全目录 777。

在网站 SSL 设置启用 Force HTTPS，账户 alwaysdata.net 地址使用平台证书。测试配置和 `.installed` URL 返回拒绝访问。关闭本地 XAMPP 后，从电脑和手机移动数据打开线上网址验证独立运行。

官方说明：[SFTP](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/sftp/)、[网站入口](https://help.alwaysdata.com/en/docs/web-hosting/sites/add-a-site/)、[PHP](https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/)、[HTTPS](https://help.alwaysdata.com/en/docs/web-hosting/sites/ssl-tls/redirect-http-to-https/)、[账号改名](https://help.alwaysdata.com/en/docs/admin-billing/accounts/rename-account/)。免费配额与非营利用途限制以当前平台条款为准。

<a id="updates"></a>
## 7. 更新已有网站

1. 备份数据库、代码和上传图片；先合并组员修改，避免覆盖未提交工作。
2. 上传修改的代码到实际网站根目录，保留线上 `config.local.php`、`ai.local.php`、`.installed` 和 `uploads`。
3. 品牌/设计文字修改不需要数据库 migration。HIFIVE 兼容旧品牌设置；后台 Brand & contact 保存 HIFIVE 可持久化，含旧文字的上传 logo/海报要另换图片。
4. 只有旧数据库需要功能升级时，先核对配置指向哪里，再从部署目录执行：

```powershell
Set-Location 'C:\xampp\htdocs\Fashion'
& 'C:\xampp\php\php.exe' '.\database\migrations\20261120_features.php'
```

该脚本包含 earlier promotion migration，补字段/表并按历史订单金额回填付款，可重复执行。MariaDB DDL 隐式提交，部分失败后修正原因再运行，不要清空数据。云端执行需要使用云端 PHP CLI 和部署目录；本地执行若配置指向云端，也会改云端库。

旧地址的 state 无法可靠推断，手动补全；补充商品 style/occasion 标签和 variant 最低库存。更新后 Ctrl+F5，并完成下方测试。不要为更新而重新安装。

<a id="backup"></a>
## 8. 备份、搬迁与恢复

完整备份有三部分：SQL（全部表结构及数据）、`uploads` 图片、代码与私人配置/安装锁。Git clone 不会恢复后二者。

一次性搬迁：暂停资料修改 → 在源数据库 phpMyAdmin Export 全部表结构和数据 → 复制文件 → 目标新建空库 → Import SQL → 设置目标连接 → 保留 `.installed` → 使用原账号登录。

数据库名不同或云端无建库权限时，在导入用副本中移除指定旧库的 CREATE DATABASE/USE 语句，再导入选中的空目标库，保留原始备份。不要运行 setup 重新创建商店。恢复已有资料且安装锁遗漏时，确认库和配置正确后补回 `.installed`。

一次性复制不是持续同步。迁移完成以共同网站为小组数据源，不反复将本地旧 SQL 覆盖线上。备份含个人资料及密钥，私下保存，不提交公开仓库。

<a id="content"></a>
## 9. 后台内容与图片

- Homepage content：主海报、宣传海报、文字/颜色/排序/显示和手机图。
- Departments & categories：分类卡片图；Category page banners：不可点击的分类页横幅，子分类可继承部门图，Reset 清除覆盖设置。
- Products、Colours, images & stock：商品、variant、每色主图及细节图。
- Brand & contact：品牌名、tagline、联系资料。固定品牌图改为 assets/branding 中的三个 SVG，后台不再展示旧的备用 logo 上传字段。

JPG/PNG/WebP，单张最多 5 MB；拒绝上传 SVG 和可执行文件。建议产品图 3:4、横向海报约 1920×1080、手机图约 900×1200，最终构图要按页面裁切实测。内置 SVG 是占位插画，不是真实服装照片。

主题使用 Cormorant Garamond/Manrope，字体和 OFL 授权保留在 assets/fonts。首屏单张摄影轮播贴边，暗色渐变导航叠加，支持箭头／圆点／键盘和 6 秒自动切换；详见下方动效说明。圆角卡片/表单和装饰动画尊重减少动态效果设置。图片压缩、WOFF2 和批量查询是可评估优化，不代表已实现。

<a id="testing"></a>
## 10. 测试

在项目根目录运行以下规则/fixture 检查，不需要实际模型调用：

```powershell
& 'C:\xampp\php\php.exe' tests/promotions.php
& 'C:\xampp\php\php.exe' tests/features.php
& 'C:\xampp\php\php.exe' tests/recommendation-service.php
& 'C:\xampp\php\php.exe' tests/assistant-service.php
& 'C:\xampp\php\php.exe' tests/schema-readiness.php
& 'C:\xampp\php\php.exe' tests/new-in.php
```

部署验收使用管理员与独立顾客窗口：测试价格/图片共享、正常和无效优惠、勾选结账、拒绝付款、重复提交、库存扣减和取消恢复、订单权限/状态、完成购买后评论及隐藏后的平均分。测试手机号/默认地址、停用账号及 variant、无匹配推荐、AI 失败回退、浮动面板发送/关闭/网络恢复和手机布局。

配置文件 URL 应拒绝访问；测试非法上传、上传限制及新图片跨设备显示。用测试记录，不要对共享库运行重置/破坏性 fixture。历史结果与这次实际执行结果见 [CHANGELOG.md](CHANGELOG.md)，不能代替当前线上验收或真实 API 测试。旧截图可能保留旧品牌。

<a id="troubleshooting"></a>
## 11. 常见问题

| 问题 | 先检查 |
|---|---|
| localhost 无法访问 | Apache、端口、是否通过浏览器 HTTP 打开 |
| 默认 alwaysdata 欢迎页 | Web > Sites 根目录、对应域名和默认 index.html |
| 404 | 实际 URL/地址绑定/包含 index.php 的目录；根目录已是 fashion 时不要再加 /fashion/ |
| FTP 无法连接 SFTP | FileZilla 改 SFTP、22 端口、SSH/SFTP 用户密码 |
| 数据库连接失败 | 当前配置指向本地还是云端；Host/port/database/user/password；账号改名后的连接地址 |
| An administrator already exists / 回到 setup | 已有商店不要重装，核对 `.installed`、配置和升级状态 |
| Database upgrade required | 备份后从正确部署副本运行 migration，不导入 fresh schema |
| 图片缺失／上传失败 | uploads、大小写、目录权限、MIME/尺寸与 PHP 上传限制 |
| 刷新仍显示旧品牌 | 本地代码是否已上传正确目录、SVG 是否更新、数据库品牌设置或自定义 logo 是否仍旧 |
| AI 只有规则推荐 | enabled/key/model/endpoint/cURL/TLS；面板打开不等于模型连接成功 |
| 网站慢 | 测线上响应与资源；区分本地跨网查库、查询数量、图片/字体和主机配额 |
| 登录／删除受限 | 正确数据库、账号 active/role、订单历史/评论购买资格等业务规则 |

查看实际 PHP/Apache/数据库日志，提供错误文字时遮住密码和 key。网页 HTML 下载时间不等于浏览器全部渲染时间。

## 12. 项目范围

没有真实支付/退款处理、邮件找回密码、虚拟试衣或任意拖拽建站功能。课程报告、ERD/UML、组员贡献、测试/UAT 应反映实际实现。代码讲解保留在 [docs/CODE-WALKTHROUGH.md](docs/CODE-WALKTHROUGH.md)，每次修改持续记录在 [CHANGELOG.md](CHANGELOG.md)。


<a id="auto-deploy"></a>
## 13. GitHub testing 自动部署

配置文件 `.github/workflows/deploy-testing.yml` 监听 testing 分支的 push，或在 Actions 手动触发（仍只允许 testing）。本地保存、commit 尚未 push、其他分支的 push、未合并的 pull request 都不会更新网站。

流程：组员提交功能分支 → 合并到 testing → Actions 检查 PHP 和六个规则测试 → SFTP 上传固定应用目录。按同一部署组串行处理，避免两个部署同时覆盖。每个文件先传临时文件再原子替换；不是全站事务，部署失败可能已有部分文件更新，需要修复后重新运行。

### 一次性设置（仓库所有者／有权管理 Actions Secrets 的组员）

1. 在 alwaysdata 的 Remote access > SSH/SFTP 建立部署用户或使用已有有权限的用户，允许密码连接。其可访问路径必须与 ALWAYSDATA_PATH 一致。
2. 仓库 https://github.com/tiruhui1214/Fashion → Settings → Secrets and variables → Actions → New repository secret，逐个添加：

   | Secret 名称 | 值 |
   |---|---|
   | ALWAYSDATA_HOST | ssh-hifive.alwaysdata.net |
   | ALWAYSDATA_USER | SSH/SFTP 用户名，当前通常为 hifive，以后台为准 |
   | ALWAYSDATA_PASSWORD | 该 SSH/SFTP 用户密码，不是 MySQL 或 AI 密码 |
   | ALWAYSDATA_PATH | /home/hifive/www/fashion（以该用户实际可访问路径为准） |
   | ALWAYSDATA_KNOWN_HOSTS | 已核对的 OpenSSH known_hosts 主机公钥行，见下一步 |

3. 用已安装 OpenSSH 的 PowerShell 获取候选公钥及指纹：

   ```powershell
   ssh-keyscan -t ed25519 ssh-hifive.alwaysdata.net 2>$null | Set-Content -Encoding ascii "$env:TEMP\hifive-known-hosts"
   ssh-keygen -lf "$env:TEMP\hifive-known-hosts"
   Get-Content "$env:TEMP\hifive-known-hosts"
   ```

   ssh-keyscan 只是抓取候选公钥，不验证身份。将指纹与之前可信的 FileZilla 连接所显示的同种 ED25519 主机指纹，或平台提供的指纹核对。匹配后，把 Get-Content 输出的完整主机公钥行存入 ALWAYSDATA_KNOWN_HOSTS；不要把 SHA256 指纹字符串或用户私钥当作该值。命令不存在时可使用 Git Bash 的 ssh-keyscan/ssh-keygen。不要关闭主机验证。
4. 提交 workflow、部署脚本及相关项目改动到 testing 并 push。两个 example 配置模板也需要存在于仓库；local 配置不要提交。若没有仓库设置权限，由仓库所有者完成 Secrets。
5. 打开仓库 Actions → Deploy testing to alwaysdata，检查语法/规则步骤和上传步骤都绿色。首次建议大家暂停编辑测试，部署前私人备份当前代码和上传内容。
6. 在 https://hifive.alwaysdata.net/ 检查页面，Ctrl+F5，再验证登录、商品和关键流程。成功日志显示上传文件数和 commit SHA，不等于所有线上业务已验证。

### 会上传什么

仅上传 Git 已跟踪的 app/、assets/、database/ 及根 index.php、setup.php、.htaccess、config.example.php、ai.example.php。不上传 `.github`、`.vscode`、README/CHANGELOG、tests、uploads、真实 local 配置、安装锁和常见日志/备份。提交前仍需确认源码没有误放密钥或私人 SQL。

脚本要求远端已存在 index.php、config.local.php、.installed，防止误指向新目录。不会删除任何远端文件，不会执行 setup 或数据库 migration。删除/改名代码后，旧远端文件需要部署负责人确认后清理；数据库升级仍按第 7 节安排。目录或主机改名后更新对应 Secrets。

若 Actions 红色，网站没有完成本次部署；先看失败步骤。Missing secrets 检查五项 Secrets；SSH/SFTP 问题检查 host/密码/权限/已验证公钥；路径问题检查部署目录及三个必需文件。修复后在 testing 上重新运行。私有仓库 Actions 用量受账户套餐限制，不保证无限免费运行。

保存本地代码本身不会触发部署。只有 push/合并到 testing 才会触发，所以组员仍需提交并推送代码；不需要每人安装 FileZilla 或拿到服务器密码。

参考：[GitHub Secrets](https://docs.github.com/en/actions/how-tos/write-workflows/choose-what-workflows-do/use-secrets)、[alwaysdata SSH/SFTP](https://help.alwaysdata.com/en/docs/web-hosting/remote-access/sftp/)。


## 品牌 Logo 文件

assets/branding/HIFIVE_PrimaryLogo.svg 用于导航、登录/注册和安装页；HIFIVE_BrandLogo.svg 用于页脚与后台；HIFIVE_Favicon.svg 用于浏览器标签。固定资源采用文件修改时间作版本参数，最新素材的覆盖画布白色矩形已移除，保留标志白色细节和渐变。当前后台旧 logo 设置及上传图不会被删除，但不再覆盖固定品牌图。任意 SVG 上传仍不开放，safe_image 仅额外允许这三个固定路径。部署上传三个 SVG、index.php、setup.php、app/bootstrap.php、app/account.php、app/admin.php 和 assets/style.css。浏览器 favicon 可能需要无痕窗口或清缓存查看。三个 SVG 总计约 3 MB，包含内嵌 PNG；可另行优化格式，本次保留原素材。


### 最新透明 Logo（2026-11-27）

BrandLogo/PrimaryLogo 的 SVG 尺寸均为 1000×1000，Favicon 为 512×512。来源文件有全画布白色矩形，项目版仅移除该元素，D:/ 原文件保留。导航/登录按正方形显示，无白底衬板；固定引用仍带文件版本参数。透明背景不代表删除标志本身的白色部分。更新三个 SVG、index.php、app/account.php、setup.php、assets/style.css 后刷新；favicon 需视浏览器缓存重新打开标签页。


## New In 商品队列

入口 index.php?page=newin：顶部 New In 和首页 View all new arrivals 进入独立新品页，普通分类筛选不变。旧的无筛选 catalog&sort=new 链接会跳转；其他 catalogue 筛选/排序仍保留。

前八个已发布商品按创建时间/id 降序组成舞台队列，PREV/NEXT、左右方向键、横向拖动/滑动和点击后排商品可切换；默认每 3 秒自动循环切换，不显示播放控制。鼠标悬停轮播区、键盘聚焦商品区域或切换到其他标签页时暂停，离开后恢复；开启减少动态效果时默认不自动播放。右侧真实颜色/尺码/数量表单沿用 cart_add，服务器复核后进入购物车；售罄或无 variant 禁止购买。不显示虚假评论或先行增加购物车数量。下方网格仍展示全部已发布新品排序商品。

当前使用已有商品主图；图片带背景时仍是矩形素材，不会自动变透明模特。下一批建议先制作三张 1200×1600、3:4 的全身单人透明 PNG/WebP：完整头脚、统一机位/灯光/留白、脚底约在画面 94%、人物高度约 88%，衣服与对应真实商品及颜色一致。通过 Colours, images & stock 更新各色主图，同一张也会出现在商品详情/网格；专用 queue 图片字段尚未新增。先试三张再批量制作。

手机舞台和购买信息上下排列，保留正常纵向滚动；减少动态效果偏好取消切换动画。无 JavaScript 时首个商品可购买，其余可从下方网格进入详情。空目录提供普通空状态。

本次更新文件：index.php、app/home.php、app/seed.php、app/new-in.php、app/new-in-data.php、assets/new-in.css、assets/new-in.js；测试 tests/new-in.php。没有数据库 migration，不执行 setup。测试命令：`php tests/new-in.php`。上传到现有站点，保留配置/安装锁/uploads；或提交到 testing 由已启用的 Actions 部署。


### 登录入口与新品鼠标效果

默认 Customer Login；Admin login 按钮进入独立管理员登录页（index.php?page=adminlogin）。服务器按入口验证账号角色，管理员成功登录进入后台。访客可继续浏览商品；注册只创建顾客，姓名、唯一邮箱及两次相同的 8–72 位密码为必填。不新增邮箱验证或邮件服务。

New In 每 3 秒循环；鼠标进入左侧轮播区域暂停，移出恢复。键盘操作、后台标签页及减少动态效果仍受到保护。桌面模特区使用16px 无文字酒红细圆环，按钮保留普通光标，手机不启用。


### Account 与顾客评论

Account 默认 Overview，提供个人资料、最近订单和默认地址；左侧导航进入 My details、Saved addresses、My reviews。手机导航横向滚动。新增／编辑地址按需打开。

顾客通过 My reviews 的 Ready to review 或 Completed 订单中的链接进入商品评论区，提交文字和 1–5 星，可编辑或删除自己的评论。每个顾客每件商品保留一条评论。仅已完成购买可提交；管理员可隐藏／恢复，顾客编辑不会解除隐藏，隐藏或已删除评论不计入公开平均分。


### 推荐偏好与无匹配

更换部门，或明确提出“部门＋款式”（如 kids clay shirt）会开始新的穿搭需求，清除旧颜色／尺码／风格／场合／排除条件，保留预算，再应用这次明确的条件。只说 change budget 或 sage 等会继续修改当前需求。支持 Clay、Sage、Sand、Ink 和常用颜色，以及上衣、下装、裙装、外套、套装等类型。

无匹配时不编造商品或偷偷放宽条件，会提示当前库存可用颜色；可回复新颜色，或 any style、any occasion、any size、any color、no budget limit、start over 清除条件。AI 排序为空不等于连接失败，模型选择仍经过真实商品／库存／偏好验证。


### 登录、收藏与聊天显示

顾客登录后进入主页，管理员仍进入后台。点击收藏以异步 POST 保存，服务器确认后更新爱心及提示，不刷新页面；未启用 JavaScript 时保留原表单提交。未登录及登录／注册页面不显示 Style Assistant，登录后的商店页面才显示。New In PREV／NEXT 直接置于米色舞台，文字后方局部渐变衬底，不显示独立控制条。


## 首页 Editorial 排版与图片管理（2026-11-30）

保留 HIFIVE 字体（Cormorant Garamond / Manrope）和原色系，参考 DESIGN.md 调整为单图轮播 Hero、留白、直角摄影、品牌故事与专题展示。没有复制 Advene 商标、媒体评价或获奖声明。

后台 **Homepage content**：
- 按 display order 排序的前两个已发布 Hero 组成单图轮播，每次显示一张；第一张原图保留。第二张若仍为内置示意图，显示初始摄影素材；在对应 Hero 的 Edit 上传照片即可替换。第三张以后的 Hero 展示在下方 lookbook，不删除原记录。只发布一张 Hero 时会铺满首屏，取消发布不会被默认内容重新补回。
- Hero / Campaign 仍可编辑桌面图、手机图、标题、说明、颜色、按钮和链接。Hero 桌面图建议 1920×1080，手机图约 900×1200；Campaign 建议 1920×1080。
- **Editorial sections** 可分别编辑 Introduction、Brand story 的文案和显示开关；品牌故事可上传桌面／手机图片及图片描述。不上传则保留当前图片。
- 部门三张图片仍在 **Departments & categories** 修改；男装／童装和 Campaign 的内置示意图提供初始摄影默认值，自定义上传图片始终优先。新品和精选区继续来自真实商品，商品图及收藏行为不变。
- 每张上传上限 5 MB，仅 JPG / PNG / WebP；每个专题独立保存，沿用 CSRF 和管理员权限。

本次使用现有 banners / settings 表，无需执行数据库迁移。初始图片随 assets 部署，浏览页面时不需要连接 Unsplash；替换图片后存入服务器 uploads。不会自动改写已有数据库配置或订单数据。

初始摄影来源（2026-11-30 获取，按 [Unsplash License](https://unsplash.com/license) 使用；这些是氛围参考图，并非真实在售商品照片）：
- `assets/home-hero-right.jpg`：[原始图片](https://images.unsplash.com/photo-1539109136881-3be0616acf4b)
- `assets/home-story.jpg`：[原始图片](https://images.unsplash.com/photo-1441986300917-64674bd600d8)
- `assets/home-feature.jpg`：[原始图片](https://images.unsplash.com/photo-1490481651871-ab68de25d43d)

- `assets/home-men.jpg`：[原始图片](https://images.unsplash.com/photo-1617137968427-85924c800a22)
- `assets/home-kids.jpg`：[Sourav Ahmmad / Unsplash](https://unsplash.com/photos/boy-standing-holding-his-pocket-during-daytime-fwJMG9zm3dI)
- `assets/home-campaign.jpg`：[原始图片](https://images.unsplash.com/photo-1483985988355-763728e1935b)

截图中的衣架照片＋Good things, on repeat. 左图右文专题区已移除；下方同名精选商品列表保留。旧专题设置及素材保留作兼容，不再展示该区块或后台编辑入口。

每张 Hero 显示自己的标题和购物文字链接；标题以单词依次显现。说明段落仍保留在后台数据中，首屏不展示，以维持简约排版。

首页导航使用无边界的暗色渐变和 `assets/branding/HIFIVE_PrimaryLogoWhite.svg`；接近 Hero 底部时以 0.7 秒过渡至浅色实底和原 Logo，往上滚动恢复渐变。白色 Logo 来自用户提供文件，仅移除整块黑色背景；其他页面继续使用原 Logo。


## 页面动效与响应式布局（2026-11-30）

- Hero 每 6 秒淡入淡出切换，图片轻微推近，标题单词依次显现；箭头、圆点及左右方向键可切换。鼠标悬停、键盘焦点在轮播内、离开视口或切换浏览器标签页时暂停。只有一张时不显示控制；没有图片时保留普通浏览入口。
- 商品网格：桌面一行 4 张、平板（641–1100px）3 张，间隔 24px；手机（640px 以下）2 张，间隔 12px。卡片进入视口时依次显现，每张错开 0.05 秒，普通滚动不重复播放。
- 前后台保留正常服务器导航。支持的浏览器使用原生跨文档 View Transitions，新画面叠加在保持可见的旧画面上；其他浏览器保留普通导航，不强制隐藏内容。表单仍按原方法提交，锚点、外链、下载和新标签页不拦截；返回页面恢复可见状态。动效不会消除服务器或网络等待时间。
- 手机导航及现有 FAQ／详情展开区域使用折叠动效；没有新增 FAQ 内容。确认弹窗采用原文案、Cancel／Confirm 按钮，支持 Escape、键盘焦点约束，确认后仅提交原表单一次。
- 弹窗与聊天助手从 scale 0.95、opacity 0 进入正常状态；成功／错误浮动通知从上方滑入。减少动态效果设置会停用装饰动画与 Hero 自动播放，手动浏览仍可用。
- 新增资源 `assets/motion.css`、`assets/motion.js`、`assets/home-hero.js`；部署时须与更新后的 `index.php`、`app/home.php`、`app/admin-homepage.php`、`assets/app.js` 一起上传。无需安装 React、npm 依赖或执行数据库迁移。使用现有自动部署则随代码提交上传。


## 购物车 Drawer 与筛选面板（2026-11-30）

- 已登录顾客点击购物袋／Return to bag，会从右侧打开购物车；商品详情和 New In 的 Add to bag 成功后也打开 drawer，不刷新商品页面。结账仍是独立页面。未登录顾客会进入登录页。
- Drawer 支持勾选／全选、数量 Update、确认移除、选中小计／运费／总额和结账。未勾选商品保留；缺货或停用商品需调整或取消勾选后结账。表单和库存检查仍使用原有服务器逻辑、CSRF 与用户归属验证。
- Complete your selected outfit 按需加载原有购物车互补推荐，不会每次打开购物袋就请求 AI。请求期间显示状态并阻止重复提交，关闭／Escape 可返回原页面。登录过期会重新进入登录页。
- 商品列表顶部提供商品数量、Sort 和 Filters；桌面及手机使用侧边筛选面板，Apply filters 执行原 GET 查询，Clear all 清除筛选；已选条件可单独移除。排序保留当前筛选。
- 无 JavaScript 时保留普通购物车页和内联筛选表单。直接访问旧购物车链接仍可使用；标准界面的购物袋链接优先打开 drawer。
- 本轮移除了主内容每次加载从透明淡入、以及降级导航先隐藏旧内容的逻辑，避免整页闪白；动效不改变服务器响应速度。
- 部署新增 `app/cart-drawer.php`、`app/cart-drawer-content.php`、`assets/drawers.js`、`assets/drawers.css`，同时更新 index.php、actions.php、feature-actions.php、catalog.php 和 motion 文件；不需要数据库迁移。光标本轮只查阅 React Bits 参考，未更改。


## 细圆环、运费滚动与 Wishlist（2026-11-30）

- 商店桌面端使用 16px 细圆环，悬停链接轻微扩大至 24px，无文字、发光或拖尾；输入区域、弹窗、手机及减少动态效果设置保留原生光标。New In 使用原有局部圆环，避免叠加。后台不启用自定义光标。
- 首页免运费词条以约 28px／秒无缝循环，重复同一真实运费规则，不新增促销内容；悬停、聚焦及隐藏标签页时暂停，减少动态效果时显示静态词条。桌面保留 Delivery & returns 链接与关闭按钮。
- Wishlist 保留独立页面。已收藏商品首次渲染即显示酒红实心爱心／aria-pressed=true；保存状态按用户批量读取一次，不逐卡片查询。页面内点击移除后不刷新，卡片、数量、空状态和键盘焦点同步更新；服务器失败时保留卡片。
- 新增 assets/store-polish.css 和 assets/store-polish.js，随更新后的 index.php、app/bootstrap.php、app/shop.php、assets/app.js 一起部署。没有数据库迁移。登录排版仍仅提供方案；商品详情的后续改版见下节。


## 商品详情与导航入口（2026-11-30）

- 顶部 Shop all 进入 The Collection 全部商品列表；Women／Men／Kids／New In 入口继续保留。New In 页移除截图所示大标题介绍区，只保留语义标题，商品队列与下方列表不变。
- 商品卡片 THE HIFIVE EDIT 标签来自 products.featured；后台 Products → Show in homepage featured edit 勾选后显示。它不是自动新品或销量标记，标签本轮没有删除或改规则。
- 商品详情使用铺满画框的摄影展示及细分隔线：桌面图片／选购信息约 60%／40%，800px 及以下上下排列。顺序为名称、价格与真实公开评分、颜色、尺码按钮／指南、数量、加入购物车、收藏；描述、材质护理、配送退货在下方折叠。
- 尺码按钮对应真实 variant_id，颜色变化时更新可用尺码、库存上限、图片和缩略图；售罄尺寸禁用。切换颜色时优先保留可用的同一尺码，否则选首个有货尺码。没有 JavaScript 时使用原生颜色／尺码下拉框，服务器库存检查和购物车提交不变。
- Toast 位置依据当前可见导航底部加 12px 计算，包含公告关闭、滚动、窗口变化、展开的手机菜单和后台顶部；入场移动 8px，不覆盖导航。
- 部署时新增 app/product-detail.php、assets/product-detail.css、assets/product-detail.js，并更新 index.php、app/catalog.php、app/new-in.php、app/product-reviews.php、assets/app.js、assets/motion.js/css。无需数据库迁移；登录页面未改动。


## 图片细节、通知计时与 New In 精简（2026-11-30）

- 商品详情主图使用 cover 填满展示区，移除内嵌留白／米色展示台；保留缩略图，左右箭头和方向键在当前颜色的照片中循环，只有一张时隐藏箭头。图片源本身已有的背景仍属于原图内容。
- 桌面鼠标悬停提供约 2.25 倍局部圆形放大，按图片实际缩放与裁切位置计算细节；移出、滚动、换图或离开窗口时收起。手机保留箭头／缩略图，不显示悬停镜。
- 浮动通知统一成功 4 秒、一般信息 5 秒、错误 8 秒后消失；鼠标悬停、键盘聚焦或标签页隐藏时暂停，离开后按剩余时间继续。页面内的表单验证和普通提示不自动移除。
- New In 右侧仅保留商品名、价格、颜色、尺码按钮／指南、数量、库存、加入购物车及 Full details；移除介绍、装饰编号和配送重复说明。按钮仍对应真实 variant_id，无 JS 时保留下拉框。
- 需要同步部署 app/product-detail.php、assets/product-detail.js/css、app/new-in.php、assets/new-in.js/css、assets/motion.js、assets/app.js、assets/drawers.js。没有数据库迁移。Information 与隐私页面本轮只提供建议，未新增页面或承诺未实现的服务。


## Information、隐私与通知淡出（2026-12-01）

- Our story、Delivery & returns、Size guide、Contact & FAQ、Order help、Garment care 使用统一页头、桌面侧栏和手机目录。原 about 及 help&topic=delivery/size/contact/privacy 链接继续有效。
- 新增 help&topic=order-help/care/terms/cookies；页脚提供对应帮助入口，并将 Privacy Policy、Terms of Use、Cookies & storage 分开。
- 内容按当前学术项目实际实现编写：演示付款及配送／退换、现有订单状态、取消仅恢复库存、评论资格、账户／地址／订单数据、AI 发送内容、会话与聊天窗口存储。没有添加未实现的真实退款、快递追踪、自动资料删除或邮件表单。
- 联系方式读取后台 contact_email/contact_phone；演示邮箱不生成可点击邮件操作。运营前需由维护者填写可用联系方式、核实实际 AI 服务商及其保存规则，并用真实产品测量替换演示尺码信息。男装／童装未核实尺寸不会编造数值。
- 浮动通知到期后以180ms淡出再删除；保持成功4秒、信息5秒、错误8秒和悬停／焦点／隐藏标签页暂停；减少动态效果时直接移除。行内表单错误保持显示。
- 部署新增 app/information.php 和 assets/information.css，同时更新 app/account.php、index.php、assets/motion.js/css。无需数据库迁移，付款及导航模式本轮未改变。


## Stripe 测试付款设置（2026-12-01）

本节是新版付款说明。未创建 `payment.local.php` 或 `enabled=false` 时仍使用原本的本地模拟付款。Stripe sandbox **不收真钱**，不支持 live key，也尚未实现退款流程。不要在测试页面输入真实卡资料。

### 1. 上传代码并备份数据库

将本次代码正常提交、部署到服务器。自动部署会上传公开示例、Webhook、应用及迁移脚本，但**不会运行 SQL，也不会上传任何 `.local.php`**。先导出数据库备份；确认当前功能数据库版本已安装。不要再次运行旧 features migration 来处理 Stripe 付款，它会回填历史模拟付款。

### 2. 单独升级付款表

在目标网站所在主机执行一次，可重复执行。执行位置和 `config.local.php` 决定修改哪个数据库；本地配置指向云端时也会修改云端。

本地 PowerShell：
```powershell
cd C:\xampp\htdocs\Fashion
& C:\xampp\php\php.exe database/migrations/20261201_payments.php
```

alwaysdata SSH / Web terminal：
```sh
cd /home/hifive/www/fashion
php database/migrations/20261201_payments.php
```

出现 `Payment schema upgrade complete.` 才继续。新增订单付款字段、购物车购买快照、Webhook 事件记录；保留已有订单。新安装使用新版 `database/schema.sql` 已包含这些结构。

### 3. 配置 Stripe Sandbox Webhook

在 [Stripe Dashboard](https://dashboard.stripe.com/) 切换到你创建 key 的同一个 Sandbox / 测试环境，打开 Developers / Workbench 的 Webhooks，创建事件目的地：

```text
https://hifive.alwaysdata.net/stripe-webhook.php
```

如果域名或子目录不同，改成实际网址。选择这些事件：

- checkout.session.completed
- checkout.session.expired
- checkout.session.async_payment_succeeded
- checkout.session.async_payment_failed

保存后取得该目的地的 Signing secret（`whsec_...`）。它和 API secret key 不同。网址必须是公开 HTTPS；localhost 需要 [Stripe CLI 转发](https://docs.stripe.com/stripe-cli)，CLI 产生的签名密钥也与云端 Webhook 不同。

### 4. 在每个运行环境创建私有配置

在项目根目录复制 `payment.example.php` 为 `payment.local.php`。本地和服务器各自配置，FileZilla 只在首次配置或私有值变化时手动上传。不要提交密钥到 GitHub，也不要贴在聊天里。

```php
<?php
return [
    'enabled' => true,
    'api_key' => '填入同一 Sandbox 的 rk_test_ 或 sk_test_ 密钥',
    'webhook_secret' => '填入该目的地的 whsec_ 签名密钥',
    'public_url' => 'https://hifive.alwaysdata.net',
];
```

用真实测试值替换说明文字。`public_url` 只填站点根地址，不加 `index.php`；本地示例 `http://localhost/Fashion`。推荐限制权限的 `rk_test_`，允许 Checkout Sessions 读取和写入（创建、查询、过期）；已有 `sk_test_` 也可。只有 `pk_test_` 不能完成服务端支付。服务器 PHP 需要 `curl`、`pdo_mysql` 及可用 CA 证书。可以保留 example 的 `getenv('STRIPE_TEST_KEY')` 写法，再在主机配置对应环境变量；括号里是环境变量名称，不是密钥本身。

### 5. 配置库存预留清理任务

alwaysdata Scheduled tasks 每 5 分钟运行一次（PHP CLI，使用网站相同数据库和私有配置）：

```sh
php /home/hifive/www/fashion/app/tasks/reconcile-payments.php
```

任务最多处理 50 笔到期或尚未附加 Session 的待付款订单，并防止同目录重复任务重叠。预留约 31 分钟；任务会向 Stripe 查询、必要时关闭未付款 Session，确认无法付款后才释放库存。网络失败时保留预留并在下一轮重试；若持续 unresolved，需要管理员查看该订单和 Stripe 日志，不能直接手改库存。创建结果不明时付款记录显示 Creating / Recovering；即使后续密钥失效也不会释放可能仍可付款的库存。超过恢复时限后停止重新创建 Session，需在 Stripe 按订单 metadata 查找原 Session 并重送其完成或过期事件。没有定时任务时，管理员也可在订单详情刷新或关闭未付款 checkout。

### 6. 验收完整流程

1. 用独立顾客账号选择部分购物车商品，核对优惠、送货和总额，再进入 Stripe 页面。
2. 使用 [Stripe 官方测试卡](https://docs.stripe.com/testing)：`4242 4242 4242 4242`、未来有效期、任意 3 位 CVC。验证成功后 Webhook 返回 2xx，订单从 PendingPayment → Confirmed / Paid，库存只扣一次，只移除已购买的勾选项目。
3. 用测试拒付卡 `4000 0000 0000 0002`。拒付时仍允许在当前 Session 重试，不能当成订单付款成功；退出后打开 My orders 继续或取消未付款 checkout。
4. 测试取消、过期、重复刷新、重复发送同一事件、顾客不能查看他人订单。取消和过期只恢复一次库存，购物车保留。
5. 付款后即使关闭浏览器，Webhook 仍应完成确认。返回参数不代表已付款；支付页面轮询本地结果，也可点击 Refresh payment status 主动向 Stripe 查询。

Stripe Checkout 采用卡付款，显示合并后的订单总额。此版本不收集真实款项、不发送真实物流、不提供 Stripe 退款。已付款 Stripe 订单保留记录并可进入 Processing / Shipped / Completed；旧模拟订单的直接取消和删除不会用于 Stripe。待付款期间暂锁该顾客的购物车编辑，避免结账商品被改动；地址和订单已保存快照。

### 7. 尚未配置或出现问题

- 配置关闭：仍显示本地模拟付款，这不是 Stripe 已启用。
- 数据库未升级：Stripe 结账按钮不可用；先完成迁移。
- 返回后仍 PendingPayment：检查同一 Sandbox、签名密钥、Webhook delivery 和服务器出站网络；先 Refresh payment status，避免重复建单。
- 服务器结果不明：预留不会直接释放，以免已付款后超卖。修复配置/网络并运行清理任务。
- 要关闭 Stripe：先处理所有待付款订单，保留私有配置用于核对，不要先删 key 或清空订单/事件表。

本次自动测试使用假 API 和隔离的内存数据库，不连接真实 Stripe 或生产数据库；配置后必须完成上面的 Sandbox 验收才能确认该部署可用。
