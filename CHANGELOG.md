# Fashion 修改记录

本文件持续记录每次修改。日期使用马来西亚时间；同一天按批次排序。后续修改应继续追加记录，说明改了什么、涉及文件、如何验证及尚未完成的事项。

## 当前部署状态

- 本地维护源码：`C:\xampp\htdocs\Fashion`；旧桌面副本不再作为当前修改目标。
- 小组共同网站由用户部署至 alwaysdata，账号改为 hifive；本地改动需上传才上线。
- 现有配置、数据库、`.installed` 和上传内容由部署负责人保留；品牌改名不改数据库名。
- 真实 AI 服务状态以服务器配置和实际调用测试为准；历史无密钥测试不能代表当前线上状态。

## 2026-11-20｜批次 1：Promotion 数据库准备

### 修改

- 新增 promotions 表：创建管理员、唯一优惠码、百分比折扣、最低消费、开始／结束时间、启用状态、时间戳。
- orders 新增 promotion_id、promo_code_used、discount_amount。
- 删除优惠时只清空订单的可选关联，保留代码、折扣及历史金额。
- 更新新安装 schema，并提供可重复执行的 CLI 升级脚本。

### 文件

- `database/schema.sql`
- `database/migrations/20261120_promotions.php`
- `docs/PROMOTION-UPGRADE.md`

### 验证／范围

- PHP 语法检查通过。
- 此批次未修改现有数据库，也尚未提供后台／checkout 优惠功能。

## 2026-11-20｜批次 2：Promotion 后台

### 修改

- 后台新增 Promotions 菜单和新增、查看、编辑、删除页面。
- 支持按优惠码及 Active／Scheduled／Expired／Disabled 状态搜索。
- 统一保存大写优惠码，验证唯一性、金额精度、折扣范围及日期顺序。
- 沿用管理员权限及 CSRF 验证。
- 数据库尚未升级时显示明确提示。
- CLI 迁移独立读取数据库配置，不依赖网页 session。

### 文件

- `app/admin.php`、`app/admin-actions.php`
- `app/promotions.php`
- `app/admin-promotions.php`、`app/admin-promotions-actions.php`
- `database/migrations/20261120_promotions.php`
- `tests/promotions.php`、`docs/PROMOTION-UPGRADE.md`

### 验证

- 32 项规则检查、14 项 HTTP 检查通过。
- 独立 MariaDB 验证全新 schema、重复升级、旧订单金额及优惠删除后的订单快照。
- 此时尚未接入 checkout；后续批次完成。

## 2026-11-20｜批次 3：完成第 1–7 阶段业务代码

### 1. 优惠与订单金额

- checkout 支持应用和移除优惠码。
- 后端重新验证优惠启用状态、有效期及最低商品小计。
- 使用整数分计算及四舍五入，折扣不作用于运费。
- 订单保存优惠码和折扣金额快照。
- 运费规则保持 RM8；折扣前商品小计满 RM200 免运。

### 2. 购物车与结账

- 新增持久化勾选、全选及所选商品摘要。
- JavaScript 勾选后提交更新；无 JavaScript 时可用 Update selection。
- 只验证、购买、扣库存和移除已勾选商品，未勾选项目保留。
- 价格、数量、选择或折扣发生变化时要求重新确认。
- 购物车移除增加确认。
- 保留事务、重复结账保护和模拟付款失败处理。

### 3. 顾客与地址

- 个人资料增加电话号码。
- 地址增加第二行、州属、国家及默认地址。
- checkout 可以选择自己的 saved address，或输入新收货地址。
- 验证地址归属，并保留独立订单地址快照。
- 后台支持顾客搜索、资料、订单历史及地址查看。
- 增加账户停用；停用同时阻止已有登录 session 继续使用受保护功能。
- 有订单的顾客继续受到删除保护。

### 4. 产品与库存

- variant 新增 minimum_stock_level 和 active。
- 低库存提醒改用各 variant 自己的门槛。
- 停用 variant 不可购买，也不作为可选 variant 展示。
- 后台新增商品名称搜索。
- 修正颜色与尺码筛选必须匹配同一个有库存 variant。
- 前后台共用尺码选项，补齐 XXL、9–10Y 等。
- 产品增加 style／occasion 标签，供推荐使用。
- 有购买历史的产品／variant 阻止永久删除，改用停用／下架。

### 5. 评论与评分

- 产品页显示公开评论平均分与数量。
- 修改自己的评论时预填内容及评分。
- 后台支持评论搜索、隐藏／恢复及审核管理员／时间。
- 隐藏及顾客已删除的评论不计入公开平均分。
- 删除采用 customer_deleted 内部标记，保留审核状态；删除后重发不能绕过隐藏审核。

### 6. Fashion Recommendation Assistant

- 导航和账户页新增独立聊天入口，不要求购物车有商品。
- session 保存有限长度对话及偏好，支持英文／中文常见条件和后续修改。
- 根据已勾选购物车商品自动推荐互补类别，改变选择时更新，全部取消时隐藏。
- 只展示发布中、variant 启用且有库存的商品；结果附理由和商品链接。
- 增加服务端模型接口配置、JSON 响应验证、商品 ID 白名单、结果刷新及失败降级。
- 未配置模型时明确显示 Catalogue rules；配置后可使用 AI-assisted。
- 购物车 AI 解释按选择／目录缓存十分钟，可单独关闭。
- API Key 只放本地服务端配置，不进入前端；新增 Git 忽略及 Apache 访问保护。
- 预算在当前界面明确为每件商品预算，不宣称是整套穿搭预算。

### 7. 订单管理

- 后台支持订单参考号／顾客搜索与状态筛选。
- 每张订单记录一笔成功模拟付款，包括金额、参考号和时间。
- 记录状态操作人、最后更新管理员及状态历史。
- 仅 Confirmed／Processing 可取消；库存只恢复一次。
- 仅已取消示范订单可删除；删除不再次恢复库存。
- 升级旧订单时按原有总额补付款记录，不重新计算历史金额。

### 主要文件

- 公共规则：`app/feature-rules.php`、`app/feature-services.php`
- 业务动作：`app/actions.php`、`app/feature-actions.php`、`app/admin-actions.php`、`app/admin-feature-actions.php`
- 页面：`app/shop-checkout.php`、`app/account-profile.php`、`app/address-fields.php`
- 后台：`app/admin-customers.php`、`app/admin-orders.php`、`app/admin-reviews.php`、`app/admin.php`
- 产品及评分：`app/catalog.php`、`app/product-reviews.php`、`app/shop.php`
- 推荐：`app/recommendation-rules.php`、`app/recommendations.php`、`app/assistant.php`、`ai.example.php`
- 入口及共享代码：`index.php`、`app/bootstrap.php`
- 前端：`assets/app.js`、`assets/style.css`
- 数据库：`database/schema.sql`、`database/feature-schema.php`、`database/feature-tables.sql`、`database/migrations/20261120_features.php`
- 验证：`tests/features.php`、`tests/recommendation-service.php`
- 说明：`README.md`、`docs/FEATURES-UPGRADE.md`、`docs/AI-SETUP.md`、`docs/FEATURES-TESTING.md`
- 配置保护：`.gitignore`、`.htaccess`

### 验证结果

- 32 项优惠规则、39 项通用规则、13 项推荐服务合同检查通过。
- 干净测试数据库完整重跑：79 项 HTTP／整合检查通过。
- 16 项桌面／手机浏览器检查通过，无 JavaScript 错误；已检查购物车和库存页面截图。
- 独立数据库验证旧版升级、重复升级、全新 schema、订单及付款记录。
- 复现并修复隐藏评论删除后重发绕过审核的问题，回归检查通过，代码复核确认修复。
- 配置服务连接失败时明确降级，测试确认密钥不会出现在返回页面。
- 没有调用真实付费模型。以上开发检查不能替代团队正式 UAT 和个人贡献证据。

## 2026-11-20｜批次 4：修复 XAMPP Setup 卡住

### 问题

网页反复显示 `An administrator already exists. Setup cannot create another.`。

### 原因及修改

- 只读检查确认 `forme` 已存在 1 位管理员、2 个账户、8 个产品、72 个 variants，订单为 0。
- `C:\xampp\htdocs\Fashion\.installed` 缺失，入口误跳转 Setup。
- 经目录写入授权，只补回该安装标记；没有重建账号、修改密码、删除产品或重置数据库。

### 验证

- `http://localhost/Fashion/index.php?page=login` 返回 HTTP 200，存在登录表单且不含 Setup 错误。
- 数据库上述记录数量保持不变。

## 后续事项

- 将修改后的桌面源码复制到 XAMPP，并执行增量数据库升级。
- 准备实际商品照片、准确标签和库存资料。
- 配置真实模型服务后再验证 AI-assisted 模式。
- 按实际实现同步 ERD、UML 和 data dictionary：账户沿用 users＋role；购物车沿用 cart_items.user_id；付款为每订单一笔成功模拟付款；新增状态历史和评论删除标记。
- 第 8 阶段品牌／Logo／图片视觉统一不在本次第 1–7 阶段范围内。

## 后续追加格式

```text
## YYYY-MM-DD｜批次 N：标题
### 修改原因
### 修改内容
### 涉及文件
### 验证结果
### 部署状态／待办
```

## 2026-11-20｜批次 5：修复部署后重复进入 Setup

### 原因及修改
- 当前工作项目已切换至 C:\xampp\htdocs\Fashion。
- 只读检查确认数据库 features_version 为 20261120，Promotion、Payment 及订单状态历史表均存在，升级已完成。
- 部署目录缺少 .installed，导致 index.php 在连接数据库前就跳转 Setup。
- 补回 .installed 安装标记；不重新执行安装、不创建管理员、不修改密码或数据库资料。
- 后续复制文件时保留此标记、config.local.php、ai.local.php 及 uploads。

### 验证
- 修复后检查登录页面 HTTP 状态、登录表单及 Setup 跳转。
- AI 配置本次不修改；密钥内容不记录到日志。

## 2026-11-20｜批次 6：修复登录后数据库字段缺失及升级误判

### 原因
- MySQL 连接实际正常；登录后的查询遇到 users.phone、users.active 等共 24 个缺失字段。
- 旧 Setup 在已有数据库执行 CREATE TABLE IF NOT EXISTS 并写入 features_version，但该语句不会升级旧表，所以版本号不能单独证明升级完整。批次 5 的版本号检查不足，本批次纠正。

### 修复
- 在应用工作目录外保存完整本地 SQL 备份，再执行现有增量迁移，补齐字段并保留账号和已有数据。
- index.php 改为同时检查版本及实际必要字段／表，避免假升级状态进入登录查询。
- setup.php 在运行全新 schema 前检查已有管理员，阻止对已有商店重新安装并误写版本。
- 数据加载错误不再一律描述为 MySQL 无法连接。
- 新增 tests/schema-readiness.php，覆盖完整 schema、缺少 phone、缺少 Payment 表三种情况。

### 文件及验证
- 修改 index.php、setup.php、app/feature-services.php；新增 tests/schema-readiness.php。
- 增量升级后缺失字段为 0；原管理员保留。
- 三项 schema 回归检查及修改文件 PHP 语法检查通过；随后验证实际首页、登录及登录资料查询。
- API Key、AI 配置、密码和商品资料没有在本次修复中更改。


## 2026-11-20｜批次 7：右下角悬浮聊天窗口

### 修改内容
- Chatbot 统一为前台页面右下角的浮动按钮，点击展开窗口；后台管理页不显示。
- 移除导航栏和账户页的独立聊天页面入口；旧 page=assistant 地址转到首页并展开悬浮窗口。
- 发送、继续修改偏好、重置均通过异步接口完成，当前页面不刷新或跳转。
- 关闭／重新打开保留会话；进入推荐商品页面后继续显示窗口与对话。
- 增加输入长度验证、发送中状态、短暂发送间隔、重复请求去重、错误提示、网络失败后保留输入和刷新重试。
- 未登录时在窗口内显示登录入口；服务端保留登录、CSRF 和已停用账户检查。
- 商品卡片显示实时可用款式、价格及链接；文本继续经过转义，不执行用户或模型提供的 HTML。
- 手机宽高、可视窗口和键盘空间适配；Escape 关闭并把焦点返回按钮。
- 重置只清除会话内容，不清除发送间隔，防止重置后重复请求绕过限制。

### 文件
- 修改 index.php、app/account-profile.php、app/feature-actions.php、app/assistant.php。
- 新增 app/assistant-service.php、app/assistant-api.php、app/assistant-content.php、app/assistant-widget.php。
- 新增 assets/chatbot.css、assets/chatbot.js、tests/assistant-service.php。
- 更新 docs/AI-SETUP.md；新增 docs/FLOATING-CHAT.md。

### 验证及部署
- 7 项会话服务检查、17 项 HTTP 接口检查通过。
- 26 项桌面／手机浏览器检查通过：发送不跳页、实际商品结果、窗口尺寸、重开保留、商品跳转、Escape 焦点、断网保留输入及恢复；无 JS 错误。
- 在独立测试数据库和测试账号验证，不修改实际客户资料或数据库。
- 实际模型仍由 ai.local.php 控制；未配置或失败时明确采用规则推荐。本批次没有读取／改写密钥，也未调用付费模型。
- 写入当前 C:/xampp/htdocs/Fashion；不修改数据库结构、Git 分支或提交。

## 2026-11-26｜HIFIVE 品牌与文档整理

### 修改

- 页面标题、导航/页脚、首页、商品卡片、登录注册、后台、订单、安装界面和内置 SVG 品牌文字改为 HIFIVE；旧 brand_name 设置显示兼容，不直接写数据库。
- 已逐份阅读 docs/ 原有 9 份 Markdown，合并优惠/设计升级、AI/浮动聊天与测试入口；保留 archive 原文和旧截图，详见 docs/DOCUMENT-CHANGES.md。
- 更新根 README、START-HERE、代码模块讲解及部署状态；新增 alwaysdata 部署/小组协作指南。
- 恢复不含真实密码或 key 的 config.example.php、ai.example.php；本地新安装默认库名 hifive，既有数据库名与安装 SQL placeholder 保留。
- 隐私页面改为配置数据库的准确描述，不再宣称一定储存在本地。

### 保留与部署

- 不修改 config.local.php、ai.local.php、.installed、上传内容、订单/SKU、数据库结构或数据。不自动上传服务器。
- 上线请上传修改过的 index.php、setup.php、app/、assets/、模板和文档；保留服务器凭据/安装锁/uploads。
- 旧 raster logo 或自定义海报中的品牌字样需由后台上传新图片；本次没有生成或替换 Logo。

### 验证

验证结果在完成实际检查后补充；历史测试不冒充本次运行。

### 本批次验证

- 44 个 PHP 文件语法检查通过；32 promotion、39 feature、13 recommendation、7 assistant、3 schema readiness 检查通过（共 94 项）。
- 临时 fixture 执行 5 项品牌兼容检查：缺省、旧值、旧值空白/大小写、自定义品牌、非品牌设置。
- 当前 Markdown 相对链接和品牌残留扫描通过。数据库兼容标识与历史归档原文按设计保留。
- 未执行在线登录/下单测试、真实模型请求或线上部署；旧截图未重拍。

## 2026-11-26｜文档精简为 README 与 CHANGELOG

### 合并与移除

- 根 README.md 统一中文说明：线上访问、本地安装、六模块规则、数据库/AI 配置、浮动聊天、alwaysdata/SFTP/HTTPS、更新/migration、备份恢复、图片、测试与故障排查。
- docs/README.md、WINDOWS-SETUP.md、DEPLOYMENT.md、FEATURES-UPGRADE.md、AI-SETUP.md、TESTING.md 的现行内容合入根 README；DOCUMENT-CHANGES.md 的本次处理结果记录在这里。
- 移除上述 7 个 docs Markdown 以及 docs/archive 中 5 个历史 Markdown，共 12 个。删除前完整备份到项目外的 hifive-update/docs-before-consolidation/，包含原始历史测试说明；旧截图/字体授权不删除。
- 保留 docs/CODE-WALKTHROUGH.md 供学习/presentation，修正其 AI 文档链接；START-HERE 和后台帮助入口改为 README。
- 此后修改记录继续追加 CHANGELOG，不再为每次说明新增一份 docs Markdown。前面历史批次提及的旧文件名是当时记录，并非当前入口。

### 历史测试摘要（不代表本次重新执行）

- 2026-11-06：Linux/PHP 8.4.27/MariaDB 11.8.6/Chromium 基础 77 项，随后设计批次分别记录 103、68、68、100 项。
- 2026-11-20 阶段 1–7：Windows/PHP 8.5.12/MariaDB 10.11.16/Edge，32 promotion、39 feature、13 recommendation、79 integration、16 browser；隔离库/fixture 范围见项目外原文备份。
- 浮动聊天历史记录：7 service、17 HTTP、26 browser。早期优惠阶段另记录 14 HTTP。不同批次覆盖可能重叠，不能相加当作当前全站覆盖率。
- 先前 HIFIVE 替换批次实际运行结果仍保留在本文件前文。

### 验证与范围

- 校验保留文档的相对链接/README 目录锚点，扫描现行入口中已删除指南的引用；确认最终只保留 3 个项目 Markdown。
- 后台帮助 PHP 语法检查；这是文档与帮助文字调整，没有重新执行订单集成或真实 API 测试。
- 保留既有业务代码修改，不修改凭据、数据库或上传图片；未自动部署线上。


## 2026-11-26｜准备 testing 自动部署

- 新增 .github/workflows/deploy-testing.yml：仅 testing push/手动触发，最小仓库读取权限、同组串行部署、PHP lint 和五个规则检查先于上传。
- 新增 .github/scripts/deploy_sftp.py：只上传 Git 跟踪的应用目录/指定根文件，SFTP 主机公钥严格校验，每个文件临时上传后原子替换，拒绝未安装目标目录。
- 保留线上 config.local.php、ai.local.php、.installed、uploads；不运行 SQL/setup，不自动删除远端旧文件。
- README 添加五项 GitHub Secrets、主机公钥核对、触发条件、失败检查与首次启用步骤；.gitignore 排除 VS Code SFTP 配置。
- 本地通过部署文件过滤 21 项检查和 Python 语法检查。YAML 尚未用专用解析器/Actions 执行；未配置远端 Secrets，未连接 SFTP、未部署或 push。
- 此配置需提交到 testing 并在 GitHub 填入 Secrets 才生效；既有未提交品牌与文档改动保留。


## 2026-11-26｜接入用户提供的三个 HIFIVE Logo

- 原样复制 D:/ 的 PrimaryLogo、BrandLogo、Favicon SVG 到 assets/branding。横版用于导航、登录注册和安装页，方形用于页脚及后台，favicon 接入共享页面和安装页面 head。
- 新增 brand_asset 固定映射和文件版本参数；safe_image 只允许三个明确 SVG 路径，任意上传 SVG 仍被拒绝。
- 响应式尺寸和浅色衬底保留原色；移除后台已不生效的旧备用 logo 上传字段，旧设置/图片不删除。
- README 说明素材位置、用途和上传清单。源文件字节不变，总计约 3 MB（内嵌 PNG），本次未压缩或重绘。
- 5 个修改的 PHP 语法检查通过，固定 SVG 内容检查通过。桌面静态浏览器预览已查看；手机宽度预览发现间距问题后收紧 header，最终手机实际设备仍待上线验收。浏览器控制工具未能启动，改用无界面 Edge 预览；没有登录、调用模型或修改数据库。
- 仅本地文件更新；不更改 config.local.php、ai.local.php、.installed、uploads 或数据库。未推送/上传线上。


## 2026-11-27｜最新方形透明 Logo

- 替换三个 assets/branding SVG：Brand/Primary 为 1000×1000，favicon 为 512×512。三个源文件均含全画布白色 rect；项目版仅移除这一元素，保留其他 SVG 内容及 D:/ 原文件。
- 导航和登录/安装页改正方形尺寸，删除旧浅色背景衬板，页脚/后台图透明显示。
- 校验 XML、尺寸、背景层和固定资源内容；三个改动 PHP 语法检查通过。无界面 Edge 实际渲染验证三个 SVG 四角 alpha 均为 0，且有正常非透明标志像素。没有调用模型、改数据库/凭据或部署线上。
- README 补充素材处理和上传说明；原始文件另行保留，可回退。


## 2026-11-27｜New In 动态商品队列

- 根据用户录屏新增独立 newin 页面：左侧前八件商品队列和前后/键盘/横向手势切换，右侧商品资料与实际购买选项，下方完整新品网格。
- 复用现有 catalogue 数据、主图和 cart_add 服务器校验；批量读取舞台 variant，不编造评价/价格/库存，不提前增加购物车数量。
- 导航/首页新入口，兼容无筛选旧 sort=new 链接；普通分类页面及其筛选保留。售罄/无 variant、空目录、无 JS 和 reduced-motion 回退。
- 原有未提交 Logo 修改保留，不改数据库、密钥或上传图。README 补充图片规格与部署文件，无新增项目规划文档。
- 先编写数据测试并确认缺少实现时失败，再实现；12 项 presenter 检查通过。其他验证在完成后追加。
- 未自动 push 或部署云端；现有插画仅用于先验证动效，透明模特素材待准备。

### 本批次实际验证

- 106 项 PHP 规则/服务/数据检查通过（32+39+13+7+3+12），修改 PHP 语法与新增 JS 语法通过。
- 隔离假数据浏览器测试：1440/390/320 各 18 项交互检查，空目录/普通目录各 3 项，reduced-motion/无 JS/单商品各 4 项，共 72 项通过；桌面/手机截图已查看。旧 New In 链接返回 302，新品筛选分类仍返回 200。
- 最终只读独立审查未发现问题；预览不读取实际数据库/凭据、不提交订单，不代表线上下单或真实图片素材已验收。
- README 和 CHANGELOG 已补充，现有 Logo 等未提交修改保留；本地备份后应用，不自动 commit/push/部署。


## 2026-11-27｜New In 自动轮播

- 新品队列默认每 5 秒自动循环，增加 PLAY/PAUSE；悬停、聚焦和后台标签页暂停，减少动态效果默认关闭自动播放。
- 修改 assets/new-in.js、app/new-in.php 和 README.md；不涉及数据库或私人配置。
- 验证：自动轮播计时、悬停、播放/暂停、标签页隐藏、键盘聚焦及减少动态效果共 10 项行为断言通过；PHP 语法检查通过。


## 2026-11-27｜新品交互与独立管理员登录

- 新品自动轮播改为 3 秒，悬停暂停、移出恢复；播放控制只显示图标。桌面模特区域新增酒红 DRAG 圆环光标，触控及减少动态效果保留原生光标。
- 默认顾客登录，增加独立 Admin Login 和访客浏览入口；按登录页面在服务端验证角色，管理员登录跳转后台，未登录访问后台进入管理员登录。
- 注册明确固定 customer 角色，保留唯一邮箱、确认密码及 8–72 位密码条件；不修改数据库、密钥或上传图片。
- 验证：11 个隔离身份验证场景、10 项计时/暂停断言和 21 项浏览器检查通过；没有连接真实数据库。


## 2026-11-27｜精简轮播光标

- 移除播放控制按钮；鼠标悬停范围缩至左侧轮播区。
- 光标改成 16px 无文字圆圈；保持 3 秒循环、触控和减少动态效果兼容。


## 2026-11-27｜后台登出与侧栏滚动

- 在后台页头增加 CSRF 保护的 Log out，侧栏登出统一名称。
- 桌面侧栏保持视窗高度，菜单独立滚动，底部入口不再被菜单挤出；后台底色统一，手机保留横向菜单。
- 验证：4 种视窗下的 18 项后台布局检查通过，覆盖侧栏固定、菜单滚动、登出按钮、CSRF 字段及手机横向溢出。


## 2026-11-27｜New In 反向切换

- 修正 PREV 主图从隐藏左下缩略图放大跳入的问题：反向切换先将目标放到右侧，再水平向左进入。右侧商品资料跟随方向切换，NEXT 与自动播放保持原方向。
- Account 页面仅提供排版建议，未修改。


## 2026-11-27｜轮播方向修复

- PREV 将目标主图预置到右侧，再向左滑入；避免从左下方缩略图位置放大跳入。NEXT 保留相反方向，商品详情动效跟随切换方向。
- 验证：浏览器 4 项实际位移断言及循环切换、暂停/恢复逻辑检查通过；Account 页面未修改。


## 2026-11-27｜Account 排版与顾客 Review 入口

- Account 改为侧栏导航与独立内容区，Overview 展示最近订单／默认地址，地址表单按需打开，手机使用横向导航。
- 增加 My reviews，包括待评论商品、已有评论、编辑／移除入口及审核状态；Completed 订单加入商品评论链接。
- 商品评论改为可点击、键盘可操作的 1–5 星，保留文字、预填编辑、删除、已完成购买验证和隐藏审核保护。
- 不改变数据库结构、订单状态或评论权限规则。
- 验证：63 项浏览器检查覆盖桌面／390px／320px 分区、地址表单、评论预填／星级／资格提示；7 个评论验证与审核保护场景、39 项功能规则检查通过。测试使用隔离资料，未操作真实数据库。


## 2026-11-27｜Chatbot 偏好残留与无匹配修复

- 复现 kids clay colour shirt：童装 Clay 库存是套装，上衣仅 Sage／Sand；旧 work／minimalist 条件还会过滤掉空标签商品。
- 明确新部门／部门＋款式时重置旧穿搭条件，保留预算；补充品牌颜色和商品类型识别，防止模型重新带回旧条件或改写明确请求。
- 无匹配说明实际可选颜色，去除误导性的 AI 失败文案与重复空状态；普通多轮预算／颜色调整继续保留其他条件。
- 新增 recommendation-context 回归测试并加入自动部署检查；未修改真实商品库存、风格标签、API key 或数据库结构。
- 验证：16 项新增偏好／款式／颜色／模型约束回归，39 项规则、13 项推荐服务、7 项聊天服务检查通过；只读真实商品库验证 Clay 上衣无匹配及 Sage 后续正确返回 RM49.90 童装上衣。未更改库存、商品标签或 API 配置，也未把规则测试当作在线模型调用验证。


## 2026-11-27｜顾客登录与无刷新收藏

- 顾客登录跳转主页，管理员保留后台跳转，注册流程不变。
- 收藏支持 JSON 响应与无刷新提交，成功提示、爱心状态同步、防止重复点击，并保留 CSRF／身份／商品有效性验证；失败不显示假成功。
- 未登录时隐藏浮动 Style Assistant，登录／注册页也不显示；对应聊天资源按需加载。
- New In PREV／NEXT 控制条改为半透明背景及轻微模糊。
- 验证：11 个登录／注册身份场景、14 项浏览器检查通过，覆盖无刷新收藏、同步爱心、401／419／商品失效错误、聊天显示及半透明背景；不访问真实收藏数据。


## 2026-11-27｜轮播文字渐变衬底与排版检查

- PREV／NEXT 去除独立半透明控制条、边框和模糊，直接置于米色舞台；文字采用深色并带向外淡出的局部渐变衬底。
- 检查桌面与 390／320px 手机的登录、注册、New In：无横向溢出，字段宽度和高度一致，控制条背景透明、边框为 0。
- 顶部／登录布局及后台筛选本轮只检查和提出建议，未改变其行为。


## 2026-11-27｜顶部账户图标

- 顶部 Account／Sign in 文字替换为与搜索、收藏、购物袋一致的线条人物图标；链接、悬停提示及屏幕阅读器名称保留。


## 2026-11-30｜Editorial 首页与后台图片管理

- 首页改为 50/50 双图首屏、居中 Logo 导航、轻量提示条、留白介绍、部门画册、新品、品牌故事、专题与精选商品；保留原字体和色系。
- 第一张 Hero 保留原图，第二张内置示意图提供摄影默认图；额外 Hero 和原 Campaign 保留并映射到 lookbook／专题区。
- 增加后台 Editorial sections：故事与专题的桌面／手机图片、图片描述、标题／段落／按钮／链接及显示开关可独立保存；沿用 banners、settings、图片上传验证和管理员权限，不新增数据库表。
- 摄影素材本地保存并在 README 记录来源与授权；不添加虚构媒体、评价、获奖或新订阅功能。保留队友的 Add Stock 功能、商品／购物车／登录／收藏／聊天逻辑。
- 验证：140 项 PHP 规则／服务／首页检查、7 个后台保存场景、100 项浏览器检查通过，覆盖原图保留、字体色系、桌面／平板／手机、图片加载、空目录、隐藏故事、展开菜单及后台图片字段。独立检查发现的表单回填串值已修复并回归验证。
- 本地原有上传图缺失时，从现有网站读取公开副本供本地预览，未覆盖已有图片、修改线上数据库或部署网站。


## 2026-11-30｜恢复首页三个标题的原文与字体样式

- 部门标题恢复 FIND YOUR EVERYDAY / Yours, in every way.；新品恢复 JUST ARRIVED / A fresh perspective.；精选恢复 THE CONSIDERED EDIT / Good things, on repeat.。
- 恢复原 Cormorant Garamond 正体与局部斜体、原字号／字距／字重，以及 Manrope 小标题样式；保留新首页布局与图片管理。
- 验证：12 项桌面／390px／320px 浏览器检查通过，覆盖原文、局部斜体、字体及无横向溢出；PHP 语法通过。


## 2026-11-30｜移除重复专题区

- 移除衣架照片＋Good things, on repeat. 的整块左右专题布局及对应后台编辑入口；保留精选商品区与其原文／斜体标题。
- 旧设置和素材不删除，其他首页排版不变；Hero 文字布局本次仅提出建议。


## 2026-11-30｜Hero 单组文案

- 双图首屏仅在左下显示第一张的标题与购物文字链接；右侧纯图片，不叠文字或遮罩。
- 移除两侧重复标签、编号、说明段落和装饰 H，胶囊 CTA 改为细线文字链接；字体和色系不变，后台配置保留。
- 验证：12 项桌面／手机浏览器检查通过，覆盖单组标题、纯图片右侧、唯一文字链接及无横向溢出；PHP 语法通过。


## 2026-11-30｜透明首页导航与白色 Logo

- 首页导航叠在照片上，初始透明底、浅色文字／图标及用户提供的白色 Logo；滚动后恢复原浅色实底和原 Logo。
- 白色 SVG 只移除整块黑色背景，原 D 盘文件不修改。保留双图结构、现有文字和业务功能，未开始单图或新动效改造。
- 验证：20 项桌面／手机检查通过，覆盖透明背景、滚动切换、Logo 显隐、其他页面、双图保留和 SVG 四角 alpha=0；PHP 语法通过。


## 2026-11-30 | React Bits MCP setup

- Added components.json with the @react-bits registry for component discovery.
- Registered the shadcn MCP server in this computer's Codex configuration; teammates must configure their own Codex client.
- No React runtime, components, or page animations installed. Restart Codex to load the server.
- Validation: parsed project JSON and Codex TOML; verified registry URL and server launch configuration. Live MCP connection must be checked after restart.


## 2026-11-30 | Hero navigation contrast

- Added a dark translucent, blurred homepage navigation background for readable white navigation and logo.
- White navigation background now appears near the end of the hero, with a 0.7-second colour transition; reverse scrolling restores the dark state.
- Recalculates on resize and respects reduced-motion preferences. Existing hero images and layout retained.
- Validation: JavaScript syntax and header scroll-state checks.


## 2026-11-30 | Feathered hero navigation gradient

- Replaced the rectangular translucent navigation fill and blur with a dark-to-transparent gradient extending 100px below the header.
- Gradient ignores pointer input and fades out when the white scrolled navigation appears; reduced-motion preferences retained.
- Validation: checked gradient, scrolled override and non-interactive pseudo-element rules.


## 2026-11-30｜全站动效与响应式布局

### 修改

- 首页前两个已发布 Hero 改为每次一张、6 秒交叉淡入淡出；图片轻微推近、标题单词 Staggered reveal，提供箭头、圆点和方向键。后台图片、文案和目标链接继续可编辑，额外 Hero 保持 lookbook 展示。
- 保留无边界暗色导航渐变、白色 Logo 和接近 Hero 底部时转浅色的效果。
- 前后台使用原生跨文档 View Transitions；不支持时对普通站内页面链接渐隐并正常导航，支持返回恢复。购物、付款及后台表单仍走原有服务器流程。
- 商品网格 4／3／2 列、24／24／12px 间隔；视口进入动画按 0.05 秒错开，不重复滚动播放。
- 手机菜单和现有 details／FAQ 展开折叠；原生删除、取消等确认替换为可键盘操作的弹窗，保留原确认文字、submitter、验证和正常 POST。动效文件不可用时保留原生确认。
- 弹窗和聊天助手使用 scale 0.95→1、opacity 0→1；浮动通知从顶部滑入。包含减少动态效果、标签页隐藏、焦点及悬停暂停。
- 更新 README 部署及后台图片尺寸说明。没有新增 React 运行时、数据库迁移、配置变更、提交或部署。

### 验证

- PHP／JavaScript 语法检查。
- 隔离浏览器预览：51 项布局、交互、键盘、减少动态效果及聊天检查；11 项实际自动播放、悬停暂停、原生页面过渡、降级导航／返回及无 JS 检查。
- 另行复核确认提交安全，补充遗漏资源时原生确认后备；4 项后备确认、无效表单、快速反向折叠及焦点暂停检查通过。

最终应用后验证：原有 8 组 PHP 测试共 140 项通过；本次浏览器预览共 66 项通过；PHP／JS 语法和 git diff --check 通过。


## 2026-11-30｜修复切页闪烁、购物车与筛选 Drawer

- 定位并移除全局主内容重复淡入及导航前隐藏逻辑；原生页面过渡保持旧快照可见，新快照覆盖淡入，降级浏览器正常导航。
- 新增右侧购物车 Drawer，购物袋入口与成功加入购物车不跳转整页；勾选、全选、数量更新、确认移除、徽章数量和选中汇总异步更新。结账页面保持独立，原页面作为无 JS 后备。
- JSON 响应复用原 cart_add/select/update/delete 权限、CSRF、库存和事务逻辑；新增只读 cart_drawer 接口，不增加数据库表或字段。登录过期返回登录；繁忙请求明确提示，避免静默丢弃操作。
- 原购物车互补推荐改为 Drawer 内按需加载。Drawer 提供键盘焦点约束、Escape、滚动锁定与减少动态效果支持。
- 商品 Filters 改为桌面／手机侧边面板，保留 GET 筛选逻辑，顶部商品数量和排序，Apply／Clear 及可逐项移除的条件标签。
- 通过 shadcn MCP 查阅 CursorGrid、BlobCursor、GlowCursor 等参考，未安装组件或修改光标。
- 验证：11 项隔离服务端 JSON／权限／库存／CSRF 测试；57 项购物车／筛选浏览器交互；4 项过期登录／繁忙反馈／无 JS 检查；闪烁回归检查。编码检查纠正新增关闭符号，所有改动文件保存 UTF-8。
- 本次仅修改本地源码及文档，没有数据库操作、提交或部署。

应用后最终验证：原有 140 项 PHP 检查全部通过；本轮 62 项浏览器检查及 11 项隔离服务端检查通过；PHP／JS 语法、UTF-8 编码和 git diff --check 通过。


## 2026-11-30｜细圆环、运费滚动及 Wishlist 状态

- 新增商店桌面 16px 细圆环和轻微链接扩展；原生输入、弹窗、移动端、后台和减少动态效果偏好不受影响，New In 不叠加两个圆环。
- 首页原有免运费文案改为约 28px／秒的无缝循环；保留原运费政策、详情链接、关闭按钮及悬停／聚焦／隐藏标签页暂停。
- 修复 product_card 首次加载未读取真实收藏状态的问题，新增按用户一次批量读取；Wishlist 保留独立页面，以酒红实心爱心标识已收藏。
- Wishlist 移除异步更新卡片、数量、空状态和键盘焦点，失败时保留已收藏状态；继续使用原有服务器验证及无 JS 表单后备。
- 新增 store-polish.css/js；更新 README。商品详情页与登录页按用户要求只调研／提方案，没有修改这两页代码。
- 验证：收藏渲染回归测试先复现原问题，再通过 5 项状态／批量查询检查；21 项浏览器检查涵盖光标、28px/s 滚动、移动布局、减少动态效果、Wishlist 异步移除及失败／空状态。


## 2026-11-30｜New In 标题、Shop all、通知定位及商品详情

- 仅移除截图中的 New In 顶部大标题／介绍／Browse all 区块，保留无障碍标题、商品轮播和下方网格。
- 经确认在主导航增加 Shop all，进入全部商品列表；说明 THE HIFIVE EDIT 由后台 featured 精选开关控制，规则未更改。
- 商品详情抽为独立模板，结合 New In 米色展示台和 60%／40% 信息布局，手机上下排列；标题、价格／真实评分、颜色、尺码按钮／指南、数量、加购、收藏、详情折叠区分组排列。
- 新增产品专用颜色／尺码／缩略图控制器，保留真实 variant_id 和无 JS 下拉框；有货／缺货及最大数量按真实数据呈现，原服务器检查和购物车 Drawer 继续使用。移除旧重复控制器，复用公开评分汇总避免重复查询。
- 收藏按钮同步图标、文字和 aria 状态。通知根据导航／手机菜单／后台顶部的实际底部定位，保持 12px 间隔；入场不覆盖导航。
- 48 项隔离浏览器检查覆盖 1440／820／390／320 布局、真实 SKU、颜色／尺码／库存、图片切换、售罄、无 variant、无 JS、通知与导航；发现手机展开菜单动画期间高度变化，补充 ResizeObserver 及 transitionend 跟踪。
- 更新 README；不修改登录页、数据库、配置，不提交或部署。


## 2026-11-30｜满幅商品图、局部放大、通知自动消失及 New In 精简

- 商品图片铺满展示框，加入当前颜色照片左右切换／键盘操作，只有一张时不显示箭头；桌面悬停局部放大，补偿 object-fit:cover 裁切位置，手机不启用悬停镜。
- 统一服务端 flash、wishlist 及 cart 浮动通知生命周期：成功 4 秒、信息 5 秒、错误 8 秒；悬停／焦点／隐藏标签页暂停，支持手动关闭和节点清理。移除各功能冲突的独立通知移除计时器，保留行内表单错误。
- New In 选购区改为精简商品详情顺序：名称、价格、颜色、真实尺码按钮／指南、数量、库存与加购；删除装饰编号、介绍段落和重复配送说明，保留真实 variant 表单与原有轮播逻辑。
- 复核修正重复 Size guide，原生下拉框后备仍提供指南。Information、隐私条款及相关页面本轮仅给建议，不改变内容或功能。
- 浏览器检查覆盖桌面／手机满幅图、箭头、局部镜、尺码／颜色及实际计时消失、焦点暂停和无 JS 后备；语法、UTF-8 及原有测试另行验证。无数据库／配置修改、提交或部署。


## 2026-12-01｜Information 页面、隐私条款及通知淡出

- 新增统一 Information 布局及九个内容入口，保留已有URL；桌面侧栏、手机原生目录、配送表格、测量示意图、FAQ折叠及订单帮助。
- Privacy Policy／Terms of Use／Cookies & storage 分开，补充实际数据存储、AI发送内容、维护者保留／删除管理、手动资料请求和当前功能边界；不编造服务商保存期限、真实退款／追踪或未发布尺寸。
- 页脚新增 Order help／Garment care 和独立法律／隐私链接。联系方式沿用后台设置并处理演示占位邮箱。
- 通知倒计时结束后180ms淡出再移除，保留4／5／8秒、暂停及减少动态效果处理。
- 93项浏览器检查覆盖九个页面的1440／390／320布局、导航、FAQ、旧链接、未知主题、登录未变和实际通知淡出；独立复核无阻塞问题。PHP／JS语法、原有测试另行验证。
- 本轮付款与导航仅分析和建议，未接入支付平台、修改数据库、改变导航模式、提交或部署。


## 2026-12-01｜Stripe Sandbox 结账

- 新增 `payment.example.php`、私有配置读取、仅测试密钥校验、固定 Stripe API、响应及签名验证；live key / live event 不被接受。私有付款配置加入 Git 和 SFTP 排除，并在 Apache 禁止直接读取。
- 新增独立 CLI 迁移 `database/migrations/20261201_payments.php`、付款结构定义和新版 schema。扩充待付款状态、付款引用、库存预留和购物车快照、Webhook 去重表；旧订单不删除。不自动运行任何数据库迁移。
- 结账在数据库事务中重新检查勾选商品、价格、优惠和库存并预留库存；Stripe 请求在事务外运行。创建请求使用稳定幂等键；结果不明时保留库存，查询确认后再结算或释放。
- 新增 Webhook `stripe-webhook.php`、支付结果页与状态轮询、未付款继续/刷新/取消、CLI 到期核对。只有服务端核实金额、币种、订单身份和付款结果后才确认订单，并只移除购买快照内的购物车项目。
- 顾客有待付款订单时购物车暂锁；drawer 和 checkout 提供继续付款入口。后台可核对或关闭未付款 checkout；Stripe 已付款订单不使用旧的模拟取消/删除动作，退款不在本轮实现。
- 部署工作流添加公开付款文件和测试；README 整合迁移、私有配置、Webhook、清理任务和 Sandbox 验收步骤；信息页更新付款与数据处理说明。
- 验证：API 45 项、schema 21 项、隔离事务及页面渲染 69 项检查通过；包括重复通知、过期与付款竞态、失败保留库存、已选项目移除、金额/币种/权限校验。原有 140 项回归加新增 135 项，共 275 项检查通过；70 个 PHP 文件 lint、付款 JavaScript 语法与 git diff --check 通过。独立审查发现的创建请求结果不明后重试释放库存问题，已先复现失败、补充持久 Creating / Recovering 状态修正并通过回归；复核未发现剩余重要问题。
- 尚未运行真实数据库迁移，未读取用户密钥，未连接真实 Stripe、上传或推送。需部署负责人配置并完成真实 Sandbox 验收。未启用时保留本地模拟付款。


## 2026-12-01｜修复 Stripe Endive Checkout 参数

- 根据真实 Stripe invalid_request_error 和官方迁移说明，将创建 Checkout Session 的 payment_method_types 改为 allowed_payment_method_types，保留仅卡付款限制。未更改 API 版本、密钥或数据库。
- 在隔离付款测试的假提供方加入 Endive 请求参数契约；旧代码先复现失败，修复后 API45、schema21、付款事务74 项检查通过，service PHP lint 通过。
- 本地修复需部署 app/stripe-service.php 后在 Sandbox 重测；未调用真实 Stripe 或部署服务器。


## 2026-12-01｜修复刷新时备用 UI 闪现

- 根因：目录筛选表单先内联显示再由 defer 脚本移入 dialog；Product Detail / New In 的原生下拉框在初始化完成后才换为尺码按钮，线上加载延迟时会出现备用布局首帧。
- 新增 app/ui-boot.php，在 catalog / product / newin 的 head 设置短暂首屏保护；只在相关区域初始化前隐藏备用布局，不改变现有字体、色系、最终排版或动效。DOMContentLoaded 立即揭示完成布局；无 JS 不启用保护，加载过慢 2.5 秒自动恢复备用表单，避免永久隐藏。index.php 引入该文件。
- 验证：旧版在延迟脚本测试中先复现失败；新版桌面1440和手机390共33项浏览器检查通过，覆盖延迟加载、初始化后的选品与drawer、筛选开合、横向溢出和无JS备用表单。未访问真实数据库。
- checkout、订单确认、登录和 Our Story 本轮仅提供参考与排版建议，未修改这些页面。部署需同时上传 index.php 和 app/ui-boot.php。


## 2026-12-01｜Checkout、订单确认、登录与 Our Story 排版

- 新增 app/checkout.php：60/40 桌面布局、手机上下排列，按 Contact / Delivery / Payment 分区，带商品缩略图的摘要、收起式优惠码和单一付款主按钮。Checkout 使用简洁品牌导航。保留原有动作、CSRF、checkout key、报价签名、地址字段、旧输入与错误处理、Stripe / 本地模拟选择。
- 新增 app/order-detail.php：按真实状态呈现标题、商品／地址／金额与折叠付款记录。Confirmed 不再暗示已运送；待付款提供继续付款入口；顾客归属检查、模拟订单取消与已完成评论入口保持原逻辑。
- 新增 app/auth.php 并调整 account 路由：保留现有图片，桌面图片与表单双栏、手机先表单后图片；统一字段层级，管理员入口改为次要文字链接。登录／注册字段、角色与校验规则未改。
- 新增 app/story.php：独立品牌故事、宽幅图片、短段落、品牌理念及系列入口，无 Information sidebar／帮助下拉框。帮助目录移除 Our Story，旧 help topic=about 仍能进入品牌故事。页脚分 About HIFIVE / Customer Care / Your HIFIVE，法律链接单列保留。
- 新增 assets/commerce.css，沿用现有字体、色系；更新 index.php、account.php、information.php、shop.php、shop-checkout.php，以及 README 设置说明。未修改密钥、付款事务、数据库或线上网站。
- Google 登录仅说明未来可行接入方式，本轮没有 OAuth 功能或不可用按钮。
- 验证：1440 / 390 / 320 宽度共136项浏览器检查通过，涵盖表单关联、签名字段、已选项目与总额、保存／新地址、优惠失败、迁移未就绪、空购物车／待付款、订单状态与所有权、角色、评论与取消、故事和帮助目录分离及横向溢出。已人工查看桌面／手机截图；原有11个测试套件共280项检查通过，改动PHP lint通过，独立代码审查未发现功能回退。浏览器使用隔离数据，未调用真实付款服务。


## 2026-12-01｜购物车、结账地址列表与完整需求检查

- 购物车drawer与备用完整购物车页共用cart-items.php、cart-summary.php；新增cart-page.php，shop-checkout.php改为明确路由入口，移除旧重复checkout布局。勾选、图片、规格、单价／行金额、可用数、数量更新与移除独立排列。drawer商品区单独滚动，底部总额和Checkout保持可见；手机／短屏可访问，Update／Remove触控高度44px。
- Checkout将保存地址下拉框替换为同一付款表单内的地址radio列表，显示标签、收件人、电话、完整地址和Default；选择直接随付款提交，不再先点Use address刷新。assets/checkout.js控制新地址字段的显隐、禁用和必填，切换保留已填内容。Account继续负责地址CRUD。
- address-fields.php保留其他页面必填校验默认值；保存地址存在且JS不可用时，新地址可选字段不施加邮编pattern，避免阻塞已选保存地址；JS选择新地址时恢复pattern，服务器仍验证新地址所有字段。已复现该边界失败并修复。ui-boot.php覆盖checkout初始地址布局，避免再次出现备用表单首帧闪现。
- README新增对照上传文件的22条FR、6条NFR矩阵、导航覆盖／例外、主要按钮显眼程度和改进优先级。明确缺项FR-R02、FR-C02、FR-SC05，Draft删除规则与FR-O03不一致，部分错误提示不足及真实并发／AI／云端迁移仍待验收。未把有代码等同于线上验收，也未自动实现所有缺项。
- 导航保留店铺完整导航、Checkout简洁导航、后台管理导航的现有分工；首页配送滚动条不强行复制到所有页面。
- 验证：181项浏览器检查覆盖桌面1440、手机390／320、短屏、无JS、数量／勾选响应和36条页面／管理分区路由；截图人工检查通过。原有11个套件280项检查、改动PHP lint和checkout.js语法通过；独立代码审查与邮编修复复核未发现阻塞问题。浏览器请求使用隔离数据，非真实后台写操作或线上AI／支付测试。
- 修改index.php、购物车／地址相关模板、drawers.css、commerce.css和说明；新增3个购物车模板与checkout.js。未改数据库、密钥、线上网站，未commit/push；无需新数据库迁移。

## 2026-12-01｜模块CRUD、商品搜索与购物车规格编辑

- 搜索：顶栏商品搜索弹窗、实时建议、键盘操作、独立无JS页面；增加search-service/API/dialog/page及search.css/js，目录复用安全查询条件。
- 购物车：增加同产品颜色／尺码及数量编辑、重复变体合并、库存及过期表单保护；Remove右对齐；共享drawer与完整页面模板。
- 推荐：勾选后自动显示目录互补推荐，可选AI异步优化；取消选择与关闭弹窗会作废旧响应。AI计算时释放会话锁，缓存写回前复核顾客及选择指纹。
- 顾客：后台新增／编辑／删除地址、默认地址维护和归属校验，订单地址快照保留。
- 评论：1–5星筛选、newest／highest／lowest排序和空结果提示，隐藏与删除评论不公开。
- 错误：优惠码原因细分，地址、优惠、数量、变体错误可定位字段／商品并聚焦；安全输出提示。
- 文档：更新README需求对照与六模块CRUD；按确认规则保留已取消模拟订单删除，Stripe付款记录保留，不新增Draft。
- 验证：新增search、customer-addresses、review-query、cart-edit、validation、recommendation-cache六个测试套件并加入CI；包含真实PHP会话缓存、SQLite事务及隔离浏览器检查。未调用真实AI／Stripe，未改生产数据。
- 部署：上传全部本批新增与更新app/assets/index.php；无需新数据库迁移，私有.local配置保留。未自动提交或上线。

## 2026-12-01｜购物车独立规格、分类图片文字与测试目录

- 购物车Colour和Size拆为独立选择；颜色联动尺码可用性，服务端按本人购物车产品解析组合并保留库存锁定／合并保护。
- 首页Women／Men／Kids文字移到图片内，白字配无边界渐变暗底；保留字体和响应式布局。
- 增加仅CLI可执行、可重复运行的推荐测试商品脚本：9件[TEST]商品，54个变体；不覆盖现有商品或库存。读取执行环境配置，部署不会自动写入数据库。
- 增加独立颜色／尺码解析与推荐测试目录回归；CI加入recommendation-demo套件。占位图复用现有资源。

- 实际执行结果：已向当前配置数据库新增9件测试商品（ID 10–18）、54个变体；初次新增成功。未修改原有商品。18个套件、35项购物车服务检查、13项测试目录检查通过，另有68项整合和12项本轮浏览器检查。

## 2026-12-01｜Chatbot先判断意图再推荐

- 增加assistant-intent.php本地中英文意图入口：问候、功能说明、无关／不明输入和不喜欢当前推荐分别回应，不盲目调用商品推荐。
- 明确选购请求先询问缺失的部门与衣服类型／场合；保留多轮偏好和购物车搭配上下文，普通聊天不修改偏好、不重复显示旧卡片。
- 初始3个Preset、部门快捷回答点击发送；沿用冷却、请求去重、CSRF和登录要求。状态文字改为Thinking，避免未查询商品时显示Finding pieces。
- 更新聊天内容、按钮状态、README和CI；新增assistant-intents.php测试，覆盖不调用推荐、追问、多轮、重置、购物车及渲染。未调用真实模型或改数据库。

## 2026-12-01｜Chatbot中文、英文及马来文意图

- 补充马来文问候、帮助、不喜欢、购物车搭配、部门、衣服类型、颜色、尺码、预算和场合的规范化；使用统一内部偏好筛选真实目录。
- 本地追问及确认信息可用三语回应，允许对话切换语言，部门快捷回答按当前语言显示。
- 非Preset完整句子同样处理；未识别内容请求补充，不触发无条件推荐或覆盖旧偏好。
- 扩展assistant-intents测试至49项，涵盖三语切换、马来文完整句子及无关／未知输入。无数据库迁移、无真实模型调用。

## 2026-12-01｜账号聊天历史、确认重启和拖拽浮窗

- 新增assistant_conversations表、可重复CLI迁移和账号归属／版本检查；确认重启归档当前对话，历史分页只读查看，退出登录后可恢复当前聊天。
- Restart加原生模态确认及安全取消；API也要求明确确认标记，阻止绕过前端直接重置。
- 默认文字按钮拖动后转小球，窗口标题栏可拖动，指针／触屏和键盘移动均限制在视口；支持按账号跨页保留位置和恢复右下角。
- 展开／关闭与拖动结束使用轻量动效，遵守prefers-reduced-motion。历史消息保留至100条上限，模型上下文仍限最近12条。
- 更新隐私／存储说明、README、CI及隔离数据库测试。无历史表时回退会话模式并明确提示；没有自动删除历史或调用真实AI。

- 实际执行：当前配置数据库历史表迁移成功；20个隔离测试套件通过，含24项历史检查，另有26项整合浏览器及5项触屏／键盘／短屏检查。代码写回本地，尚未提交或上线。

## 2026-12-01｜聊天版本冲突自动同步

- 复现同账号另一标签更新后，旧窗口发送会触发409和手动Refresh提示。
- 保留数据库版本保护；冲突后自动读取最新对话、保留草稿，不自动重发消息或归档。切回窗口／标签适时刷新当前对话。
- 同步失败保留手动Reload chat，避免重复提示Refresh chat文字。
- 验证9项隔离浏览器检查：外部更新、草稿保留、无自动重发、显式重试一次、冲突重启不自动归档、网络失败与恢复。未修改数据库或按钮hover风格。

## 2026-12-01｜统一按钮、尺码及左右箭头反馈

- 新增interactions.css并在顾客页面最后加载，统一主按钮、图标、链接及商品图的克制反馈。
- 商品详情／New In尺码加入悬停边框、选中状态和按压反馈；缺货保持禁用。
- 首页、照片及New In左右箭头按方向轻移，独立scale避免破坏原有定位。
- 支持触屏按压、键盘焦点及prefers-reduced-motion；字体、色系和业务逻辑保留。

## 2026-12-01｜前台Magazine与后台Bento响应式布局

- 新增responsive.css／js：统一4／3／2列商品网格、中间宽度导航、商品详情／New In／登录／结账的窄屏重排。
- 首页手机分类入口改为横向滑动；后台完整侧栏→图标栏→模态导航抽屉，保留12个原模块链接、View store和Log out。
- Dashboard模块网格、统计卡自适应；手机表格变带标签卡片，保留全部字段及操作，表单自然换行。
- 仅index.php加载新布局文件；业务PHP模板、文案、图片、表单字段及数据库保持原样。
- 331项隔离浏览器布局检查、20项缩放时表单／导航内容保留检查，以及PHP／JS语法检查通过。尚未提交或上线。

## 2026-12-01｜移除Discover与聊天工具栏、链接交互统一

- 移除首页侧边Discover入口。
- 聊天打叉改−收起，统一历史／恢复位置／重启／收起SVG图标及排列，清理重复副标题，不清除对话或移除历史／拖拽功能。
- 同类主按钮采用轻微上移反馈；文字链接、下划线操作、Information／Account侧栏、后台文字入口增加一致反馈，保留焦点、禁用、选中及危险状态。
- interactions.css扩展至后台，避免下划线边框与渐变叠出多条线。支持触屏及减少动态效果。
- 29项浏览器控件与链接检查通过；本轮不修改数据库或私有配置，尚未提交或上线。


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


## 2026-12-01｜修正 main 自动部署触发分支

- 发现本地 main 中 workflow 仍监听 testing；将 push 分支及 job 条件同时改为 main，显示名改为 Deploy main to alwaysdata，共享部署组名改为 alwaysdata-hifive。
- 保留现有测试、上传名单、Secrets、线上文件保护和数据库策略。
- 静态检查确认触发和任务条件一致；本批次未 commit/push，未执行 GitHub Actions 或线上部署。需要将此配置提交并 push 到 main 后生效。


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


### 产品独立编辑页与补货弹窗（2026-12-01）
- Add/Edit product 改为后台独立编辑视图，列表保留搜索与分页；主栏放基本资料、已有 Variant 图片及推荐标签，辅助栏放分类、价格和发布设置。手机单列，底部保存/取消随滚动保持可用。
- Variant 继续使用右侧 Drawer；图片仍按 Variant 保存，新增产品后继续进入款式/图片/库存设置。
- Add Stock 改为居中小弹窗，显示当前库存、输入数量及预计新库存；打开淡入+轻缩放，取消/Escape/遮罩及保存成功后淡出退出。补货校验、请求去重及失败保留原表单沿用原逻辑。
- 后台页面切换保留原 sidebar，表单验证失败不离开编辑视图；不修改数据库结构或付款流程。


## 2026-12-01｜精简用户 README

- 重写 README 为用户使用和必要安装设置指南，移除重复 UI 历史、内部实现细节及过时说明。
- 保留数据库、AI、Stripe、部署、升级与故障排查的必要步骤；补齐 payment.local.php，并按实际 workflow 明确 main 分支自动部署。
- 本轮仅修改 README.md 与 CHANGELOG.md，不修改代码、数据库或私人配置。
- 验证：核对配置模板、安装器、迁移文件和 workflow；检查本地文件链接与 Markdown 代码块。


### Dashboard overview and visualisation（2026-12-01）
- Overview uses four summary cards, a sales trend chart, current fulfilment tasks, the latest five orders and the five lowest-stock variants. Existing HIFIVE fonts, palette, navigation and administrative editors are retained.
- Sales periods: last 7 days, last 30 days (default), year to date. Sales include Paid / Simulated paid test orders, excluding Cancelled, Expired and PaymentFailed. Payment date is used where available, with order date as a legacy fallback. Totals include the stored order total, including shipping/discount effects; this is not profit. No expenses, visitor counts, growth percentages or targets are fabricated.
- Sales chart uses server-aggregated records and fills missing dates with zero. Hover/focus/click and a touch-accessible range control explore individual dates; arrow keys and a collapsible data table provide alternatives. Empty periods show an honest no-data state.
- Current workload and stock alerts are current totals, independent of the sales period. Customers shows total customer accounts plus registrations during the selected period. Status and restock links open existing management pages.
- Charts and cards use restrained entry motion, with reduced-motion support. Date range changes work with partial admin navigation and do not require external chart libraries or image downloads. Dashboard does not alter database records or payment processing.


### Reduced motion、危险操作与分页（2026-12-01）
- 检查 CSS、Hero/New In 自动轮播、滚动、光标、Drawer、弹窗、聊天等待和 Dashboard 动效。CSS 已有 reduced-motion 规则，主要 JavaScript 动画在创建前检查偏好；补充运行时切换为 reduce 时完成当前 Web Animations，避免动画继续播放。功能和反馈文字仍保留。
- 删除记录、移除项目、取消订单/未付款 checkout、恢复默认等危险操作使用深红色；确认弹窗的安全返回与危险确认分开，后台操作列及付款操作区增加分隔。普通取消编辑/关闭窗口保持中性；停用顾客仅在确认停用时采用危险确认颜色。
- 顾客 Catalogue 每页 12 件；后台 Products、Variants、Customers、Orders、Reviews、Promotions、Categories、Homepage banners 每页 20 条。使用 COUNT 和 LIMIT/OFFSET，底部显示页码、当前页、上一页/下一页及范围。首页/推荐/搜索建议仍是有意限制数量的预览，不增加无意义分页。
- 分页保留对应筛选/排序；更改 catalogue 排序或提交新筛选回第一页。非法/超范围页码安全修正；删除最后一页的记录后重新计算页数。后台常见写入返回保留分页/查询上下文。
- 测试使用隔离数据；不会通过这些界面测试删除真实顾客、商品或订单。没有新增数据库结构、外部依赖或真实付款。


### Navigation, authentication return and shopping state（2026-12-01）
- Normal customer sign-in still goes home; a sign-in required by a protected screen or shopping action returns to its validated internal destination. Registration/login switching preserves the customer return target. Admin authentication uses an administrator-validated target. External URLs, setup/API/auth loops and customer returns into admin screens are rejected.
- Product details and New In keep variant/colour/size/quantity (and product photograph where applicable) in per-tab sessionStorage for 30 minutes. Restored selections are checked against currently rendered stock and quantities are bounded; changed availability produces a review notice. Login never automatically repeats wishlist/cart/order/payment writes.
- Native browser page history is retained. Frontend history entries remember scroll position; admin pushState/popstate behaviour is kept. Catalogue product links include the originating filters/page, enabling Back to results as well as browser Back. Applied filters/sorts/pagination remain encoded in URLs.
- Logout clears this non-sensitive shopping UI state; cached pages from an older login state reload before being reused. Passwords, files, payment data and personal/address form drafts are not stored by this feature. Existing cart records and chat history stay server-side.
- Checkout remembers the selected saved-address ID and only restores an option rendered for the current account; new address text is not cached. Cart/payment/admin session-expiry links preserve the current screen as a return destination. Chat session-expiry feedback includes a sign-in link with the same return context. Missing/unavailable records still use existing ownership/stock checks. Full reloads or a new login can require selecting upload files again; no browser history mechanism bypasses server validation.

- Additional navigation checks: review sign-in returns to the product review anchor; admin order/detail, category/banner editing and customer-address returns retain their source list context.

- Login/register modes share a temporary history position; successful authentication replaces that gate, so Back does not reopen a completed login. Normal page links retain native history. Authentication uses one CSRF-checked request with no automatic retries; normal non-JS redirects remain available. Protected return destinations offer a public Continue browsing exit rather than redirecting guests in a loop.

## 2026-12-01 — Admin workspace and image entry points

- Grouped homepage/category banners/brand settings under Website content; renamed the stock entry Inventory.
- Linked product details to the same product's colours, images and stock, with consistent contextual navigation.
- Standardised admin cards, filters, form columns, upload fields and action spacing across desktop and mobile.
- Added local replacement-image previews that work after partial navigation; retained validation, stock handling, existing image data and reduced-motion behaviour.

## 2026-12-01 — Inline admin editors

- Replaced generic Add/Edit side drawers with adjacent list/editor columns; stacked editor first on narrow screens.
- Kept the dedicated product editor; placed variant, gallery and stock controls together.
- Removed generated floating Add buttons and aligned save controls within their forms.

## 2026-12-01 — Admin account menu and sidebar motion

- Replaced duplicate logout/view-store entries with a compact account dropdown.
- Kept logout confirmation, keyboard access, Escape and outside-click dismissal.
- Preserved multiple expanded sidebar groups during navigation; automatic expansion and manual collapse share smooth height motion and respect reduced motion.

## 2026-12-01 — Filter toolbar alignment

- Standardised top-level admin search/select toolbars, input widths and Search/Clear heights across pages.
- Aligned Add product with the desktop filter controls; used a deliberate stacked mobile layout.
- Preserved automatic product/banner selectors and inline list editors.

## 2026-12-02 — Authentication photography

- Replaced the shared sign-in/registration illustration with the supplied studio photograph. Preserved typography, overlay and responsive layout; centred the image crop.

## 2026-12-02 — Service section and footer hierarchy

- Added a warm grey homepage service section with three line icons, concise headings and supporting text.
- Changed the shared footer to charcoal with readable off-white text while preserving its link layout and underline interactions.
- Added restrained one-time service entry motion with reduced-motion support and a stacked mobile layout.

## 2026-12-02 — Light footer refinement

- Removed service icons and separators; centred three text-only promises with spacing between them.
- Used pale warm grey for services and warm white for the shared footer, with charcoal headings and readable grey supporting text.
- Preserved footer links, underline feedback, entry motion and mobile stacking.

- Swapped the two backgrounds: warm-white service section (#F7F6F2), pale warm-grey footer (#EAE7E1); layout and motion retained.

## 2026-12-02 — Google customer sign-in integration

- Added configurable Continue with Google on customer sign-in/register and explicit password-confirmed account linking in account details.
- Added an additive Google identity migration; retained existing password accounts and prevented automatic email-only merging or admin access through Google.
- Added state, nonce, PKCE, signed ID-token validation, one-use callback state, safe return destinations and session rotation.
- Added private auth configuration exclusions, deployment support and setup instructions. Live OAuth testing still requires the owner's Google credentials and redirect configuration; verification/recovery mail setup remains a separate pending step.

## 2026-12-02 — Gmail email verification and password recovery

- Added email-code verification before creating new email/password customers; preserved existing accounts and Google login.
- Added customer Forgot password → code verification → new password, one-use reset grants and invalidation of existing sessions.
- Added six-digit expiry/guess limits, resend cooldown, email/IP rate limits and generic account-recovery responses.
- Added encrypted email queue, CLI-only Gmail SMTP worker, additive migration, pinned PHPMailer 7.3.0 with license/source hashes and a private-config generator.
- Added responsive verification forms, paste/autofill input and resend countdown. Credentials, live migration, scheduler and real delivery still require owner setup; no live email is sent during tests.

## 2026-12-02 — Email setup diagnostics
- Added a CLI-only, read-only mail configuration check with masked PASS/FAIL output and environment-override hints; no credentials or raw errors are displayed.

## 2026-12-02 — Account UI, input validation and saved items

- Added Google's official logo to Continue with Google and consistent customer/admin auth photo geometry.
- Fixed notification header measurement when admin markup loads after the motion script.
- Added fixed +60 phone controls and canonical server-side storage across customer/admin/address forms.
- Unified new-password confirmation and stronger length rules, added admin-customer password confirmation and protected profile email changes.
- Made Google binding status and confirmed password recovery available from account details.
- Removed unrelated account sidebar from the standalone Wishlist page; retained async saved-item interactions.

## 2026-12-02 — Navigation text and editable detail photos

- Increased desktop navigation to 14 px without shrinking mobile drawer links.
- Added Edit photo to the product detail gallery, optional replacement uploads, product-bound validation and context-preserving saves/deletes.
- Corrected native file-button height/padding across customer and admin upload fields.

- Updated the footer to a restrained top-to-bottom warm-white/stone gradient, retaining the existing text, layout and link interactions.


Orders: add All / To pay / In progress / Completed / Cancelled categories with counts and pagination. Pending-payment bags remain visible read-only; existing payment and inventory guards are retained.


2026-12-04 — Add first-visit necessary-storage notice, semantic status badges, protected admin stock notification bell, single-category sidebar collapse, newest-first bag rows, debounced quantity saving, live stock warnings and idle refresh. Preserve checkout stock locks and pending-payment read-only bag.


2026-12-04 — Centre the cookie notice at the bottom; suppress it on its information page without recording acknowledgement. Extend status badges to catalogue, inventory, reviews, customer history and payment records; display readable payment-status labels.


2026-12-07 — Add Card + FPX support for new Stripe test orders after an additive database migration. Snapshot the allowed methods on each order so legacy pending retries stay card-only. Preserve payment verification, stock reservations, cancellation and idempotency. Update checkout wording and setup steps; courier integration unchanged.
