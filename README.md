# (not final) HIFIVE — 安装、部署与使用指南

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

浮动面板只出现在顾客页面，管理员/setup 不显示。Enter 发送、Shift+Enter 换行、Escape 关闭、重置清除偏好和对话但不绕过冷却。打开状态按浏览器标签保存，对话在启用历史表后按顾客账号保存在数据库，退出登录只清除当前会话，重新登录可读取历史；未启用历史表时退回PHP session。需要JavaScript。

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


## Checkout、账户与品牌页面（2026-12-01）

- Checkout 使用联系资料、送货地址、付款三个分区；右侧集中列出购买商品、优惠与金额。手机改为上下排列。优惠码默认收起，输入无效优惠时展开并提示。付款流程、CSRF、价格签名、勾选购买规则与库存处理保持原有实现。
- 顾客订单详情按实际状态显示标题：Confirmed 是确认订单，PendingPayment 是等待付款，不再把尚未配送的订单写成正在运送。Stripe 订单仍禁止旧的直接取消／删除逻辑；已完成订单保留评论入口。
- 登录／注册／管理员登录共用 `app/auth.php`，保留左侧图片和右侧简洁表单。手机表单在前、图片在后。图片继续使用 `assets/hero-sage.svg`，如需替换可修改此模板的图片路径。管理员仍是独立入口，客户登录后仍回首页。
- Our Story 使用 `app/story.php`，独立呈现品牌图片、短文和理念，不包含帮助侧栏。帮助目录保留配送、尺码、联系、订单、护理和政策页面；页脚分为 About HIFIVE、Customer Care、Your HIFIVE，法律链接单独保留。
- 排版样式集中在 `assets/commerce.css`。部署须包含新增模板、CSS，以及更新的 index.php、account.php、information.php、shop.php、shop-checkout.php；自动部署会处理已提交的 app/assets 文件。本轮不需要数据库迁移。

### 后续 Google 登录

Google 账号登录可以通过 Google Identity Services / OpenID Connect 接入 PHP 网站。本轮仅调整登录布局，没有启用 Google 登录、创建虚假按钮或读取 Gmail 邮件。

真正接入时需要 Google Cloud 项目、OAuth 网页客户端 Client ID 和私有 Client Secret、授权域名、同意页面与准确匹配的回调网址。本地与线上分别配置回调。后端需验证身份令牌，并保存 Google 的稳定用户标识；已有邮箱账户需安全确认后再关联，不能仅凭输入相同邮箱自动合并，也不能授予管理员权限。届时另行提供配置示例和数据库升级。

若目标是通过 Gmail 发送验证码／订单邮件，这是邮件发送功能，需另配发信服务和投递流程，不等于 Google 账号登录。当前页面没有提供尚未实现的找回密码或邮件确认按钮。


## 需求与页面检查（2026-12-01）

本节对照本次提供的 22 条 FR、6 条 NFR。检查依据为本地当前源码、隔离数据下的浏览器页面和既有自动测试；不是线上数据库、真实 AI 调用、实际双用户抢最后库存或所有后台写操作的验收证明。标为“已实现”表示存在相应代码和界面；未配置的服务、缺失的云端表或尚未部署的文件仍可能影响线上使用。

### 导航是否应出现在每个页面

| 页面范围 | 当前导航 | 判断 |
|---|---|---|
| 首页、Shop all／分类、商品详情、New In、Our Story | 完整店铺导航、Logo、搜索／收藏／账户／购物车 | 一致；桌面导航 sticky，手机收进菜单 |
| Login、Register、Admin login | 完整店铺导航 | 已有；管理员登录页不等于后台管理页 |
| Account 各标签、Wishlist、Orders、订单详情、Payment、Help／政策、店铺404 | 完整店铺导航 | 已有；弹窗打开时由遮罩阻止背景导航点击是正常行为 |
| Checkout | Logo＋Return to bag | 刻意简化以集中付款，不是漏掉导航；如要改为全导航可另统一，但当前建议保留 |
| Admin 的12个管理区 | 管理侧栏、View store 和 Log out | 使用管理导航，不重复顾客购物导航 |
| setup.php | 安装页面自身布局 | 安装工具不属于正常购物页面 |
| Stripe hosted Checkout | Stripe 的付款界面 | 外部托管页面，不由本站通用导航控制 |

免费配送滚动词条只在首页展示，不是全站缺失。它与主导航是不同组件。完整导航的分类链接保持一致；搜索图标打开商品搜索弹窗并聚焦输入；无 JavaScript 时进入独立搜索页。

### 功能需求逐项对照

| ID | 结果 | 代码证据／剩余事项 |
|---|---|---|
| FR-P01 | 已实现 | admin.php 产品表单、admin-inventory.php 变体／图片；产品、颜色、尺码和图片分别维护 |
| FR-P02 | 已实现 | variants 独立 stock；product-detail.php／js、new-in.php／js 按实际变体显示库存 |
| FR-P03 | 已实现 | admin.php 查询 active 变体 stock <= minimum_stock_level；后台首页低库存表 |
| FR-P04 | 已实现 | admin-feature-actions.php 阻止删除有订单历史的产品，可取消 Publish product 停用 |
| FR-P05 | 已实现，线上待验收 | inventory-restock.php 锁定最新库存、事务累加、request_id 去重、100000上限；编辑变体 UPDATE 不含 stock。线上须已有 inventory_restocks 表（database/migrations/20261129_inventory_restocks.sql）；尚未实际执行补货重复提交／并发验收 |
| FR-PM01 | 已实现 | admin-promotions.php／admin-promotions-actions.php 维护代码、折扣、有效期、门槛 |
| FR-PM02 | 已实现 | 优惠码分别提示不存在、停用、未开始、已过期或未达最低消费；错误绑定优惠码字段 |
| FR-PM03 | 已实现 | 优惠 active 可关闭；orders 保存 promo_code_used／discount_amount 快照 |
| FR-C01 | 已实现 | admin-customers.php、admin_customer_save 支持建立、搜索、查看、更新联系方式 |
| FR-C02 | 已实现 | 后台顾客详情支持地址新增、编辑、删除和默认地址；按顾客归属校验，删除保留订单地址快照 |
| FR-C03 | 已实现 | 无订单顾客可删除；有订单阻止删除，并可切换 Account active 保留历史 |
| FR-SC01 | 已实现 | cart_add 校验登录、变体、正整数数量和实际库存 |
| FR-SC02 | 已实现 | 数量与颜色／尺码编辑均校验库存；同款变体合并、事务回滚，错误定位具体商品 |
| FR-SC03 | 已实现 | 勾选／更新响应重新计算摘要；Checkout 展示折扣、配送、总额，金额来自服务端 |
| FR-SC04 | 已实现，真实API待验 | assistant-api.php／assistant-service.php 多轮偏好，recommendations.php 真实目录候选、原因、产品链接、无匹配与失败回退；尚未用当前线上私有配置验证真实模型 |
| FR-SC05 | 已实现，真实AI待验 | 勾选变化自动显示目录规则互补推荐；配置有效时异步优化，不阻塞Checkout；取消全选清空，旧响应不能覆盖新选择 |
| FR-O01 | 已实现 | 本地模拟和可选Stripe测试付款；确认前重查当前商品、优惠、库存及quote signature，支持选保存／新地址 |
| FR-O02 | 已实现，需求文字需补充 | 本地模拟失败不创建订单／扣库存／清购物车；Stripe先预留、确认后仅清购买项，过期或安全取消释放一次。建议明确PendingPayment与付款失败区别，增加reservation描述，不能把未知结果当失败释放 |
| FR-O03 | 已实现，按确认规则 | 顾客仅查看自己的订单；后台更新履约状态；仅允许删除已取消的模拟订单，Stripe订单保留付款和审计记录；不提供Draft订单 |
| FR-R01 | 已实现，业务条件需补写 | 1–5星、文字、本人编辑／删除；当前要求已完成购买，建议需求明确这个条件 |
| FR-R02 | 已实现 | 公共评论支持1–5星筛选及newest／highest／lowest排序，排除隐藏和已删除评论，显示匹配数量和空状态 |
| FR-R03 | 已实现 | 后台隐藏／恢复、记录审核人和时间；公共列表／均分排除隐藏及顾客已删除评论 |

### 非功能需求

| ID | 结果 | 验证范围和建议 |
|---|---|---|
| NFR-01 | 代码已实现，线上角色验收待做 | login_required／admin_required、CSRF、购物车和订单 user_id 条件。需要真实独立顾客A/B及管理员会话再测越权，隔离页面测试不能代替访问控制渗透测试 |
| NFR-02 | 锁与事务已实现，真实并发待验 | Checkout 锁用户及变体、订单／库存事务和付款幂等测试；内存SQLite测试不证明MariaDB两连接竞争结果，仍需测试两个顾客抢最后一件 |
| NFR-03 | 字段与商品反馈已补齐 | 地址、优惠、数量及变体错误标记具体字段并聚焦；实际设备和线上数据仍需验收 |
| NFR-04 | 已实现 | 使用整数分计算并用money统一RM两位小数；总额=小计−折扣＋配送，订单保留快照 |
| NFR-05 | 布局已验证，设备UAT仍建议 | 桌面／390和320手机、购物车短屏及地址列表测试；实际iOS／Android软键盘和触屏仍应验收 |
| NFR-06 | 代码与规则测试已实现，真实AI待验 | recommendation_catalog只取active、stock>0变体；预算／尺码／颜色等约束在同一候选变体上复核，无匹配明确提示。下一步用线上真实商品和多轮聊天检查，不以模型响应本身作为库存依据 |

### 按钮与交互显眼程度

| 页面／操作 | 当前判断 | 后续建议 |
|---|---|---|
| 顶栏搜索图标 | 直接打开商品搜索、自动聚焦并显示建议 | 支持键盘与无JS备用页面 |
| 产品详情 Add to bag、尺码、颜色 | 主购买按钮显眼，缺货禁用；收藏次要 | 保留层级，真机测较长商品名与无库存状态 |
| New In Add to bag / Full details | 主购买按钮明确；Full details字号较小 | P2：增大详情链接点击区域 |
| Cart drawer | 规格编辑、数量、右对齐Remove与固定Checkout分区；自动互补推荐 | 真机验收触屏与软键盘 |
| 完整Cart备用页 | 本轮与drawer共用商品行，桌面商品＋金额分栏，手机上下布局 | 无JS仍有明确Update selection按钮 |
| Checkout地址与付款 | 本轮改为完整地址radio列表＋Default标记，直接随付款表单提交；支持新地址且切换不丢输入；付款按钮为主操作 | Manage addresses是次要链接；本轮不在Checkout新增保存地址CRUD，已有Account入口 |
| Login／Register／Admin login | 主登录／注册按钮显眼，管理员为次要文字入口 | Google登录／忘记密码尚未实现，不能展示假按钮 |
| Account | Save details／Save address清楚，地址编辑与删除为次要操作 | P2：可再加强Add address与空状态引导 |
| Wishlist | 已收藏实心爱心、异步删除、空状态入口 | 图标已有可访问名称；可补充hover提示增强发现性 |
| Orders／订单确认／Payment | 继续付款、查看订单、继续购物有明确入口；状态区分 | 不应把Paid/Confirmed当成已发货；保留安全取消限制 |
| Reviews | 发表评论、本人编辑／删除、星级筛选与排序均有入口 | 完成购买后可评论 |
| Help／Our Story／政策 | 品牌故事独立，帮助主题导航与折叠FAQ可用 | 联系方式取后台真实设置；无有效联系方式时不能伪装已开通客服 |
| Admin库存 | 补货表单Add Stock是主按钮，但列表入口与Edit同为普通文字 | P2：列表Add Stock可提升为描边按钮，删除维持危险次要操作 |
| Admin订单 | 状态更新是较小文字按钮，与其他动作区分一般 | P2：强化下一步履约操作，取消／删除维持次要并确认 |
| Admin其他区 | 保存／搜索按钮存在；删除有确认，Homepage/产品/优惠/顾客等分区明确 | 补齐管理员地址维护后，加入新建／编辑／删除成功与失败反馈 |

### 本轮补齐与后续验收

上述评论筛选、管理员地址CRUD、自动互补推荐、具体错误和搜索入口已补齐。订单沿用安全删除规则，无需增加Draft状态。FR-O03建议报告使用：

> The system shall allow customers to view their own orders and authorised administrators to search orders and update fulfilment status. Only cancelled simulated orders may be deleted. Stripe orders and payment records shall be retained for audit purposes.

FR-O02需注明Stripe待付款会预留库存，确认过期或安全取消后只恢复一次；未知付款结果不能直接释放库存。FR-R01需注明已完成购买才可发表评论。

### 六个模块的CRUD

| 模块 | Create 新增 | Read 查询 | Update 修改 | Delete 删除／保护规则 |
|---|---|---|---|---|
| Product | 产品、变体、图片 | 商店与后台搜索、库存 | 产品资料、变体、补货 | 无订单历史可删除；有历史停用保留记录 |
| Promotion | 优惠码 | 列表、搜索、验证 | 折扣、门槛、日期、状态 | 可删除；订单优惠快照保留 |
| Customer | 注册、后台建顾客、地址 | 资料、搜索、订单历史 | 联系方式、地址、默认地址 | 无订单可删除；有订单停用；地址删除不改订单快照 |
| Shopping Cart | 加入商品变体 | Drawer与备用购物车页 | 数量、颜色／尺码、勾选 | 移除商品 |
| Order | Checkout建立订单 | 本人订单、后台查询 | 履约状态 | 仅删除Cancelled模拟订单；Stripe记录保留 |
| Review | 完成购买后评论 | 星级筛选、排序、评分 | 本人编辑；后台隐藏／恢复 | 本人删除采用软删除以保留审核记录 |

CRUD按角色和业务条件开放，并非让所有用户任意删除历史资料。

### 商品搜索与购物车使用

- 顶栏放大镜搜索商品名称、描述、分类、部门、风格、场合和可购买颜色。输入至少2个字符显示最多8个在售且有库存的建议；可用方向键选择、Enter进入商品，或查看完整目录结果。搜索不查询顾客或订单私人资料。
- 购物车的Edit colour / size只切换同一产品的可用变体，并可调整数量。与已有购物车变体重复时合并数量；合计须符合库存与每行99件上限。Stripe待付款期间仍冻结购物车编辑。
- 勾选商品后立即显示目录规则推荐；只有AI私有配置有效才继续异步优化。AI失败保留目录匹配，快速勾选不会被旧结果覆盖。真实模型效果仍需线上验收。

本轮无需新增数据库迁移；既有版本所需表仍须完成原有安装／升级。部署必须一并上传更新及新增的app、assets、index.php文件；CI已加入新增测试。私有.local配置、上传图片和线上数据不随本次改动替换。

后续重点是在隔离MariaDB测试库验证双用户抢最后库存、补货重复提交和角色越权，以及部署后用真实目录验证AI；不在生产库做破坏性测试。自动测试使用隔离示例数据／SQLite，不代表真实付款、模型或云端数据库已验收。

## 购物车规格与推荐测试商品（2026-12-01）

- Edit colour / size现在使用独立Colour与Size选择。切换颜色会筛掉缺货／不存在的尺码；原尺码不可用时要求重新选择。无JavaScript时仍可分别选择，由服务端核对有效组合。重复款式合并与库存校验保持启用。
- 首页Women／Men／Kids标题、编号和箭头覆盖在图片底部，使用白字和无边界暗色渐变，后台图片配置照常有效。
- 推荐测试商品为Women／Men／Kids各一件Shirt、Trousers、Jacket，共9件；每件Clay／Sage、S／M／L，单变体初始库存12。名称有[TEST]标记，图片为占位插画，不代表真实商品照片。
- 如需在另一环境加入相同测试商品，在该环境运行一次：

```sh
php app/tasks/seed-recommendation-products.php --apply
```

脚本读取该环境私有数据库配置，只新增指定测试数据；再次执行会跳过已有测试商品，不覆盖库存或现有商品。代码部署本身不会执行此脚本。测试完成后在后台搜索[TEST]，停用测试商品；已有订单记录时继续保留历史。

测试方式：搜索[TEST] Women Cotton Shirt，选Clay／M加入购物车并勾选；互补推荐应含Women下装／外套，不推荐同款上衣或Men／Kids。再测Men、Kids，以及切换颜色／尺码、取消全选、勾选上衣加下装。目录规则推荐无需AI key；真实AI优化须另有有效配置。

本次已在当前配置数据库执行新增，测试商品ID为10–18；如果线上与本地使用同一数据库，双方会看到同一批数据，无需重复添加。若是不同数据库，需在对应环境另行运行脚本。

## Chatbot意图与快捷选项（2026-12-01）

- 欢迎区提供Find my everyday outfit、Workwear under RM 150、Help me style my bag，点击直接发送。正常对话开始后收起；需要部门时显示Women／Men／Kids快捷回答。
- 问候、功能询问、无法理解及明确无关的问题，不调用商品推荐／外部模型，不再次显示旧卡片，也不覆盖原购物偏好。
- 购物请求先补充部门及衣服类型／场合／风格；资料明确后才查询真实目录。已有上下文时支持颜色、尺码、预算等修改；没有喜欢的会先询问调整方向。
- Help me style my bag使用本人已勾选购物车商品；未勾选时提示先选择。购物车搭配上下文保留至明确切换衣服类型或重置。
- 意图入口采用本地中英文规则，复杂／未识别表达会请求补充，不声称能理解任意自然语言。接好AI后仍先经过同一意图入口；商品筛选、安全库存验证及服务失败回退照常执行。
- 此轮无需新API配置或数据库迁移。规则流程测试不代表真实AI服务已接通；AI-assisted仍是模型参与标记。

## Chatbot三语输入（2026-12-01）

支持常见中文、英文和Bahasa Melayu选购意图：问候、功能说明、选购、颜色／尺码／预算修改、不喜欢和购物车搭配。马来文会先规范为内部统一条件，例如wanita→Women、lelaki→Men、kanak-kanak→Kids、kemeja→shirt、seluar→trousers、hitam→black、saiz→size、bajet→budget；未改数据库商品字段。

Preset只是快捷示例，并不限制可输入的句子。例：`saya nak seluar lelaki warna biru saiz M bajet RM100 untuk kerja`可以直接解析；缺少部门或类型则先追问。`tukar kepada hitam`可修改既有需求。普通问候和无关／无法识别的内容不调用模型，也不重新显示旧商品。

支持常见表达不代表能理解所有同义词、俚语和拼写错误；完全未识别的词会要求补充衣服、颜色、场合或预算，而不是猜测商品。语言可在对话中切换；Women／Men／Kids及尺码这类简短回答沿用上轮语言。商品名、模型原因及部分接口提示仍可能是英文。

## 可移动聊天、重启确认与账号历史（2026-12-01）

- 默认右下角Style assistant按钮；拖动超过6px后变成54px悬浮小球。点击展开，拖动不会误触打开。窗口可从标题栏拖动，消息区仍可正常选择文字和滚动。
- 标题栏提供History、回到右下角、Restart和Close。窗口／小球位置保存在本浏览器标签的sessionStorage，并按账号区分；换设备不共享位置，聊天记录通过账号数据库共享。
- Restart必须确认；Keep chatting或Escape取消。启用历史时，确认会归档当前对话、清除偏好并开始新聊天，不删除历史。历史列表按50条分页，打开记录为只读，Back to chat回到当前对话。
- 每个对话最多100条消息（约50次问答）；满额提示重启归档，不静默丢弃前文。发给AI的上下文仍只取最近12条消息。多设备通过版本检查防止覆盖；版本冲突时自动同步最新对话并保留草稿，由顾客查看后再次发送，不自动重发或重启。同步失败才提供Reload chat。
- 拖拽有屏幕边界限制；窗口淡入缩放、关闭淡出，尊重系统减少动态效果。聚焦小球或标题栏后可用方向键移动，Shift增大步长。

### 启用历史数据库

新安装的schema.sql已包含assistant_conversations。已有数据库运行可重复执行的新增表脚本：

```powershell
& 'C:\xampp\php\php.exe' 'C:\xampp\htdocs\Fashion\database\migrations\20261201_assistant_history.php'
```

alwaysdata SSH中：

```sh
php /home/hifive/www/fashion/database/migrations/20261201_assistant_history.php
```

脚本只创建历史表，不清空已有资料。代码部署不会自动执行迁移；线上与本地共用数据库时只需执行一次。没有历史表时仍可使用会话聊天，History和重启确认会说明无法持久保存。数据库外键随实际删除顾客账号清理聊天记录；本轮没有新增自动到期删除或用户删除历史功能。

账号历史包含顾客输入，请同步部署更新的Privacy／Cookies内容。私有AI配置保持原样，不需要新API Key。部署须包含更新的assistant-api/service/content/widget、assistant-history文件、chatbot.js/css、数据库迁移和SQL。

本次已在当前配置数据库成功创建聊天历史表。若线上使用同一数据库，无需重复迁移；若使用不同数据库，需在该环境执行上面的命令。

### 聊天版本提示与自动同步

Your conversation changed表示窗口的对话版本与数据库不同，可能来自另一标签／设备或之前响应丢失，不是Groq额度提示。现在409冲突会自动GET最新对话，保留未发送文字；不会自动重放消息或已确认的重启。切回可见标签／窗口时也会适时同步当前聊天。网络同步失败才显示Reload chat。部署需更新assets/chatbot.js和app/assistant-widget.php，页面需重新加载新脚本；本轮不改数据库。

## 按钮与选项交互反馈（2026-12-01）

样式集中于assets/interactions.css：主购买按钮、收藏／顶栏图标、文字链接、商品图片、尺码按钮及首页／商品照片／New In左右箭头使用约140–220ms轻量反馈。尺码选中保持深底白字，缺货无悬停或按压动画；手机以按压反馈为主。键盘保留焦点描边，系统减少动态效果时移除位移／缩放。未改变字体、色系、筛选或选购逻辑。部署index.php与新增CSS即可，本轮无需数据库迁移。

## 前台与后台响应式排版（2026-12-01）

本轮只调整布局：文字、商品、图片来源、表单字段／值／提交地址和导航链接保留，未改数据库。

- 顾客商品网格：1200px起4列，768–1199px为3列，767px及以下2列；购物袋等局部网格仍使用原本布局。
- 顶栏1100px及以下收成菜单；商品详情／New In在960px以下上下排列。登录页保留图片，窄窗口表单优先；Checkout／订单摘要在窄窗口下移。
- 首页Women／Men／Kids手机改为可横滑的图片入口，保留全部分类。前台沿用Magazine的大图与留白。
- Dashboard宽屏使用模块网格；1200px起完整侧栏，900–1199px图标栏（悬停可读原名称），899px以下汉堡抽屉。统计卡4列→2列，极窄屏1列。
- 后台表格在640px以下重排为带字段标签的卡片，所有字段、编辑／删除等操作保留；表单单列并自然换行。没有JavaScript时仍保留原导航与表格滚动备用方式。
- 排版集中在assets/responsive.css；导航图标、抽屉和表格标签由assets/responsive.js增强。部署index.php与这两个文件即可，本轮不需要数据库迁移。

隔离浏览器验证覆盖320–1600px、331项布局检查，以及20项缩放内容保留检查。未对生产数据执行写操作；真实iOS／Android仍可做手动触屏验收。

## 聊天工具栏与文字入口反馈（2026-12-01）

首页侧边Discover已移除。聊天标题栏保留Style assistant，移除重复的Personal styling／Your personal edit等副标题；四个SVG工具统一尺寸与间距，−表示收起，保留历史、恢复位置和确认重启功能。

同类主按钮沿用后台Add variant的悬停变色／轻微上移反馈；文字链接、下划线操作、Information／Account侧栏及后台文字入口统一加入悬停、按下和键盘反馈。选中／禁用及危险操作颜色仍可区分，减少动态效果时取消位移。部署须包含本批app/home与assistant模板、chatbot.css/js、interactions.css及index.php，无数据库迁移。


## 2026-12-01｜简约侧栏与统一动效

- 后台、Profile、Information 侧栏改为透明背景、文字变色及当前项细线，取消圆角底块、下划线和位移。后台按 Catalogue、Commerce、Customers、Website 折叠分组，Overview 独立保留；原有链接及操作保留。
- 顾客菜单在 1100px 及以下、后台菜单在 899px 及以下使用与购物袋一致的左侧抽屉，打开 320ms、关闭 220ms。重复关闭及关闭中重新打开均保留正确焦点和滚动锁。
- 后台加入首次显示保护，等待增强布局就绪；保留 2.5 秒失败放行及无 JavaScript 备用方式，减少刷新旧 UI 闪现。
- 搜索、确认框关闭使用 160ms 淡出，确认操作等待退出后提交，并防止重复确认；收藏卡片移除使用轻微淡出。
- 聊天重启确认位于聊天窗口内，取消保留草稿；等待回复显示圆点，短欢迎语／短回复使用打字机呈现（不是实时流式回复）。账号历史及 API 逻辑保留。
- Hero 淡出的照片冻结当前缩放值，避免动画取消时突然跳变。首页 Women／Men／Kids 在宽度 767px 及以下改为上下排列。
- 新动效尊重系统减少动态效果设置；不改字体、色系、数据库或私有配置。

涉及 app/ui-boot.php、app/assistant-widget.php、assets 中 motion、responsive、chatbot 的 CSS/JS，以及 app.js、drawers.js、search.js、home-hero.js。部署时一并上传这些文件。

验证：35 项动效生命周期及 23 项首次显示／缩放／中断浏览器检查通过；20 个现有 PHP 测试套件及 PHP／JavaScript 语法检查通过。浏览器使用隔离测试资料，未调用真实 AI 或写入生产资料。尚未上传、提交或部署。


## 2026-12-01｜账户导航、后台内容转场与聊天小球

- 后台转场改为内容区 100ms 淡出、180ms 轻微上移淡入；侧栏与顶栏不再整页淡入。沿用真实 PHP 链接，支持直接打开、刷新、前进／后退；没有引入 AJAX 路由或新框架。支持跨文档 View Transitions 的浏览器使用此效果，其他浏览器正常导航，减少动态效果设置下取消动画。
- 后台固定 Logo、View store 与 Logout；只有中间菜单在必要时滚动。滚动条平时隐藏、悬停或键盘操作时显示细条，上下边缘提供溢出提示；所有菜单仍可访问。
- Profile、订单列表、订单详情、Wishlist 共用账户外框和当前入口标识，解决跳到无侧栏页面的不一致。窄屏自动将当前账户入口移到可见范围，保留原表单、订单权限和收藏操作。
- 拖动聊天入口超过 6px 后，展开窗口用 180ms 缩回小球；拖动期间只显示小球，松手稳定约 200ms 后从小球展开 220ms。收起状态拖动不会自动展开；快速连续拖动、取消和草稿均保留。阻止图标的原生浏览器拖拽干扰。
- 聊天定位使用未缩放尺寸，窗口依据小球上下空间展开并限制在可视范围；Reset position 清除自定义窗口／小球位置，恢复右下角默认入口。拖拽自动展开不重新发送消息或重新请求对话。
- 工具栏为时钟 History、方框笔 New chat、更多选项、最小化；Reset position 位于更多选项内。New chat 仍须确认，账号历史保存方式未变。
- 本轮没有数据库迁移或私有配置改动。部署需同步 app/account-profile.php、app/account-shell-start.php、app/account-shell-end.php、app/shop.php、app/admin.php、app/assistant-widget.php，以及 assets/chatbot.js/css、assets/responsive.js/css、assets/motion.css。

验证：68 项隔离浏览器检查覆盖 320–1280px、真实鼠标拖拽／点击、短视口、快速重拖、历史、取消新聊天、定位复原、浏览器返回与实际后台内容转场；20 个现有 PHP 测试套件及 PHP／修改脚本语法检查通过。未调用真实 AI 或支付服务，未操作生产资料。尚未提交、push 或部署。


## 2026-12-01｜首页分类上下排列与响应式资源加载

修复当前 index.php 缺少 responsive.css／responsive.js 引用，导致已有响应式规则和导航增强没有加载的问题。资源使用 filemtime 版本号，保留现有入口代码。

首页 Women／Men／Kids 在窗口宽度 1100px 及以下按一列上下排列，图片比例 4:3；1100px 以上仍为三列。移除旧手机横滑规则，不修改分类文案、图片及链接。部署须同步 index.php 和 assets/responsive.css，并确保服务器已有最新 assets/responsive.js。

本次只审查多余副标签与说明，没有删除任何页面文案。无需数据库迁移或配置调整。

验证：使用当前 index.php 模板与隔离资料，37 项浏览器检查覆盖 320–1280px、1100／1101px 临界点、分类链接／文字保留及响应式资源实际加载；PHP 语法检查通过。


## 2026-12-01｜后台局部导航、手机抽屉与聊天外部收起

- 新增 assets/admin-navigation.js，仅在后台加载。模块、搜索筛选、编辑入口和内容区表单使用 fetch 读取现有 PHP 页面，保留原页面、侧栏和顶栏节点，只更新内容区、标题、当前菜单和通知。URL、前进／后退仍可使用。
- POST 沿用原有服务器权限、CSRF、字段校验和 multipart 文件上传；保留确认后才提交的行为。提交期间防止重复提交，加库存保留原 restock_request_id。网络失败不自动重发写操作，显示读取最新状态的入口。Logout／View store 保留正常导航；登录过期、部署脚本版本变化时重新进入对应页面。无 JavaScript 时仍可正常使用原 PHP 链接和表单。
- 局部更新后重新初始化表格手机布局、Banner 实时预览、字段错误和菜单状态；不执行读取页面中的内嵌脚本。移除库存页旧内嵌提交脚本，由统一提交生命周期显示 Adding stock… 和恢复按钮状态。
- 后台 1100px 及以下统一使用左侧抽屉，取消中等宽度图标栏及横向菜单；抽屉保留 Logo、全部模块、View store 和 Logout。选中模块后只展开对应分组；无 JavaScript 备用菜单也按上下排列。
- 聊天移除更多菜单及 Reset position，保留 History、New chat 和 Minimize。点击聊天外部时缩回入口，不阻止外部按钮，也不抢走焦点；保留草稿和历史。外部点击可取消松手后尚未展开的窗口，拖动期间仍只显示小球。
- 按已确认清单移除 Account、购物袋、Checkout、登录、Information、后台、搜索的装饰小标题／重复介绍，以及首页分类编号。保留首页指定主标题和字体、登录图片、字段、错误、隐私／付款测试说明与必要操作提示。搜索关闭按钮仍在右侧。

部署包含 index.php、新增 assets/admin-navigation.js，更新的 assets/app.js、chatbot.js/css、responsive.js/css、search.css，以及本批 app 模板。无需数据库迁移或修改私有配置。请将整批源码同步，避免只上传入口而缺少新脚本。

验证：106 项隔离浏览器检查覆盖模块切换不重建文档、一次提交、multipart 与 CSRF、字段错误、失败后不重发、动态 Banner／库存表单、快速导航、前进后退、登录过期、无 JS 备用方式、320–1100px 左侧抽屉，以及聊天外部点击／拖拽／草稿。写入测试仅使用临时传输 fixture，没有操作真实后台资料、AI 或付款服务。20 个现有 PHP 测试套件与 PHP／JavaScript 语法检查通过。尚未提交、push 或部署。


## 2026-12-01｜退出确认、筛选交互及 New In 全屏展示

- Account 和后台顶栏／菜单的 Logout 加入确认，使用原共享弹窗的进入、160ms 退出及减少动态效果设置。显示 Log out／Stay signed in，取消不提交，确认等待退出后只提交一次；其他确认框保留原文案。
- 首页 Women／Men／Kids 恢复横向：宽屏三列，1100px 及以下使用可横滑卡片，保留后续卡片预览和全部分类，不造成整页横向溢出。
- New In 桌面展示区至少占满导航下方可用的一屏；手机模特展示区占满该高度，选购信息接在下方，长内容不会被裁掉。导航高度改变时自动重新计算。PREV／NEXT 使用浅色羽化径向渐变，无独立底条或硬边框；手机已避开聊天入口。
- 筛选字段保持至少 44px 操作高度；手机输入使用 16px 字号，Apply 留在可访问位置，320px 宽及短屏可滚动使用。

### 筛选触发规则

| 控件 | 处理方式 | 原因 |
|---|---|---|
| 商品分类／颜色／尺码／价格／关键词组合 | Apply filters | 可一次组合多个条件，避免频繁刷新 |
| 商品列表排序 | 选择后立即更新 | 单一排序操作；仅保留 URL 中已应用的条件，不提交抽屉草稿 |
| 商品评论星级／排序 | 选择后立即更新 | 独立、可撤销的浏览操作 |
| 后台库存 Show product | 选择后局部更新 | 选择查看对象，无需再按 Show variants |
| 后台 Category page banners 的页面选择 | 选择后局部更新 | 选择编辑对象，无需再按 Load banner |
| 手机 Information 页面选择 | 选择后导航 | 单一页面入口，无需再按 Go |
| 后台订单／优惠／评论的文字＋状态筛选 | Search／Enter | 保留填写完整查询的机会，不因改状态意外提交文字草稿 |
| 后台产品／顾客文字搜索 | Search／Enter | 不在每次输入时请求 |
| 商品款式选择 | 立即更新本地款式 UI | 加入购物袋仍需主动点击；购物袋改款式仍需 Update |

独立选择表单只有在 JavaScript 增强成功时才隐藏多余提交按钮；无 JavaScript 仍可按原按钮提交。后台局部更新后的表单也会重新增强。

### Alert／confirmation 审查

- 已加入：退出登录。
- 保留现有确认：删除商品／优惠／顾客／地址／评论、购物袋移除、取消订单、关闭未付款 Checkout、重置 Banner、New chat。
- 建议后续补充（本轮未改变行为）：停用已有顾客账号；将订单标记为 Shipped／Completed。这些操作会影响账户访问或履约状态。
- 不增加打断式确认：筛选、排序、普通保存、收藏、隐藏／恢复评论。继续使用成功通知、字段错误、缺货／库存限制和付款失败提示；低库存留在后台提醒区域。

修改涉及 app/admin.php、account-shell-start.php、admin-inventory.php、admin-catalog-banners.php、information.php、product-reviews.php，以及 assets/motion.js、responsive.js/css、drawers.js、new-in.js。本轮 index.php、数据库及私有配置未改动；部署须同步整批文件。

验证：97 项隔离浏览器检查覆盖退出取消／一次提交／退出动画、320–1280px 排列与筛选尺寸、New In 一屏高度、短屏 Apply、未应用筛选草稿隔离、动态后台选择、无 JS 按钮及 NEXT 不被聊天遮挡。20 个现有 PHP 测试套件、PHP 和修改脚本语法检查通过。未操作生产资料、真实 AI 或付款。尚未提交、push 或部署。


## 2026-12-01｜重新登录后的聊天布局、勾选推荐及后台 UI 审查

### 已修改

- 成功登录／注册登录后生成非敏感 chat_ui_epoch。聊天组件将这个标记交给浏览器；标记变化时清除该账号当前标签页的聊天布局／展开缓存，恢复右下角默认入口及收起状态。同一次登录内普通刷新仍保留布局。没有使用或暴露 PHP session ID，也不删除数据库聊天历史。
- 新增购物袋记录明确写入 is_selected=0，避免数据库默认值造成加入后即自动推荐。现有购物袋的已保存选择保留；再次添加已有商品时也保留其选择状态。无需迁移数据库。
- 没有勾选时，购物袋仅显示选择提示，不生成通用商品推荐，也不请求 AI 精选；购物袋推荐服务本身对空选择直接返回空结果。
- 预设沿用同部门、真实在售有库存的互补搭配：上衣→下装／外套／鞋配饰；下装→上衣等；连衣裙→外套／鞋配饰。补充 Set／Sets／Co-ord 套装→外套／鞋配饰，避免推荐替代其上衣下装。混合 Women／Men／Kids 购物袋按部门分别判断已占用角色。
- Cart 推荐不再显示 Catalogue rules 技术小标题；无互补商品时显示与勾选场景相关的空状态，而非要求修改未填写的预算。

涉及 app/actions.php、assistant-widget.php、cart-drawer.php、cart-drawer-content.php、cart-page.php、recommendations.php、recommendation-rules.php、assets/chatbot.js，新增 tests/cart-recommendation-selection.php。README／CHANGELOG 已更新；没有改动私有配置、数据库或后台排版。

### Back to top 建议（未新增控件）

当前没有返回顶部入口。建议放在页脚右侧，使用 Back to top ↑ 文字链接。商品长列表如需悬浮版本，使用左下角的小圆形箭头，避免与右下角 Style assistant 冲突；滚动超过一屏才显示，减少动态效果时直接返回。

### 后台排版审查（未实施大改）

检查 12 个入口在 390／900／1440px 的 36 种视图，使用实际 PHP 模板和隔离资料。未发现整页横向溢出或渲染错误；宽屏 Products／Inventory 左右卡片顶部已对齐。空订单／优惠资料无法代表所有长文字／真实记录场景。

优先改进：

1. 表格 Edit／Add Stock 文字入口实测约 25px 高，Delete 约 39px，触屏操作范围不一致。建议统一操作列间距，手机至少 44px，危险操作降为次级层级。
2. 宽屏产品列表与新增表单并列后，操作列和价格列偏窄，Images & stock 及 RM 金额容易换行。建议扩大列表，新增／编辑改为独立面板或抽屉；金额保持同一行。
3. 手机新增 Product／Variant 表单位于长列表之后，记录多时需滚动很久。建议标题栏提供明确 Add product／Add variant 入口，再打开表单。
4. 库存 Show product 独立选择框在 1440px 视图可拉到约 1113px，建议桌面限制在约 320–400px，手机保留全宽。
5. 主要按钮约 56px、Logout／筛选输入约 54px。差异较小，下一轮可统一后台主要控件为 48px，保留文字和图标按钮各自层级。

实际网站参考（保留 HIFIVE 字体和色系，参考结构而非整套替换）：

- Medusa Admin：https://medusajs.com/admin 及 https://docs.medusajs.com/user-guide/products —— 商品、库存、订单列表结构，建议作为主要参考。
- Squarespace Commerce：https://www.squarespace.com/ecommerce/sell-products —— 产品／库存管理展示，可参考品牌感与留白。
- Shopify Home：https://help.shopify.com/en/manual/shopify-admin/shopify-home —— 首页指标、订单任务和待办优先级。

验证：8 项浏览器状态检查覆盖同登录刷新／新登录标记重置、默认入口、历史可用、未勾选提示及不请求推荐；新增 8 项购物袋预设服务检查通过，加上原 20 个测试套件共 21 个套件通过，PHP／JavaScript 语法检查通过。浏览器登录标记及后台资料使用隔离 fixture，未操作生产数据或调用真实 AI／支付。尚未提交、push 或部署。


## 2026-12-01｜后台操作规范、重要状态确认与完整交互反馈

- 核对筛选规则：商品排序、评论星级／排序、后台商品／Banner 对象和手机 Information 选择后更新；商品组合条件保留 Apply，后台文字＋状态和产品／顾客文字查询保留 Search／Enter。独立选择仍有无 JS 提交备用按钮。
- 编辑已启用顾客时，仅取消 Account active 后保存才出现 Deactivate 确认；正常资料保存、已停用顾客编辑不重复确认。订单 Mark Shipped／Mark Completed 加入对应确认。沿用共享弹窗退出后才提交及重复确认保护；服务器权限、CSRF、状态校验未改变。
- Product／Variant 使用列表上方的原生可展开编辑区，初始新增状态收起，编辑或字段错误时展开；DOM 与显示顺序一致，键盘及无 JS 也能进入表单。列表改为完整宽度，产品金额保持同一行。
- 后台表格 Edit／Stock／Delete 等点击区至少 44px；主要按钮和输入、下拉、文件／颜色输入规范为 48px。独立对象选择框桌面最大 400px，手机全宽。
- 修复 index.php 未加载 assets/interactions.css 的问题，并统一该文件。Profile View、Information 链接、聊天推荐 View 使用单条原生下划线，移除叠加底边框和背景线；悬停时有轻微颜色和线条偏移。Footer 采用单条渐显线，Profile／Information 导航保留简约标记并有轻微移动。
- 聊天工具、发送、示例、确认按钮，商品／New In 颜色、尺码及相应操作补齐 hover／按压反馈；保留选中、缺货和键盘焦点状态。系统减少动态效果时关闭位移／缩放及过渡。深色后台侧栏和浅色轮廓按钮保持可读对比。
- 后台局部导航同时检查脚本和样式版本；新部署资源变化时通过 GET 加载匹配版本，不重新发送 POST。

修改 index.php、app/admin.php、admin-inventory.php、admin-customers.php、admin-orders.php，以及 assets/app.js、motion.js、admin-navigation.js、responsive.css、interactions.css。无需数据库迁移或修改私有配置，部署时同步整批文件。

验证：162 项隔离浏览器检查（64 后台布局、15 重要操作确认、65 筛选／响应式、13 链接与选项反馈、5 编辑区生命周期）通过；21 个现有 PHP 测试套件及 PHP／JavaScript 语法检查通过。覆盖 320–1440px、短手机、局部更新、无 JS 编辑入口、取消／一次提交、表单错误重新展开、单条下划线及减少动态效果。测试使用隔离记录和模拟写入传输，未修改生产资料或调用真实 AI／付款。README／CHANGELOG 已更新，尚未提交、push 或部署。


### Contact-sheet layout and wishlist feedback
- Homepage uses shared text insets, close image gutters, and compact product captions; existing HIFIVE fonts, colours and copy remain.
- Footer groups service links above a full-width brand field. Coloured sections ease into their background once on entry; reduced-motion users see the final colour immediately.
- Purchase and wishlist actions share alignment. Successful save/remove requests animate hearts, with no animation or state change on failure.
- Deploy the new assets/contact-layout.css and assets/contact-layout.js together with index.php and updated templates.


### 后台表单与功能检查（2026-12-01）
- 新增/编辑产品、variant、分类、banner、顾客、优惠和补充图片区域使用原生 details + 260ms collapse；键盘可操作，减少动态效果时直接展开。
- 产品新增分两步：保存产品后自动打开该产品的 variant 表单，填写颜色、尺码、SKU、图片和库存。图片按 variant 保存，不另存重复的产品封面；现有产品通过 Images & stock 管理。
- 适合的字段内显示 placeholder 示例，标题保留字段名称。示例不作为实际保存值。
- 后台验证失败时保留当前表单 DOM（文字、选择、复选框及 FileList），显示字段旁错误并聚焦。前端检查图片格式和 5 MB 上限；服务端仍校验真实 MIME、尺寸和文件大小。重复 SKU、颜色/尺码、优惠码及价格错误指向具体字段。
- 浏览器完整刷新、关闭页面、禁用 JavaScript 或登录过期后，安全限制使文件选择无法恢复，需重新选图；普通后台验证失败无需重新选图。非文件资料在无 JS 的错误跳转后仍恢复，密码不会保存在 session。

#### 后台各页面功能核对
| 页面 | 核对结果 / 本次调整 |
| --- | --- |
| Overview | 活跃订单只统计 Confirmed/Processing/Shipped；销售额只统计已付款且未取消/过期/失败订单，标注 test。低库存行增加 Add Stock 入口。 |
| Homepage content | banner 与内容分区可编辑，桌面/手机图片独立；新增 banner 改为 collapse。 |
| Departments & categories | 分类图与页面 banner 分开；删除含产品的分类由外键保护。新增/编辑使用 collapse。 |
| Category page banners | 选择页面立即载入，编辑保存与恢复默认独立。 |
| Products | 新增、编辑、搜索、下架和历史订单删除保护存在；新增后直接进入图片/款式设置。 |
| Colours, images & stock | 每个颜色/尺码对应 SKU 与库存；补货有请求去重；重复错误准确指向字段；额外照片用 collapse。 |
| Promotions | 搜索/状态/增删改与订单折扣快照存在；移除过时的“checkout 下一阶段”说明。 |
| Orders | 按确认→处理→发货→完成推进；付款核对、历史和测试付款保留规则存在。Stripe 退款尚未实现。 |
| Reviews & ratings | 搜索/隐藏/恢复与审核记录存在；后台不代写顾客评论。 |
| Customers | 资料、地址、订单历史、停用和有订单删除保护存在；账号密码不回填 session。 |
| Brand settings | 品牌资料和 logo 可配置；邮箱错误定位字段。 |
| Setup & help | 操作帮助仍可访问；线上配置以 README 为准。 |

以上为源码、自动化和隔离预览检查；未在真实线上数据库执行破坏性 CRUD，也未触发真实 Stripe/API 请求。
后续建议：长列表增加分页；订单退款需独立设计；新增产品在完成图片和库存前可先取消 Publish product。


### 主页恢复、Footer 与付款/账户排版（2026-12-01）
- 主页恢复 contact-sheet 参考前的 section、文字和商品图片间距；保留既有字体、标题、Hero 与交互。底部巨大 HIFIVE 装饰区移除，分栏 footer 保留。
- Footer 链接 hover/focus 只显示单条下划线，保持原文字颜色。右侧 Back to top 可回页首；长页面滚动超过一屏后左下角显示轻量回顶按钮，footer 可见时收起，避开右下聊天入口。
- 付款状态页重新分组订单号、金额、订单状态和付款状态；主/次操作排列；等待状态有轻量呼吸反馈。订单详情付款记录按方式、金额、状态、时间、reference 对齐，长 reference 自动折行。
- 检查账户 Overview/My details/地址/评论/收藏、订单列表/详情、付款状态各状态及空状态；账户内容统一间距和按钮触屏面积，手机订单表格改为有标签的纵向记录。账户内容滚入只用短淡入位移，减少动态效果设置关闭动画。
- 当前没有独立 Payment history 路由，付款记录沿用每笔订单详情；未新增付款业务或改动 Stripe 流程。验证使用隔离数据，未发送真实付款。


### 后台 Drawer、分页与回顶避让（2026-12-01）
- Products、Variants 每页 20 条，由数据库 COUNT + LIMIT/OFFSET 查询；搜索仍查询完整产品目录，分页保留筛选。页码越界自动修正。
- 新增/编辑产品、Variant、分类、Banner、顾客、优惠及额外图片使用右侧 drawer（无 JS 保留原 details）。打开 320ms、关闭 220ms；Escape、取消、遮罩均有退出动效。内容单独滚动，Save/Cancel 固定，桌面两列表单、手机单列。
- 部分导航与保存成功后先完成 drawer 退出动画再更新视图；验证失败保留原表单和选图，drawer 保持打开。此轮分页先覆盖 Products 和 Variants，其余模块列表仍沿用现有查询。
- 回顶改为一个真正的圆形悬浮按钮，不再在 footer 放文字入口；滚动约 600px（小屏按高度调整）后在右下出现，回顶后收起。默认避开 Style assistant，上移到入口上方；桌面聊天展开时可移到面板旁，手机聊天展开时暂隐藏。聊天拖动/缩放后重新计算位置。
- 回顶显示/隐藏用淡入淡出与小幅位移，滚动平滑；减少动态效果设置关闭相关动画。不改付款、聊天历史或数据库结构。
