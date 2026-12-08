# HIFIVE 使用与安装指南

HIFIVE 是服装店课程项目，支持商品浏览、购物车、订单、评论及服饰推荐。付款使用模拟流程或 Stripe 测试模式，不收取真实款项。

- **直接使用网站**：[hifive.alwaysdata.net](https://hifive.alwaysdata.net/) — 无需安装 XAMPP。
- **本地运行**：按下面的安装步骤设置。
- **查看修改记录**：[CHANGELOG.md](CHANGELOG.md)。

## 1. 网站怎么用

### 顾客

1. 注册或登录顾客账号。
2. 在 **Shop all** 浏览／搜索商品，选择颜色、尺码和数量。
3. 加入购物车，勾选需要购买的商品，再进入 Checkout。
4. 选择送货地址、输入优惠码（如有），核对金额并完成测试付款。
5. 在 **My orders** 查看订单及付款记录；完成购买后可提交评论，并可附上一张 JPG、PNG 或 WebP 照片（最多 5 MB、1600 万像素）。

爱心用于收藏商品。登录后，右下角 **Style assistant** 可提供服饰推荐；购物车中的搭配推荐需要先勾选商品。

### 管理员

从登录页的 **Admin** 入口登录后台。

| 后台页面 | 用途 |
|---|---|
| Products | 新增／编辑商品、搜索、发布／隐藏。新增后继续添加款式和图片。 |
| Colours, images & stock | 管理颜色、尺码、SKU、商品图片及库存；用 **Add Stock** 补货。 |
| Promotions | 创建及管理优惠码、有效日期和最低消费。 |
| Customers | 查看顾客资料、地址及订单，管理账号状态。 |
| Orders | 查询订单、查看付款记录及更新处理状态。 |
| Reviews & ratings | 查询、隐藏或恢复评论。 |
| Homepage content／Categories／Banners | 修改首页、分类和横幅内容。 |
| Brand settings | 修改品牌及联系资料。 |

上传图片支持 **JPG、PNG、WebP，单张最多 5 MB**。有购买历史的商品／款式应停用；有订单的顾客不能直接删除。

## 2. 本地安装

需要 **PHP 8.2+、MariaDB 10.4+（兼容 MySQL）**。可使用 [XAMPP](https://www.apachefriends.org/)；本项目不需要 npm 或 Composer。

**以下步骤只适用于新安装。已有数据库请看第 6 节，不要重新运行 setup。**

1. 将项目放到 `C:\xampp\htdocs\Fashion`，确认该目录直接包含 `index.php`。
2. 在 XAMPP 启动 **Apache** 和 **MySQL**。
3. 复制 `config.example.php`，改名为 `config.local.php`，填写数据库连接。例如本地默认设置：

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

   使用新的数据库名称，避免覆盖已有资料。数据库有设置密码时，填写实际密码。

4. 浏览器打开 `http://localhost/Fashion/setup.php`，创建管理员账号，密码长度为 **10–72 个字符**。
5. 安装成功后，打开 `http://localhost/Fashion/`。另外注册顾客账号测试购物流程。

安装会建立数据表、示例资料和 `.installed` 安装锁。不要双击 PHP 文件，也不要使用 VS Code Live Server 运行项目。

## 3. 配置文件

`.example.php` 是模板；复制为 `.local.php` 后，填写当前环境的真实设置。

| 模板 → 私人配置 | 用途 |
|---|---|
| `config.example.php` → `config.local.php` | 数据库连接，必须配置。 |
| `ai.example.php` → `ai.local.php` | 外部 AI，按需配置。 |
| `payment.example.php` → `payment.local.php` | Stripe 测试付款，按需配置。 |

**不要提交 `.local.php` 或密钥到 GitHub。** 本地和线上分别设置；队友拉取代码后，需要自己的配置。访问同一个线上网站则使用服务器上的配置。

如果保留 `getenv('FASHION_AI_KEY')` 等写法，括号里是环境变量名称；密钥要在对应环境变量中设置。也可以在私人 `.local.php` 中直接填写密钥。

## 4. 启用 AI（可选）

1. 复制 `ai.example.php` 为 `ai.local.php`。
2. 将 `enabled` 设为 `true`，填写服务商提供的 `endpoint`、`api_key` 和 `model`。
3. 如需购物车使用模型推荐，将 `cart_ai_enabled` 设为 `true`。
4. 确认 PHP 已启用 `curl`，然后用顾客账号登录测试。

`endpoint` 必须是兼容 Chat Completions 的 HTTPS API 地址，不是服务商首页；模型需支持项目使用的 JSON 输出及请求参数。

未配置或调用失败时，系统可使用商品规则推荐。**Catalogue rules 不代表 AI 模型连接成功。** 请先准备已发布、有库存、分类和标签准确的商品。

## 5. 启用 Stripe 测试付款（可选）

未启用 Stripe 时使用模拟付款。启用步骤：

1. 在 [Stripe Dashboard](https://dashboard.stripe.com/) 使用 Sandbox／测试环境，取得服务端测试密钥；不要使用 live key。
2. 创建 Webhook，地址为 `https://你的域名/stripe-webhook.php`，订阅：
   - `checkout.session.completed`
   - `checkout.session.expired`
   - `checkout.session.async_payment_succeeded`
   - `checkout.session.async_payment_failed`
3. 复制 `payment.example.php` 为 `payment.local.php`：将 `enabled` 设为 `true`；`api_key` 填服务端测试密钥；`webhook_secret` 填该 Webhook 的 `whsec_...`；`public_url` 填网站根地址。
4. 在主机设置每 5 分钟执行的定时任务，用于核对过期付款及库存预留：

   ```sh
   php /home/hifive/www/fashion/app/tasks/reconcile-payments.php
   ```

   路径按实际部署位置修改。

5. 完成一次测试付款，再检查 **My orders** 中的订单及付款状态。[Stripe 测试资料](https://docs.stripe.com/testing)

Webhook 需要公开 HTTPS 地址；本地测试需要转发工具。已有旧数据库时先完成对应升级。已付款 Stripe 订单保留记录，本项目未实现 Stripe 退款。

## 6. 更新、部署与备份

### 更新已有安装

- 更新前备份 **数据库、uploads 图片、私人配置及 `.installed`**。
- 更新代码时保留服务器上的 `config.local.php`、`ai.local.php`、`payment.local.php`、`.installed` 和 `uploads/`。
- 不要重新导入 `database/schema.sql` 或重跑 setup；界面修改通常不需要数据库升级。
- 只有缺少功能表／字段时，才在备份后执行对应升级，先确认配置连接的是目标数据库：

  | 升级内容 | 文件／执行方式 |
  |---|---|
  | 基础功能及优惠 | PHP CLI 执行 `database/migrations/20261120_features.php` |
  | 补货记录 | 在目标数据库导入 `database/migrations/20261129_inventory_restocks.sql` |
  | Stripe 付款 | PHP CLI 执行 `database/migrations/20261201_payments.php`（需先有基础功能表） |
  | 评论照片 | PHP CLI 执行 `database/migrations/20261201_review_photos.php`，并为站点启用 PHP GD（支持 JPEG、PNG、WebP）及 Fileinfo。图片存在数据库中，审核隐藏评论也会隐藏其照片。 |
  | 管理员回复评论 | 在现有站点数据库通过 phpMyAdmin 导入 `database/review-replies.sql`。每条公开评论可有一条可选的 HIFIVE 回复。 |
  | 聊天历史 | PHP CLI 执行 `database/migrations/20261201_assistant_history.php` |

  在项目根目录执行。本地 PHP CLI 示例：`C:\xampp\php\php.exe database/migrations/20261201_payments.php`。新版全新安装已包含这些表。

### 部署到 alwaysdata

1. 在 [alwaysdata 后台](https://admin.alwaysdata.com/) 建立数据库，并在服务器的 `config.local.php` 填写云端连接资料。
2. 用 FileZilla 通过 **SFTP、端口 22** 连接；Host 和账号使用后台 SSH/SFTP 显示的资料。
3. 将应用文件上传到网站目录，例如 `/home/hifive/www/fashion/`，包括 `app/`、`assets/`、`database/`、根目录 PHP 文件及 `.htaccess`。迁移已有网站时，另外复制上传图片、私人配置和安装锁。
4. 在 **Web → Sites** 将网站设为 PHP，Root directory 指向直接包含 `index.php` 的目录，并启用 HTTPS。
5. 确认 PHP 支持 `pdo_mysql`、`curl`、`mbstring`、`fileinfo`。上传配置建议至少为 `upload_max_filesize = 5M`、`post_max_size = 16M`。
6. 打开线上网址，检查登录、图片和结账；新安装才运行 setup，已有网站使用原账号登录。

### GitHub 自动部署

当前 workflow 在 **push／合并到 `main`** 后部署；本地保存或只 commit 不会上线。仓库负责人需先配置 Actions Secrets：`ALWAYSDATA_HOST`、`ALWAYSDATA_USER`、`ALWAYSDATA_PASSWORD`、`ALWAYSDATA_PATH`、`ALWAYSDATA_KNOWN_HOSTS`（已核对的服务器主机公钥）。

在 GitHub **Actions** 查看部署结果。自动部署不上传私人配置或上传图片，也不执行数据库升级。**GitHub 同步代码，不同步数据库资料。**

## 7. 常见问题

| 问题 | 处理方法 |
|---|---|
| localhost 打不开 | 启动 Apache；确认项目目录及网址正确。 |
| 无法连接数据库 | 本地启动 MySQL，核对 `config.local.php`；线上使用云端数据库资料。 |
| `An administrator already exists`／一直进入 setup | 不要重装。确认连接到原数据库，并恢复原 `.installed` 安装锁。 |
| `Database upgrade required` | 备份后执行对应 migration，不要导入新安装用的 schema。 |
| 线上显示默认欢迎页／404 | 检查网站根目录是否直接包含 `index.php`，以及是否存在默认 `index.html`。 |
| 修改后线上没有变化 | 确认已上传，或 `main` 的 Actions 部署成功，再强制刷新浏览器。 |
| 图片上传失败 | 使用 JPG／PNG／WebP，单张不超过 5 MB；检查 uploads 写入权限和 PHP 限制。 |
| AI 没有模型推荐 | 核对 enabled、API 地址、密钥、模型权限及服务商额度；检查是否有符合条件的库存商品。 |
| 付款一直 Pending | 检查测试密钥、Webhook 和定时任务；先用 Refresh payment status 核对，不要重复建立订单。 |

详细修改历史见 [CHANGELOG.md](CHANGELOG.md)；需要了解代码结构时，可阅读 [代码说明](docs/CODE-WALKTHROUGH.md)。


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

### Admin image management

- **Products**: edit details, then use the product navigation to open its colours, images and stock. New products are saved before their first variant/photo is added.
- **Inventory**: choose a product to manage its size/colour variants and add stock. Main photos are stored on variants; model/detail photos use the product gallery. This does not change existing stock or image associations.
- **Departments & categories**: category records and homepage department-card images.
- **Website content**: Homepage content, Category page banners and Brand settings are grouped together. Brand settings updates text/contact details; the logo/favicon remain website assets.
- Image fields show a local preview when a replacement is selected. The preview is not saved until the form succeeds. Empty optional image fields retain existing photos. Supported uploads remain JPG, PNG and WebP up to 5 MB.
- Shared admin spacing, responsive form columns and 44 px controls apply to existing functions, including editor drawers. Labels remain visible; longer text fields span the form width.

Admin Add/Edit forms (variants, gallery, categories, homepage banners, promotions and customers) now remain beside their lists on wide screens, with the editor above the list on narrower screens. Forms can still be collapsed. Add product retains its dedicated editor. Stock additions retain their existing validation and request protection.

Admin account actions are grouped under the user icon/name at the top right. View store and confirmed logout are available there. Sidebar groups may remain open together; changing modules opens the current group without collapsing other groups. Expand/collapse uses the shared reduced-motion-aware transition.

Admin filter toolbars use aligned 48 px inputs, Search/Clear actions and the product creation action. Search fields have a bounded desktop width. Small screens stack fields above the actions; automatic selectors retain their immediate-update behaviour.

The homepage service section uses a warm-white background and three text-only service promises above the shared pale warm-grey footer. Mobile stacks the promises vertically. Entry motion runs once and respects reduced motion; footer links retain underline feedback and stable text colour.

### Continue with Google — setup

The customer sign-in and registration screens now share a Google button. It remains disabled until configuration and the identity table are present; the current password login remains available. Admin sign-in is separate.

1. Back up the database. In phpMyAdmin, select the existing website database, then run `database/migrations/20261202_google_auth.sql`. It adds only the Google identity table and does not rewrite existing accounts.
2. Open https://console.cloud.google.com/ and choose/create a project. In Google Auth Platform configure Branding, Audience and an OAuth client of type **Web application**. While the app is in testing, add your test users.
3. Add an **Authorized redirect URI** exactly matching the site, including its path and query: `https://YOUR-SITE/index.php?page=google_callback`. For XAMPP add `http://localhost/Fashion/index.php?page=google_callback`. Each device/site must use its own configured base URL; do not put localhost in the online configuration.
4. Copy `auth.example.php` to **auth.local.php** on each server. Set `base_url` to the actual project URL without `/index.php`, `google_enabled` to true, and fill in the OAuth client ID and secret. Keep secrets out of Git, screenshots and chat. The environment-variable expressions can remain; literal private values may be used as their fallbacks.
5. Deploy code, `auth.example.php` and the migration; configure **auth.local.php** manually on the server. Automatic deployment excludes private configuration. PHP needs cURL and OpenSSL with working certificate trust.
6. Test a new Google customer, an existing linked account, cancellation, expired/replayed callback, incorrect state and a disabled customer. Check that login returns to the selected product/checkout without resubmitting a purchase.

An existing email/password account is never merged solely because the email matches. Sign in with the current password, open **My account → Details → Google sign-in**, confirm that password and explicitly link Google. Google identities are matched by Google's stable subject ID, not email. New Google-created accounts have no known local password; use Google to sign in. Email verification/password recovery uses the separate Gmail SMTP setup below; Google setup alone does not enable it.

Official reference: https://developers.google.com/identity/openid-connect/openid-connect

### Gmail verification codes and password recovery

This is separate from Google OAuth. The Gmail app password is for SMTP only, never the OAuth client secret. Email verification is disabled by default until its database tables, private config and worker are ready. Existing accounts continue to sign in; enabling verification changes new email/password signups only. Google signups already provide a verified Google email.

1. Back up the existing database. Select it in phpMyAdmin and run `database/migrations/20261202_email_auth.sql`. This adds four tables and does not delete users or modify existing passwords.
2. Create private configuration locally with `C:\xampp\php\php.exe database\create-auth-config.php`, or on the server with `php /home/hifive/www/fashion/database/create-auth-config.php` (adjust the actual path). It generates a random encryption key and never replaces an existing `auth.local.php`. If you already configured Google there, copy only the missing email keys from `auth.example.php` and generate an independent secret with `php -r "echo bin2hex(random_bytes(32));"` on your own computer. Do not share that output. Keep the key stable and back it up privately.
3. Edit the private **auth.local.php**, retaining any Google settings:

```php
'email_enabled' => true,
'email_secret' => 'KEEP_THE_RANDOM_KEY_CREATED_BY_THE_HELPER',
'smtp_username' => 'YOUR_DEDICATED_ACCOUNT@gmail.com',
'smtp_password' => 'YOUR_GMAIL_APP_PASSWORD',
'smtp_from' => 'YOUR_DEDICATED_ACCOUNT@gmail.com',
```

The generated helper fills the real `email_secret`; do not replace it with the placeholder above. Existing `getenv(...) ?: 'fallback'` expressions may remain: enter the value in the private fallback, or configure the environment variable. Use the same Gmail for username and From. SMTP is pinned to `smtp.gmail.com:587` with STARTTLS, certificate verification and PHPMailer 7.3.0. PHP needs OpenSSL. Never commit the private file, app password or encryption key; automatic deployment excludes auth.local.php and does not synchronise it between machines.

4. Configure **alwaysdata → Scheduled tasks → Run command**, every **1 minute**:

```text
php /home/hifive/www/fashion/database/send-auth-mail.php
```

Use SSH user `hifive` and adjust the directory to your real deployment. Ensure the CLI PHP is compatible with the website (PHP 8.1+). No credentials belong in the scheduled command. Do not use “Access URLs”: the worker is CLI-only. Each computer/site using a different database needs its own worker. If sharing one database, all workers must use the same encryption key; preferably run one scheduled worker for that database.

5. For localhost, run `C:\xampp\php\php.exe database\send-auth-mail.php` after requesting a code, or schedule that command once per minute. Without the worker, emails remain queued. Output contains only delivered/skipped/failed counts, never addresses, codes or credentials. Check the Gmail sent folder, destination inbox and spam folder; a successful SMTP handoff does not guarantee inbox delivery.
6. Test signup → request → receive → wrong code → correct code → account created, and forgot password → code → choose password twice → sign in. Also test expiry, resend cooldown, old-code replay, five wrong attempts, an inactive account and an unknown email. After password recovery, other sessions are invalidated and a notification email is queued.

Rules: six digits, 10-minute code lifetime, five guesses per code, 60-second resend cooldown, five sends per email/hour and 30 per IP/hour. Verify attempts are also limited per IP. Resend invalidates the old challenge; it does not bypass the hourly limit. Codes and pending signup data are protected in storage; queued messages are encrypted. Old/revoked/used jobs are skipped, failed deliveries retry up to three times, and expired records are cleaned by the worker. Public recovery messages remain the same for known/unknown emails, and recovery does not automatically sign in or expose delivery state.

New passwords require at least 15 characters and at most 72 UTF-8 bytes; existing passwords remain usable for sign-in. Accounts created by Google can use email recovery to set a local password. Public recovery is for customers; administrators are not recoverable through the customer form. Reset codes are bound to the browser session that requested them: read the email on any device, but enter the code in the requesting browser. New address text, passwords, app passwords and verification codes are not saved in browser storage.

Do not enable this on the live site until the worker can deliver a real test email. Secrets are not needed in chat. During development use the test fixtures; never expose a “show OTP” endpoint or leave verification codes in logs.

Email setup diagnostics: run php database/check-auth-config.php from the project directory. It is CLI-only and reports configuration/database PASS or FAIL without printing email addresses, secrets or raw exception messages. It does not connect to SMTP or write data. Use the copy on the server when troubleshooting the online site.

### Account and form refinements

- Customer/admin auth photographs share a fixed 760 px desktop height (300 px on mobile), independent of form length. Continue with Google includes Google's official colour logo asset from https://developers.google.com/identity/branding-guidelines.
- Phone inputs show a fixed +60. Local 0-prefix and 60/+60 pastes are normalised, then stored as +60 followed by 8–10 national digits. This checks format/length, not ownership or carrier allocation. Profile phone remains optional; shipping phone remains required. Existing stored numbers are not bulk-migrated.
- New passwords (signup, reset and admin-created customers) require at least 15 characters, matching confirmation, and at most 72 UTF-8 bytes for the current bcrypt implementation. Existing passwords remain usable for sign-in. Spaces/paste are permitted; common/repeated examples are rejected. Reset cannot reuse the current password.
- Changing a profile email requires confirmation of the new email and the current local password; ordinary name/phone edits do not. Google-only customers can use password recovery first to establish a local password.
- Account details always shows Google linking state, including unavailability before OAuth is configured, and a confirmed password-reset action. Starting profile recovery signs out the current browser after a code has been queued.
- Wishlist is a standalone saved-items page without account navigation. Admin notifications are measured against the rendered header so they do not obscure the account menu.

Desktop top navigation uses 14 px text. Product-detail photos can be replaced under Products → Colours, images & stock: use Variant Edit for the main colour image, or Product gallery → Edit photo for model/detail images. Gallery edits retain the existing photo if no replacement file is selected and return to the same product; JPG/PNG/WebP and 5 MB validation remains. Native upload fields now include enough internal spacing for a 44 px file button on all pages.


Customer orders use status tabs. To pay resumes pending checkout; successful payment stays In progress until fulfilment is completed. Cancelled includes cancelled, expired and failed payments, with the exact status shown in each row. During pending payment the bag remains visible read-only; manage or cancel the pending payment before editing it.


Store interaction rules: necessary-cookie notice is remembered per browser for one year; no optional tracking is enabled. Status badges retain text with semantic colours. Admin stock bell refreshes every 60 seconds while visible and after admin navigation. Low-stock thresholds come from each active variant. Cart initially added rows show newest first (quantity changes or repeat additions to an existing row keep its position); quantities save automatically after 450 ms, with server validation and rollback on failure. Stock refreshes every 30 seconds while the bag is open and idle, and on returning to the tab. Adding to the bag does not reserve stock. Combined search filters need Search / Apply; standalone selectors update immediately. Only one admin navigation category expands at a time.


The necessary-storage notice is centred at the bottom and hidden on the Cookies & storage information page. Reading that page does not acknowledge the notice. Status colours also cover product visibility, featured products, variant disabled/low/out-of-stock states, review publication, customer order history and payment records.


### Card and FPX test checkout
1. In phpMyAdmin select the website database, then import `database/migrations/20261207_payment_methods.sql`. It adds one nullable snapshot field and preserves existing orders. Fresh installations already include this field in schema.sql.
2. Upload/deploy the new public code. Existing payment.local.php and Stripe keys stay unchanged. Without the migration, checkout safely stays card-only.
3. In the correct Stripe sandbox open https://dashboard.stripe.com/settings/payment_methods and enable eligible Card / FPX options. Stripe decides which enabled methods are eligible for the MYR checkout. Apple Pay / Google Pay depend on Stripe settings, account, browser and device; the website does not promise they will appear.
4. Start a new checkout. Existing sessions/orders keep their original method set; create a fresh order to test new options. Use the FPX sandbox approval/rejection flow rather than real bank credentials. Confirm approved payment moves the order to Confirmed and removes only purchased cart items; an unpaid or abandoned return must remain unpaid. Verify duplicate callbacks do not deduct stock twice.
5. Stripe verified session/payment status remains authoritative. The payment record identifies the provider as Stripe test; it does not claim which specific bank/card/wallet was used. Live payments are still rejected. No courier API or shipping behaviour is changed.
