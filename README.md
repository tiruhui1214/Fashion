# HIFIVE User and Installation Guide

HIFIVE is a fashion storefront course project with product browsing, a shopping cart, orders, reviews, and outfit recommendations. Checkout uses simulated payments or Stripe test mode.

- **Visit the store** at [hifive.alwaysdata.net](https://hifive.alwaysdata.net/).
- **Run locally** with the instructions below.
- See the [changelog](CHANGELOG.md), [design guidelines](DESIGN.md), and [code walkthrough](docs/CODE-WALKTHROUGH.md).

## 1. Using the store

### Customers

1. Register or sign in.
2. Open **Shop all**, find a product, and choose its colour, size, and quantity.
3. Add it to the bag, select the items to purchase, and open **Checkout**.
4. Choose a delivery address, enter any promotion code, review the total, and complete a test payment.
5. Check orders and payments under **My orders**. When an order is **Completed**, you can review its products.

Use the heart to save products. After signing in, open **Style assistant** from the bottom-right corner. Select items in the bag to see complementary product recommendations.

#### Write or replace a review

1. Open **My account → My reviews → Ready to review** and select **Write a review** beside the product.
2. Choose 1–5 stars, write a comment and submit. You can attach one JPG, PNG or WebP photo up to 5 MB and 16 megapixels.
3. Find your review under **Submitted reviews**. To correct a published review, edit it on the product page.
4. To start over, remove your review. If the product is still available in the catalogue, return to **Ready to review** and select **Write a review** again.

You can have one active review per product. Removed reviews no longer count towards the public rating. If an administrator hid your previous review, its replacement stays private until approved.

### Administrators

Use the **Admin** entry on the sign-in page.

| Screen | Purpose |
| --- | --- |
| Products | Create, edit, search, publish, or hide products. Add variants and images after creating a product. |
| Colours, images & stock | Manage colours, sizes, SKUs, photos, and inventory. Use **Add Stock** to replenish inventory. |
| Promotions | Manage promotion codes, valid dates, and minimum spend. |
| Customers | View profiles, addresses, and orders, and manage account status. |
| Orders | Search orders, view payment records, and update order status. |
| Reviews & ratings | Filter reviews by visibility, check removed reviews, reply to published reviews, and hide or restore reviews. |
| Homepage content, Categories, and Banners | Manage homepage, category, and banner content. |
| Brand settings | Update brand and contact details. |

Image uploads accept JPG, PNG, and WebP up to 5 MB per image. Deactivate products or variants with purchase history. Customer accounts with orders cannot be deleted directly.

## 2. Local installation

Use PHP 8.2+ and MariaDB 10.4+ (MySQL compatible), for example through [XAMPP](https://www.apachefriends.org/). npm and Composer are not required.

1. Place the project in `C:\xampp\htdocs\Fashion`. It should contain `index.php` directly.
2. Start **Apache** and **MySQL** in XAMPP.
3. Copy `config.example.php` to `config.local.php` and enter the database connection details. Typical local values are host `127.0.0.1`, port `3306`, and username `root`. Use a new database name for a fresh installation and enter the actual password if one is set.
4. For a fresh installation, open `http://localhost/Fashion/setup.php` and create an administrator. Enter the same password twice. Use 8–72 characters with uppercase and lowercase English letters and a symbol. Digits are optional. Do not use spaces.
5. Open `http://localhost/Fashion/` and register a separate customer account to try shopping.

Setup creates tables, sample records, and the `.installed` marker. Serve PHP through Apache. For an existing installation, follow section 6.

## 3. Configuration files

| Template | Private copy | Purpose |
| --- | --- | --- |
| `config.example.php` | `config.local.php` | Database connection. Required. |
| `ai.example.php` | `ai.local.php` | External AI. Optional. |
| `payment.example.php` | `payment.local.php` | Stripe test checkout. Optional. |

Configure local and hosted copies independently. Keep `.local.php` files and secrets outside Git. In expressions such as `getenv('FASHION_AI_KEY')`, the argument is the environment variable name. Set the value in the environment or in the private configuration file.

## 4. AI setup

1. Copy `ai.example.php` to `ai.local.php`.
2. Set `enabled` to `true` and enter the provider's `endpoint`, `api_key`, and `model`.
3. Set `cart_ai_enabled` to `true` if the cart should use the model.
4. Enable PHP `curl` and verify the feature with a customer account.

Use a Chat Completions compatible HTTPS endpoint and a model supporting the project's request parameters and JSON output. Publish in-stock products with accurate categories and tags. The **Catalogue rules** label indicates the fallback, which works without a successful model call.

## 5. Stripe test checkout setup

1. Get a server-side test key from the [Stripe Dashboard](https://dashboard.stripe.com/) in Sandbox.
2. Set up a webhook at `https://your-domain/stripe-webhook.php` for these events:
   - `checkout.session.completed`
   - `checkout.session.expired`
   - `checkout.session.async_payment_succeeded`
   - `checkout.session.async_payment_failed`
3. Copy `payment.example.php` to `payment.local.php`. Set `enabled` to `true`, put the test key in `api_key`, enter the webhook's `whsec_...` value in `webhook_secret`, and set `public_url` to the site root.
4. Schedule payment reconciliation every five minutes. Adjust the path for your deployment.

   ```sh
   php /home/hifive/www/fashion/app/tasks/reconcile-payments.php
   ```

5. Complete a test payment and check the order and payment status in **My orders**. See [Stripe test data](https://docs.stripe.com/testing).

Webhooks require a public HTTPS endpoint. Local testing requires forwarding. Apply the relevant migrations to older databases. The application retains paid Stripe orders and has no Stripe refund workflow. It uses simulated checkout when Stripe is disabled.

## 6. Updates, deployment, and backups

Back up the database, `uploads/`, private configuration, and the `.installed` marker. Preserve these during updates. Apply only migrations needed by the target database. Use `database/schema.sql` and setup for fresh installs.

| Update | How to apply |
| --- | --- |
| Core features and promotions | Run `database/migrations/20261120_features.php` with PHP CLI. |
| Stock replenishment | Import `database/migrations/20261129_inventory_restocks.sql`. |
| Stripe payments | After the core features migration, run `database/migrations/20261201_payments.php` with PHP CLI. |
| Review photos | Run `database/migrations/20261201_review_photos.php` with PHP CLI and enable PHP GD with JPEG, PNG, and WebP support, plus Fileinfo. Photos are stored in the database and follow review visibility. |
| Admin review replies | Import `database/review-replies.sql` via phpMyAdmin. Each public review can have one optional HIFIVE reply. |
| Review resubmissions | For existing stores, follow [Enable replacement reviews](#enable-replacement-reviews). Fresh installations already include this update. |
| Chat history | Run `database/migrations/20261201_assistant_history.php` with PHP CLI. |

Run CLI commands from the project root. Example: `C:\xampp\php\php.exe database/migrations/20261201_payments.php`.

### Enable replacement reviews

**Store maintainers only.** If customers see “Replacement reviews are not available yet”, check the database used by that store. Uploading the PHP files alone does not upgrade an existing database.

1. Back up the database. In phpMyAdmin, select the store database, open **SQL** and run these read-only checks.

   ```sql
   SHOW COLUMNS FROM reviews LIKE 'active_review';
   SHOW INDEX FROM reviews;
   ```

2. Skip the update if the generated column exists, the unique index `reviews_one_active` covers `user_id`, `product_id`, `active_review` in that order, and no unique index remains on just `user_id` and `product_id`. This also applies if you already upgraded manually.
3. For an older database without the column or new index, check that `config.local.php` points to the intended database. From the project folder, run **one** command for your environment. Do not import the PHP file into phpMyAdmin.

   - XAMPP PowerShell: `C:\xampp\php\php.exe database/migrations/20261211_review_resubmissions.php`
   - Hosting terminal over SSH: `php database/migrations/20261211_review_resubmissions.php`

4. Look for `Review resubmissions ready. Existing reviews preserved.` Repeat the checks in step 1. The update changes the existing `reviews` table and keeps previous reviews.

If the column exists without the new index, or the command fails, stop and ask the database maintainer to inspect the table before retrying. Do not reinstall the store.

### Deploy to alwaysdata

1. Create a database in the [alwaysdata admin panel](https://admin.alwaysdata.com/) and configure `config.local.php` on the server.
2. Connect with FileZilla over SFTP, port 22. Use the host and username in the SSH/SFTP settings.
3. Upload the application to the site directory, such as `/home/hifive/www/fashion/`, including `app/`, `assets/`, `database/`, root PHP files, and `.htaccess`. When migrating a store, copy uploads, private configuration, and `.installed` as well.
4. Under **Web → Sites**, choose PHP, set the root directory to the folder containing `index.php`, and enable HTTPS.
5. Enable `pdo_mysql`, `curl`, `mbstring`, and `fileinfo`. Set `upload_max_filesize = 5M` and `post_max_size = 16M` or higher.
6. Verify sign-in, images, and checkout at the live URL.

### Automatic deployment from GitHub

Push or merge to `main` to trigger deployment. Configure the repository's Actions secrets `ALWAYSDATA_HOST`, `ALWAYSDATA_USER`, `ALWAYSDATA_PASSWORD`, `ALWAYSDATA_PATH`, and `ALWAYSDATA_KNOWN_HOSTS` (the verified server host key). Check the run in GitHub **Actions**. Apply database migrations separately in the target database. Private configuration and uploaded images stay on the server.

## 7. Troubleshooting

| Issue | Action |
| --- | --- |
| Local site does not open | Start Apache and check the project path and URL. |
| Database connection fails | Start MySQL locally and verify `config.local.php`. Use the hosted database details on alwaysdata. |
| Setup reports an existing administrator | Connect to the original database and restore `.installed`. |
| Database upgrade required | Back up the database and apply the relevant migration. |
| Default welcome page or 404 | Check which folder contains `index.php` and whether a default `index.html` takes precedence. |
| Changes are missing online | Check the upload or Actions run for `main`, then hard refresh. |
| Image upload fails | Check file type and the 5 MB limit, upload directory permissions, and PHP limits. |
| AI gives no model results | Check the enabled flag, endpoint, key, model access, provider quota, and eligible stock. |
| Payment stays Pending | Check test keys, webhook, and reconciliation schedule. Use **Refresh payment status** before trying again. |

### Dashboard overview and visualisation (2026-12-01)
- Overview uses four summary cards, a sales trend chart, current fulfilment tasks, the latest five orders and the five lowest-stock variants. Existing HIFIVE fonts, palette, navigation and administrative editors are retained.
- Sales periods: last 7 days, last 30 days (default), year to date. Sales include Paid / Simulated paid test orders, excluding Cancelled, Expired and PaymentFailed. Payment date is used where available, with order date as a legacy fallback. Totals include the stored order total, including shipping/discount effects; this is not profit. No expenses, visitor counts, growth percentages or targets are fabricated.
- Sales chart uses server-aggregated records and fills missing dates with zero. Hover/focus/click and a touch-accessible range control explore individual dates; arrow keys and a collapsible data table provide alternatives. Empty periods show an honest no-data state.
- Current workload and stock alerts are current totals, independent of the sales period. Customers shows total customer accounts plus registrations during the selected period. Status and restock links open existing management pages.
- Charts and cards use restrained entry motion, with reduced-motion support. Date range changes work with partial admin navigation and do not require external chart libraries or image downloads. Dashboard does not alter database records or payment processing.


### Reduced motion, destructive actions, and pagination (2026-12-01)

- Site animations respect reduced-motion preferences. Switching the preference at runtime finishes active Web Animations while keeping controls and feedback available.
- Destructive confirmations use dark red and separate the safe return action from confirmation. Cancel editing and close controls stay neutral.
- The catalogue shows 12 products per page. Admin product, inventory, customer, order, review, promotion, category, and homepage banner lists show 20 records per page.
- Pagination retains filters and sorting. A new catalogue sort or filter returns to page one. Invalid page numbers are corrected, and pages are recalculated after deletion.
- Checks used isolated data. This update added no schema changes, external dependencies, or live payments.

### Navigation, authentication return and shopping state (2026-12-01)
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

New passwords require 8–72 characters with English uppercase and lowercase letters and a symbol, with optional digits and no spaces; existing passwords remain usable for sign-in. Accounts created by Google can use email recovery to set a local password. Public recovery is for customers; administrators are not recoverable through the customer form. Reset codes are bound to the browser session that requested them: read the email on any device, but enter the code in the requesting browser. New address text, passwords, app passwords and verification codes are not saved in browser storage.

Do not enable this on the live site until the worker can deliver a real test email. Secrets are not needed in chat. During development use the test fixtures; never expose a “show OTP” endpoint or leave verification codes in logs.

Email setup diagnostics: run php database/check-auth-config.php from the project directory. It is CLI-only and reports configuration/database PASS or FAIL without printing email addresses, secrets or raw exception messages. It does not connect to SMTP or write data. Use the copy on the server when troubleshooting the online site.

### Account and form refinements

- Customer/admin auth photographs share a fixed 760 px desktop height (300 px on mobile), independent of form length. Continue with Google includes Google's official colour logo asset from https://developers.google.com/identity/branding-guidelines.
- Phone inputs show a fixed +60. Local 0-prefix and 60/+60 pastes are normalised, then stored as +60 followed by 8–10 national digits. This checks format/length, not ownership or carrier allocation. Profile phone remains optional; shipping phone remains required. Existing stored numbers are not bulk-migrated.
- New passwords (signup, reset and admin-created customers) require 8–72 characters, matching confirmation, English uppercase and lowercase letters, and a symbol. Digits are optional. Spaces and common or repeated passwords are rejected. Existing passwords remain usable for sign-in. Reset cannot reuse the current password.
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

### Administrator password recovery

From the administrator sign-in page, choose **Forgot admin password?**. A trusted
server operator should verify the administrator's identity, then run
`php database/recover-admin-password.php administrator@example.com` in a private
terminal. This requires the existing auth security migration. Share the generated
password privately and have the administrator change it immediately from **Account
settings**. This revokes existing sessions. The generated password remains valid
until changed. Keep SSH access restricted and protected with MFA where available.

### New In model images

Import database/migrations/20261211_new_in_model_images.sql once into the application database.
Enable PHP GD with PNG and WebP support. In Inventory, select a product and expand New In model image.
Choose a colour and upload a transparent portrait (1200 × 1800 px recommended, up to 5 MB and 12 megapixels).
The server samples the alpha channel to reject opaque or empty images. All sizes of a colour share one image.
The runway requires Show in New In, an active product and a stocked active variant with a model image.
Only colours with a model image appear in this selector. Full details retains the complete range.
After migration the runway stays hidden until the first eligible upload. Fresh arrivals uses regular photos.

## Local ID compatibility preview (development only)

The default application still uses numeric IDs. The preview maps existing numeric application IDs to prefixed database keys in a separate MariaDB database. It supports the application's current SQL patterns only. Check new queries against the preview before any cutover.

With the local preview already built, run these commands from the repository root using XAMPP PHP.

```powershell
C:/xampp/php/php.exe tests/entity-keys.php --local-preview
C:/xampp/php/php.exe tests/preview-workflows.php
C:/xampp/php/php.exe database/migrations/20261211_id_preview.php verify
```

The workflow test enables HIFIVE_LOCAL_ID_PREVIEW=1 for its own process. It connects only to 127.0.0.1:3306/hifive_id_preview as root (optional HIFIVE_LOCAL_DB_PASSWORD), disables external integrations and rolls back its fixtures. Run verification on an unchanged preview. Do not enable preview mode on a deployed server or run installation, migration or worker scripts against it.
