# HIFIVE

**A fashion storefront built with PHP, MariaDB, HTML, CSS and JavaScript.**

## Open the website

### [Visit HIFIVE →](https://hifive.alwaysdata.net/)

**Website:** https://hifive.alwaysdata.net/

Open the link in your browser to try the hosted store. No download, local installation or XAMPP is needed to browse the website.

1. Browse Women, Men, Kids and New In, or search for a product.
2. Register or sign in as a customer when you want to use favourites, the shopping bag and account features.
3. Choose a product's colour, size and quantity, then follow the checkout flow.
4. View test orders and receipts under **My orders**.

HIFIVE is a student project. Checkout uses a local simulation or Stripe Sandbox. **No real payment is collected.**

[Customer guide](#9-customer-guide) · [Administrator guide](#10-administrator-guide) · [Install locally](#4-local-installation) · [Source repository](https://github.com/tiruhui1214/Fashion)

## Screenshots

### Desktop storefront

![HIFIVE desktop storefront](docs/home-desktop.png)

<details>
<summary>More screenshots: mobile, products and administration</summary>

### Mobile storefront

<img src="docs/home-mobile.png" alt="HIFIVE mobile storefront" width="320" />

### Product page

![HIFIVE product page](docs/product-desktop.png)

### Administrator dashboard

![HIFIVE administrator dashboard](docs/dashboard-desktop.png)

</details>

Screenshots illustrate the project interface; the hosted catalogue and content may change.

## Contents

[1. Overview](#1-overview) · [2. Features](#2-features) · [3. Technology and requirements](#3-technology-and-requirements) · [4. Local installation](#4-local-installation) · [5. Database](#5-database) · [6. Configuration](#6-configuration) · [7. Optional services](#7-optional-services) · [8. Running the application](#8-running-the-application) · [9. Customer guide](#9-customer-guide) · [10. Administrator guide](#10-administrator-guide) · [11. Deployment](#11-deployment) · [12. Troubleshooting](#12-troubleshooting) · [13. Security](#13-security)

## 1. Overview

Customers can use the hosted store without installing software. Team members running a local copy should first decide whether to create a demo store or connect to an existing database. Both use the same PHP application.

## 2. Features

| Area | What you can do |
| --- | --- |
| Catalogue | Search Women, Men and Kids, filter by product options and browse New In. |
| Shopping | Save favourites, choose bag items, apply a promotion and pay in test mode. |
| Account | Manage addresses, track orders, print receipts and review purchases. |
| Recommendations | Ask the Style assistant for suggestions or select bag items for complementary products. |
| Store management | Monitor test sales, replenish stock, manage orders and maintain storefront content. |

## 3. Technology and requirements

HIFIVE uses PHP, MariaDB, HTML, CSS and JavaScript. The repository includes the frontend assets. No npm or Composer installation is required.

- Use PHP 8.2 or later, MariaDB 10.4 or later and Apache with PHP support. [XAMPP](https://www.apachefriends.org/) bundles these tools for local development.
- Enable `pdo_mysql`, `mbstring` and `fileinfo`. Integrations require cURL and OpenSSL. Image processing requires GD with JPEG, PNG and WebP support.
- Allow at least `5M` for `upload_max_filesize` and `16M` for `post_max_size`. Increase the latter for larger multi-file requests.

## 4. Local installation

1. Place the repository at `C:\xampp\htdocs\Fashion`. Check that `index.php` is directly inside that folder.
2. Start Apache in XAMPP. Start MySQL as well if the database runs locally.
3. In PowerShell, run the following **only if you do not already have a private configuration**.

```powershell
cd C:\xampp\htdocs\Fashion
Copy-Item config.example.php config.local.php
```

4. Follow the matching database instructions below before opening the site.

## 5. Database

### New local demo

1. In `config.local.php`, set the host to `127.0.0.1`, port to `3306`, database to a new name such as `hifive_demo` and `id_format` to `numeric`. Enter your local database credentials. The installer needs permission to create the database and tables.
2. Open [local setup](http://localhost/Fashion/setup.php). Enter the first administrator's name, email and matching passwords. Follow the password checklist.
3. Setup loads the schema and sample data and writes `.installed`. Keep that file. Create a separate customer account to test shopping.

### Existing store or restored copy

**Skip setup.** Use the database credentials supplied privately by the maintainer and restore the matching `.installed` marker. Use an isolated copy for development.

| Database layout | `database` example | `id_format` |
| --- | --- | --- |
| Original numeric keys such as `products.id` | `hifive_forme` | `numeric` |
| Verified migrated keys such as `products.product_id` with values like `P001` | `hifive_store` | `prefixed` |

Changing the setting does not convert data. A prefixed database requires the completed migration marker and sequence counters. Never run the fresh installer against an existing store. Maintainers should use the [migration and rollback guide](database/ID-REHEARSAL.md) for schema upgrades.

## 6. Configuration

| Template | Private copy | Purpose |
| --- | --- | --- |
| `config.example.php` | `config.local.php` | Database connection. Required. |
| `auth.example.php` | `auth.local.php` | Google sign-in and email verification. Optional. |
| `ai.example.php` | `ai.local.php` | External AI. Optional. |
| `payment.example.php` | `payment.local.php` | Stripe test checkout. Optional. |

Configure local and hosted copies independently. Keep `.local.php` files and secrets outside Git. In expressions such as `getenv('FASHION_AI_KEY')`, the argument is the environment variable name. Set the value in the environment or in the private configuration file.

## 7. Optional services

You can browse and test simulated checkout without external services. Configure each integration separately. Run PHP commands from the project root. In XAMPP, use `C:\xampp\php\php.exe` if PHP is missing from PATH.

### Google sign-in

1. Check for `auth_google_identities`. On a numeric installation missing the table, back up and import [the Google schema](database/migrations/20261202_google_auth.sql).
2. In [Google Cloud](https://console.cloud.google.com/), configure the OAuth audience and a Web application client. Add test users while in testing.
3. Register the exact redirect URI, for example `http://localhost/Fashion/index.php?page=google_callback` or `https://hifive.alwaysdata.net/index.php?page=google_callback`.
4. In `auth.local.php`, set `base_url` to the site root without `/index.php`. Set `google_enabled` to true and supply `google_client_id` and `google_client_secret`.

Existing customers can link Google under **My details → Account security → Google sign-in** after confirming their password. Matching email addresses alone do not link accounts.

### Gmail verification and password recovery

1. Check for the four email security tables. On a numeric installation missing them, back up and import [the email schema](database/migrations/20261202_email_auth.sql).
2. If `auth.local.php` is absent, run `php database/create-auth-config.php`. If it already exists, keep the Google settings and add missing keys from the template. Keep a stable, independent `email_secret` of at least 32 characters. Generate one privately with `php -r "echo bin2hex(random_bytes(32));"` if needed.
3. Set `smtp_username` and `smtp_from` to the same Gmail address. Use a Gmail app password for `smtp_password`. The mailer uses STARTTLS on port 587.
4. In a test environment, enable `email_enabled`, run `php database/check-auth-config.php` and schedule `php database/send-auth-mail.php` every minute. The diagnostic checks configuration only. Confirm delivery to a test inbox before enabling public registration by email.

Enter the six-digit code in the requesting browser within ten minutes. A resend invalidates the previous code. Wait 60 seconds before requesting another. Five incorrect guesses exhaust a code.

### Stripe test checkout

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

For eligible MYR sessions, enable Card or FPX in [payment method settings](https://dashboard.stripe.com/settings/payment_methods). Start a new checkout to test changes. Wallet availability depends on the account, device and browser.

### Groq or another compatible AI provider

1. Copy `ai.example.php` to `ai.local.php`.
2. Set `enabled` to `true` and enter the provider's `endpoint`, `api_key`, and `model`.
3. Set `cart_ai_enabled` to `true` if the cart should use the model.
4. Enable PHP `curl` and verify the feature with a customer account.

Use a Chat Completions compatible HTTPS endpoint and a model supporting the project's request parameters and JSON output. Publish in-stock products with accurate categories and tags. The **Catalogue rules** label indicates the fallback, which works without a successful model call.

## 8. Running the application

Open [the local storefront](http://localhost/Fashion/). Sign in as a customer to test the shopping bag. Use **Admin** on the sign-in page for management tasks. Verify the configured database before creating test records.

## 9. Customer guide

1. Register or sign in.
2. Open **Shop all**, find a product, and choose its colour, size, and quantity.
3. Add it to the bag, select the items to purchase, and open **Checkout**.
4. Choose a delivery address, enter any promotion code, review the total, and complete a test payment.
5. Check orders and payments under **My orders**. When an order is **Completed**, you can review its products.

Use the heart to save products. After signing in, open **Style assistant** from the bottom-right corner. Select items in the bag to see complementary product recommendations.

### Write or replace a review

1. Open **My account → My reviews → Ready to review** and select **Write a review** beside the product.
2. Choose 1–5 stars, write a comment and submit. You can attach one JPG, PNG or WebP photo up to 5 MB and 16 megapixels.
3. Find your review under **Submitted reviews**. To correct a published review, edit it on the product page.
4. To start over, remove your review. If the product is still available in the catalogue, return to **Ready to review** and select **Write a review** again.

You can have one active review per product. Removed reviews no longer count towards the public rating. If an administrator hid your previous review, its replacement stays private until approved.

### Orders and payments

Use **My orders → To pay** to resume or cancel an unpaid checkout. Finish or cancel it before starting another checkout. Reserved variants may be locked while payment is pending. Open a paid order to print or save its test receipt. For help, use **Contact & FAQ** and include the order reference.

## 10. Administrator guide

| Screen | Actions |
| --- | --- |
| Overview | Compare test sales by period, check fulfilment and low stock, and export a CSV or printable summary. Sales include delivery and discounts. |
| Products | Save a draft, add an active variant and publish. Hide products with order history instead of deleting them. |
| Inventory | Select a product, edit variants, set low-stock thresholds and use **Add Stock** to replenish a size and colour. |
| Departments & categories | Maintain product classifications. Edit homepage department images in Homepage content. |
| Promotions | Set codes, discounts, minimum spend and validity dates. |
| Orders | Search orders, check payments and update fulfilment status. |
| Customers | Manage contact details, addresses and account status. Review order history and contact enquiries. |
| Reviews & ratings | Check visibility, reply to published reviews, hide inappropriate content and restore eligible reviews. |
| Website content | Edit homepage campaigns, department cards, category banners, the sign-in image and brand settings. |

### Product images

In **Colours, images & stock**, edit a variant for its main photo or use the gallery for additional views. Preview the replacement and save. Standard images accept JPG, PNG or WebP up to 5 MB each.

For **New In model image**, upload a transparent PNG or WebP portrait for each colour. Aim for 1200 × 1800 pixels, at most 5 MB and 12 megapixels. Sizes share the colour image. To appear on the runway, enable **Show in New In** and keep an active variant in stock. Regular product photos remain separate.

### Administrator password recovery

From the administrator sign-in page, choose **Forgot admin password?**. A trusted
server operator should verify the administrator's identity, then run
`php database/recover-admin-password.php administrator@example.com` in a private
terminal. This requires the existing auth security migration. Share the generated
password privately and have the administrator change it immediately from **Account
settings**. This revokes existing sessions. The generated password remains valid
until changed. Keep SSH access restricted and protected with MFA where available.

## 11. Deployment

1. Create a database in the [alwaysdata admin panel](https://admin.alwaysdata.com/) and configure `config.local.php` on the server.
2. Connect with FileZilla over SFTP, port 22. Use the host and username in the SSH/SFTP settings.
3. Upload the application to the site directory, such as `/home/hifive/www/fashion/`, including `app/`, `assets/`, `database/`, root PHP files, and `.htaccess`. When migrating a store, copy uploads, private configuration, and `.installed` as well.
4. Under **Web → Sites**, choose PHP, set the root directory to the folder containing `index.php`, and enable HTTPS.
5. Enable `pdo_mysql`, `curl`, `mbstring`, and `fileinfo`. Set `upload_max_filesize = 5M` and `post_max_size = 16M` or higher.
6. Verify sign-in, images, and checkout at the live URL.

### GitHub Actions

Push or merge to `main` to trigger deployment. Configure the repository's Actions secrets `ALWAYSDATA_HOST`, `ALWAYSDATA_USER`, `ALWAYSDATA_PASSWORD`, `ALWAYSDATA_PATH`, and `ALWAYSDATA_KNOWN_HOSTS` (the verified server host key). Check the run in GitHub **Actions**. Apply database migrations separately in the target database. Private configuration and uploaded images stay on the server.

## 12. Troubleshooting

| Issue | Action |
| --- | --- |
| Local site does not open | Start Apache and check the project path and URL. |
| Database connection fails | Start MySQL locally and verify `config.local.php`. Use the hosted database details on alwaysdata. |
| Setup reports an existing administrator | Verify the database and restore the matching `.installed` marker. Skip setup. |
| Database upgrade required | Back up the database and apply the relevant migration. |
| Default welcome page or 404 | Check which folder contains `index.php` and whether a default `index.html` takes precedence. |
| Changes are missing online | Check the upload or Actions run for `main`, then hard refresh. |
| Image upload fails | Check file type and the 5 MB limit, upload directory permissions, and PHP limits. |
| AI gives no model results | Check the enabled flag, endpoint, key, model access, provider quota, and eligible stock. |
| Payment stays Pending | Check test keys, webhook, and reconciliation schedule. Check the Stripe session before retrying. |

## 13. Security

- Keep credentials, SQL dumps, private configuration and uploaded customer data out of Git. Rotate any exposed credentials.
- Keep the web server access rules in place. Restrict access to setup, maintenance scripts and backups.
- Back up the database, uploads and private settings before upgrades. Test restoration on an isolated copy.
- Use test payment credentials only. Never expose a verification code or API key in logs or screenshots.

[Changelog](CHANGELOG.md) · [Design guidelines](DESIGN.md) · [Code walkthrough](docs/CODE-WALKTHROUGH.md) · [Database migration and rollback](database/ID-REHEARSAL.md)

