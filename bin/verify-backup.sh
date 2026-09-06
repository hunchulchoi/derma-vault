#!/usr/bin/env bash
# No database/S3 clients and no extraction or config execution. No restore claim.
set -euo pipefail
umask 077
backup_dir=; identity_file=; confirmation=
while [ "$#" -gt 0 ]; do
  case "$1" in
    --backup-dir) backup_dir="${2:?}"; shift 2 ;;
    --identity-file) identity_file="${2:?}"; shift 2 ;;
    --confirm-scope) confirmation="${2:?}"; shift 2 ;;
    *) echo 'Usage: verify-backup.sh --backup-dir DIR --identity-file FILE --confirm-scope SOURCE_SCOPE' >&2; exit 1 ;;
  esac
done
test -d "$backup_dir" && test -r "$identity_file" && test -n "$confirmation"
project_dir="$(cd "$(dirname "$0")/.." && pwd)"
PHP_BIN="${PHP_BIN:-php}"
"$PHP_BIN" "$project_dir/bin/recovery-manifest.php" cipherchecks "$backup_dir"
stage="$(mktemp -d "${TMPDIR:-/tmp}/derma-vault-verify.XXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
for artifact in database.sql minio-objects.tar runtime-config.php materials-versions.json evidence-versions.json tables.txt manifest.json; do
  age --decrypt --identity "$identity_file" --output "$stage/$artifact" "$backup_dir/$artifact.age"
done
"$PHP_BIN" "$project_dir/bin/recovery-manifest.php" verify "$stage" "$confirmation"
echo 'No target was contacted or written. Data restoration and application recovery have NOT been verified.'
