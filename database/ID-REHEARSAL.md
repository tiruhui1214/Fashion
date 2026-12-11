# HIFIVE ID migration and rollback rehearsal

This branch is for local rehearsal only. The default application still expects numeric IDs. The preview flag forces a loopback connection and disables external integrations. Never enable it on the hosted site.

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
