# Task 8 security and operations report

## Delivered files

- `Security/LoginRateLimiter.php`: a five-failure, rolling 15-minute limiter.
  Its state mutator is injectable for deterministic tests. The WordPress
  binding serializes each hashed account-and-IP key using MySQL `GET_LOCK`, so
  concurrent failures cannot lose increments.
- `Security/SecurityFeatures.php`: WordPress login hooks for pre-auth block,
  failed-login counting, and successful-login reset. The blocking filter runs at
  priority 99, after core's priority-20 credential authenticators. It uses
  `REMOTE_ADDR` only, rather than trusting caller-controlled forwarding headers.
- `Audit/AdminAuditPage.php`: a `manage_options`-gated, 25-row paginated,
  read-only screen. It displays a masked IP-hash prefix and hashes the user
  agent for display; it omits reasons and other sensitive context. The query
  supports both the current legacy audit columns and the planned expanded
  audit columns.
- `bin/backup.sh` and `bin/restore.sh`: exact-scope confirmation, encrypted
  age artifacts, dry-run mode, checksum generation, current `materials/` and
  `evidence/` MinIO object copies, and encrypted version-ID manifests. Restore
  requires a separate target DB and bucket confirmation and runs the smoke
  script after an actual restoration.
- `docs/backup-restore.md`: operator runbook, limitations, required tools, and
  the maintained WordPress Two Factor bootstrap command.

## Required shared integration

`Plugin::boot()` must register `SecurityFeatures` and `AdminAuditPage`.
The shared audit migration/logger must add and populate `actor_id`, `action`,
`object_type`, `object_id`, `ip_hash`, and `user_agent` to obtain the complete
audit record required by the specification. The new page remains safe with the
current schema but cannot display fields that are not persisted.

Administrators should bootstrap the maintained plugin with:

```bash
docker compose run --rm wp-cli plugin install two-factor --activate
```

Each administrator then enrols a factor in their WordPress profile. No custom
2FA cryptography was introduced.

## Verification

- `bash -n bin/backup.sh bin/restore.sh tests/Security/backup-restore-dry-run.sh`
  and `bash tests/Security/backup-restore-dry-run.sh` passed. The dry-run test
  proves no data operation occurs and rejects an incorrect scope confirmation.
- Isolated PHP verification passed: 8 tests, 23 assertions.
- PHPCS passed for the three Task 8 PHP production files.
- Complete PHP suite verification passed: 75 tests, 174 assertions, with one
  skipped test.

No production backup, restore, deletion, database reset, or MinIO mutation was
performed.
