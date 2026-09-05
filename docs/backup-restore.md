# Backup and restore runbook

Derma Vault backups cover one MariaDB database and the current MinIO objects
under `materials/` and `evidence/` only. They do not touch unrelated databases,
buckets, or object prefixes. Do not run either command against production until
the target scope has been reviewed by a second operator.

## Prerequisites

The deployment host needs `age`, AWS CLI v2, MariaDB client tools
(`mariadb-dump` and `mariadb`), `tar`, and `sha256sum`. The `.env` file is
trusted operator configuration, must be readable only by the deployment user,
and is never printed by these scripts.

Set these additional variables outside source control:

```dotenv
BACKUP_ENCRYPTION_RECIPIENT=age1...public-recipient...
BACKUP_IDENTITY_FILE=/secure/path/derma-vault-backup-age-identity.txt
```

The recipient is mandatory. The scripts create only age-encrypted database,
object, and version-manifest artifacts; a plain database dump or object copy is
never left in the output directory.

## Verify a backup command without touching data

Build the confirmation from the actual `.env` values, including punctuation:

```bash
bash bin/backup.sh \
  --env-file .env \
  --output-dir /secure/backups/derma-vault-2026-09-05 \
  --confirm-scope 'database=DERMA_DB;bucket=DERMA_BUCKET;prefixes=materials/,evidence/' \
  --dry-run
```

Replace `DERMA_DB` and `DERMA_BUCKET` with the literal values from `.env`.
`--dry-run` validates the exact scope, the required variables, and the required
age recipient without connecting to MariaDB or MinIO and without creating the
output directory.

## Create the encrypted recovery set

After a dry run has been reviewed, repeat the exact command without
`--dry-run`. The new output directory must not already exist.

```bash
bash bin/backup.sh \
  --env-file .env \
  --output-dir /secure/backups/derma-vault-2026-09-05 \
  --confirm-scope 'database=DERMA_DB;bucket=DERMA_BUCKET;prefixes=materials/,evidence/'
```

The recovery set contains:

- `database.sql.age`: an age-encrypted `mariadb-dump --single-transaction`
  dump, including routines and events.
- `minio-objects.tar.age`: an encrypted copy of the current project-scoped
  MinIO objects. This is the file backup; it is not only a manifest.
- `minio-version-manifest.tar.age`: encrypted `list-object-versions` results
  for both prefixes, including version IDs.
- `SHA256SUMS`: checksums for the encrypted artifacts.

The object archive captures current objects at backup time. The manifest records
available source version IDs, but historical version payloads are not copied to
the archive; keep MinIO source version retention enabled for historical object
recovery.

## Restore to an explicitly confirmed target

Always restore to an isolated staging database and bucket first. The restore
command only accepts an alphanumeric/underscore database name and requires the
exact target database, target bucket, and prefix confirmation. It never deletes
objects in the target bucket; it uploads the archived `materials/` and
`evidence/` objects.

```bash
bash bin/restore.sh \
  --env-file .env \
  --backup-dir /secure/backups/derma-vault-2026-09-05 \
  --database derma_vault_restore_check \
  --target-bucket derma-vault-restore-check \
  --confirm-restore 'RESTORE database=derma_vault_restore_check;bucket=derma-vault-restore-check;prefixes=materials/,evidence/' \
  --dry-run
```

After the dry run, remove `--dry-run` to decrypt and import the database,
restore the object archive to the confirmed bucket, and run `tests/smoke.sh`
with `DB_NAME` set to the target database. Do not use a production target until
the staging restoration and smoke test have been reviewed.

## Administrator two-factor authentication

Use the maintained WordPress **Two Factor** plugin; Derma Vault does not
implement custom credential or cryptography code. During bootstrap, install it
inside the project’s WordPress service:

```bash
docker compose run --rm wp-cli plugin install two-factor --activate
```

Each administrator must enrol at least one second factor in **Users → Profile →
Two-Factor Options** before receiving administrative access. Record enrolment in
the operational change log and keep a tested break-glass administrator process
outside this repository.
