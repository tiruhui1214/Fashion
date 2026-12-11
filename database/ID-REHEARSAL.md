# HIFIVE ID migration and rollback rehearsal

Use the preview commands only on a local development machine. The default application still expects numeric IDs. The preview flag forces a loopback connection and disables external integrations. Never enable it on the hosted site.

## Before cutover

- Retain the original database and a matching application release. Verify a fresh backup by restoring it to an isolated database. Keep private configuration, uploaded files and backups outside the repository.
- On the local clone, run PHP CLI with database/migrations/20261211_id_preview.php check. Use build only for a new, absent preview. Run verify after the build and after removing test fixtures. Compare every row, foreign keys and sequence floors.
- Run tests/entity-keys.php --local-preview and tests/preview-workflows.php with PHP CLI. Exercise customer and admin writes, pending orders, receipts and worker queues. Validate provider callbacks with isolated test credentials before release.
- Release is blocked until a separately configured production adapter, fresh migration target, deployment and worker settings are tested. The local preview command is deliberately restricted to loopback.

## Rollback decision

1. Freeze writes, scheduled jobs and queue consumers before taking the final snapshot. Account for in-flight payments and retain provider events for reconciliation.
2. Keep the source intact. Validate the target under maintenance mode. If checks fail before writes resume, switch the application and workers together to the previous release and original database. Verify login, cart, order totals and stock before reopening.
3. After any new writes, do not switch directly to the stale source. Freeze writes again, snapshot both databases, reconcile new and modified rows, deletions, sequence high-water marks, reservations and payment events in an isolated copy. Verify consistency before reopening. No automatic reverse migration is provided.

## Staged migration CLI (not deployed)

Use a trusted CLI on the same database server or private network. Both schemas must reside on the same MariaDB instance. Provision an empty utf8mb4 target outside the application. Grant the migration account read-only access to the source, sufficient metadata visibility and DDL/DML permissions on the target only. Do not use the application account for migration. Confirm the backup can be restored and freeze writers first. The tool does not freeze writes or take a consistent snapshot itself.

Provide HIFIVE_MIGRATION_HOST, HIFIVE_MIGRATION_USER, HIFIVE_MIGRATION_PASSWORD, HIFIVE_MIGRATION_SOURCE and HIFIVE_MIGRATION_TARGET through private process settings. HIFIVE_MIGRATION_PORT defaults to 3306. Never put secrets in the command line. Replace TARGET_NAME with the exact pre-provisioned database name.

    php database/migrations/20261211_id_stage.php check
    php database/migrations/20261211_id_stage.php build --build-empty=TARGET_NAME
    php database/migrations/20261211_id_stage.php verify

Check validates the source layout and empty target. Build copies data and checks values, keys, counters and foreign key actions before writing id_migration_ready. Verify repeats comparisons against the frozen source. DDL is not atomic. If interrupted, keep the source active, quarantine the failed target and provision another empty schema. Never rerun build against populated data.

After verification, stage the application and all workers with the target database name and id_format set to prefixed in their private config.local.php. Keep HIFIVE_LOCAL_ID_PREVIEW unset. The normal runtime can call external providers, so use disabled integrations during isolated testing. The original numeric schema remains the default. For a pre-write rollback restore the previous private configuration and code together, restart workers, and verify the original numeric database. Do not use the old installer or numeric-only migrations against the target.

Local rehearsal on 2026-12-11 used hifive_migration_test and hifive_id_stage_1211. The existing hifive_id_preview was preserved. Hosted permissions, provider callbacks, scheduled tasks, production load and post-write reversal remain unverified.


## Local compatibility tests

The default application still uses numeric IDs. The preview maps existing numeric application IDs to prefixed database keys in a separate MariaDB database. It supports the application's current SQL patterns only. Check new queries against the preview before any cutover.

With the local preview already built, run these commands from the repository root using XAMPP PHP.

```powershell
C:/xampp/php/php.exe tests/entity-keys.php --local-preview
C:/xampp/php/php.exe tests/preview-workflows.php
C:/xampp/php/php.exe database/migrations/20261211_id_preview.php verify
```

The workflow test enables HIFIVE_LOCAL_ID_PREVIEW=1 for its own process. It connects only to 127.0.0.1:3306/hifive_id_preview as root (optional HIFIVE_LOCAL_DB_PASSWORD), disables external integrations and rolls back its fixtures. Run verification on an unchanged preview. Do not enable preview mode on a deployed server or run installation, migration or worker scripts against it.

## Legacy numeric schema prerequisites

These notes apply only to older numeric installations. Back up first. Check the schema and apply only missing changes before rehearsing a conversion. Never run legacy scripts on a prefixed database.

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

Check the remaining scripts against the installed schema. The Google and email tables use `20261202_google_auth.sql` and `20261202_email_auth.sql`. Other installations may also need `20261207_payment_methods.sql`, `20261210_kids_audience.sql`, `20261211_new_in_model_images.sql` or `database/contact-enquiries.sql`. Dated scripts are in `database/migrations/`. Run PHP scripts with PHP CLI and import SQL files only into the intended database.
