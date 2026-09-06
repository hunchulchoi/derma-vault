# Backup and recovery runbook

Live restore is disabled. `bin/restore.sh` always exits unsuccessfully before
reading configuration or invoking any data client. Safe staged SQL validation,
empty isolated target guards and post-import recovery verification remain
release blockers. Never substitute the public-site smoke check for recovery.

## Source scope and prerequisites

Backups select an exact WordPress instance table inventory, current objects in
`materials/` and `evidence/`, and an operator-supplied copy of the runtime
`wp-config.php`. Other shared-database namespaces, routines, events and triggers
are excluded. Prefix matching alone is not used: `dv_` must not include
`dv_e2e_20260905_`.

Required tools: Bash, PHP 8.1+, age, AWS CLI, MariaDB client/dump, GNU tar,
coreutils, and grep. On a host with PHP, use `PHP_BIN=php` (the default).
The separately built local recovery toolkit uses `PHP_BIN=php84`; this custom
image is not distributed or automatically provided by the repository. MariaDB
connections use TCP, including when `DB_HOST=localhost`. The trusted operator
environment file supplies DB/S3 credentials and
`BACKUP_ENCRYPTION_RECIPIENT` (an age public recipient). Never print/source an
untrusted environment file. Preserve the age private identity separately from
the backups, with access restricted to the recovery operator.

Prepare a private directory (0700), runtime config copy (0600), and a table file
with one exact table name per line. Copy the actual persistent WordPress volume's
`wp-config.php`; an example environment file cannot replace its random salts.
The script never executes this file. Losing its salts can make previously
encrypted member identifiers unreadable. Preserve deployment environment values
and external secret dependencies separately in your approved secret store.

The required suffixes, prefixed with the intended instance prefix, are:
`commentmeta comments links options postmeta posts term_relationships
term_taxonomy termmeta terms usermeta users derma_vault_audit_log`.
Also include any installed `relevanssi`, `relevanssi_log` and
`relevanssi_stopwords` tables. The script verifies source presence and refuses
omitted installed Relevanssi tables, unknown suffixes and nested namespaces.
Multisite and other plugin tables are unsupported; do not silently omit their
data or treat this inventory as a full backup of those installations.

Coordinate a quiet backup window: stop application changes through the
operator's existing process before the snapshot if cross-store consistency is
required. SQL is a single-transaction snapshot; object copying and configuration
copying occur separately. These commands do not lock or pause the source app and
do not claim a transaction spanning MariaDB, configuration and S3.

## Confirm and create the encrypted snapshot

The exact confirmation binds the source DB endpoint, database, prefix, sorted
comma-separated table list, S3 endpoint and bucket:

```text
database=DB_HOST:DB_PORT/DB_NAME;table-prefix=PREFIX;tables=SORTED_COMMA_TABLES;bucket=S3_ENDPOINT/BUCKET;prefixes=materials/,evidence/
```

Remove a trailing slash from the S3 endpoint when constructing this string.
Replace all labels with actual values, and have another operator review scope.
The table list can be produced offline with
`php bin/recovery-manifest.php inventory PREFIX TABLES_FILE`; it contains no
row data or credentials.

```bash
bash bin/backup.sh \
  --env-file .env \
  --output-dir /secure/backups/derma-vault-2026-09-06 \
  --table-prefix dv_ \
  --tables-file /secure/recovery/instance-tables.txt \
  --runtime-config /secure/recovery/wp-config.php \
  --confirm-scope 'EXACT_SOURCE_SCOPE_FROM_ABOVE' \
  --dry-run
```

Dry run validates explicit scope, file permissions, inventory syntax and tool
availability; it does not connect to the source or establish backup validity.
Remove `--dry-run` for the read-only source snapshot. The output directory must
be new and its parent must already exist. Files are encrypted before copying
into the new 0700 output directory; output files use 0600. Plaintext staging is
0700, removed on normal exit/failure, and should reside on encrypted storage
(`TMPDIR`). A host crash can leave this stage behind; ordinary deletion is not
a secure erase guarantee.

The output contains seven age-encrypted artifacts:

- `database.sql.age`: only the exact selected tables, with separate INSERT
  statements for independently countable rows; no DROP TABLE, routines, events
  or triggers.
- `minio-objects.tar.age`: current private object bytes.
- `runtime-config.php.age`: the supplied actual runtime configuration.
- `materials-versions.json.age` and `evidence-versions.json.age`: source
  version metadata. Historical object payloads are not copied.
- `tables.txt.age`: exact sorted instance table list.
- `manifest.json.age`: source scope, plaintext artifact hashes, SQL table/row
  inventory, object keys/content hashes and format version.

`SHA256SUMS` is mandatory and covers every encrypted artifact. The encrypted
manifest additionally binds the set together; replacing an artifact with a
different valid age ciphertext and recalculating plaintext checksums is refused.

## Offline verification

```bash
bash bin/verify-backup.sh \
  --backup-dir /secure/backups/derma-vault-2026-09-06 \
  --identity-file /secure/recovery/age-identity.txt \
  --confirm-scope 'EXACT_SOURCE_SCOPE_FROM_ABOVE'
```

This checks the exact checksum inventory, fully decrypts every artifact into a
private temporary directory, validates encrypted manifest consistency, compares
the SQL table inventory and row counts, checks runtime salt/key definition
presence, and parses the tar without extracting it. Archive paths must be
generated UUID keys inside the two allowed prefixes; traversal, symlinks, other
types, duplicate paths, corrupt headers and mismatched object bytes are refused.
No SQL, configuration PHP or archive member is executed. No target is contacted.

This proves offline artifact consistency only. The SQL inventory check is not a
SQL execution safety parser. Configuration definition presence does not prove
the environment dependencies work or that a member identifier decrypts in a new
application. Treat old format backups as unsupported rather than bypassing checks.

## Remaining recovery release gates

Before live restore can be implemented and enabled, it must:

1. Fully validate every staged artifact and safely validate every SQL statement
   before any target write; SQL table inventory matching alone is insufficient.
2. Bind exact source and target instances, table inventory and bucket in explicit
   confirmation. Require a separately provisioned new empty isolated database,
   empty isolated bucket and fresh protected configuration output path. Refuse
   source targets, nonempty targets, overwrites and configuration execution.
3. After import, compare exact target tables and row counts; read back and compare
   exact object inventory/content and protected config/key availability.
4. Report data restoration separately from application recovery. Application
   recovery requires an explicitly configured isolated WordPress deployment,
   restored-key identifier decryption and approved/denied access tests bound to
   that deployment. A later service failure can still leave a partial staging
   restore; do not claim atomicity or rollback.

No live recovery rehearsal is claimed. Do not manually pipe decrypted SQL into
the shared database or sync the archive into a live bucket.

## Regression checks

`bash tests/Security/recovery-fail-closed.sh` proves live restore always refuses
before any client is invoked. The legacy `backup-restore-dry-run.sh` entry point
runs the same fail-closed regression.

`PHP_BIN=php84 bash tests/Security/recovery-artifacts.sh` (inside the recovery
toolkit) exercises exact scope, actual age encryption/decryption, checksum and
encrypted-manifest checks, corruption, mixed sets, late authentication failure,
tar traversal/symlinks and nested E2E table refusal. DB and S3 clients are test
doubles in that regression; it is not a real source snapshot or restore rehearsal.

## Administrator two-factor authentication

Use the maintained WordPress **Two Factor** plugin. Install it in the project's
WordPress service:

```bash
docker compose run --rm wp-cli plugin install two-factor --activate
```

Each administrator must enrol a second factor in **Users → Profile → Two-Factor
Options** before receiving administrative access. Record enrolment in the
operational log and keep a tested break-glass process outside this repository.
