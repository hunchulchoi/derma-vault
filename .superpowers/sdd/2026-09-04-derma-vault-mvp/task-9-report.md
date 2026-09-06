# Task 9 documentation and smoke handoff report

Date: 2026-09-06

## Delivered scope

- Expanded `README.md` with local setup constraints, safe verification commands, and repository map.
- Completed requirements, screen map, database schema, deployment, and operations handoff documents from the implemented WordPress code.
- Added `tests/smoke.sh`: its default path is offline and non-mutating; it checks required documents and Bash syntax. `DV_SMOKE_NETWORK=1` is an explicit, HTTPS-homepage-only availability check.

## Test-first record

After adding the document assertions, before completing the empty documents:

```sh
bash tests/smoke.sh
```

Result: exit 1, `missing document: docs/database-schema.md`.

After the documents were completed:

```sh
bash tests/smoke.sh
git --git-dir=/tmp/derma-vault-git-metadata --work-tree=/home/choi/project/workspace/derma-vault diff --check
! rg -n '[[:blank:]]+$' README.md docs/requirements.md docs/screen-map.md docs/database-schema.md docs/deployment.md docs/operations.md tests/smoke.sh
```

Result: exit 0. Smoke printed `offline smoke passed: required handoff documents and shell syntax are valid.` `git diff --check` and the trailing-whitespace scan produced no findings.

## Deliberately not asserted

- `DV_SMOKE_NETWORK=1` was not run as part of the default check. If run, it establishes only that the public HTTPS homepage responds; it does not validate login, membership authorization, Vimeo, S3/MinIO, or restoration.
- No `.env`, administrator credential file, or runtime secret was read or printed.
- No database, object-storage, browser, PHP, Playwright, backup, or restore operation was performed by this task.
- No claim is made that a backup was restored successfully from a live HTTP response. Backup/restore implementation and its verification remain outside this documentation scope.

## Handoff concerns

Before production, SMTP delivery, real Vimeo assets and allowed-domain configuration, finalized privacy disclosures, and administrator 2FA enrolment/recovery still require evidence. The E2E fixture uses `dv_e2e_20260905_` tables in the same database, not a dedicated E2E database; never point its scripts or credentials at the application table prefix.
