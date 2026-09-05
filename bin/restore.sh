#!/usr/bin/env bash

# Restores only an explicitly named database and the two Derma Vault object
# prefixes. It requires an exact scope confirmation and runs the smoke test.
set -euo pipefail
umask 077

usage() {
  cat <<'USAGE'
Usage: bin/restore.sh --backup-dir DIR --database DB --target-bucket BUCKET --confirm-restore TEXT [--env-file FILE] [--dry-run]

The exact confirmation text is:
RESTORE database=DB;bucket=BUCKET;prefixes=materials/,evidence/
BACKUP_IDENTITY_FILE must point to the age identity able to decrypt the backup.
USAGE
}

fail() {
  echo "restore refused: $*" >&2
  exit 1
}

require_value() {
  local name="$1"
  [ -n "${!name:-}" ] || fail "missing required environment variable: $name"
}

env_file=".env"
backup_dir=""
target_database=""
target_bucket=""
confirmation=""
dry_run=0

while [ "$#" -gt 0 ]; do
  case "$1" in
    --env-file) env_file="${2:-}"; shift 2 ;;
    --backup-dir) backup_dir="${2:-}"; shift 2 ;;
    --database) target_database="${2:-}"; shift 2 ;;
    --target-bucket) target_bucket="${2:-}"; shift 2 ;;
    --confirm-restore) confirmation="${2:-}"; shift 2 ;;
    --dry-run) dry_run=1; shift ;;
    --help|-h) usage; exit 0 ;;
    *) fail "unknown argument: $1" ;;
  esac
done

for argument in backup_dir target_database target_bucket confirmation; do
  [ -n "${!argument}" ] || fail "--${argument//_/-} is required"
done
[ -r "$env_file" ] || fail "environment file is not readable: $env_file"
[ -d "$backup_dir" ] || fail "backup directory does not exist: $backup_dir"
[ -f "$backup_dir/database.sql.age" ] || fail 'database.sql.age is missing from backup directory'
[ -f "$backup_dir/minio-objects.tar.age" ] || fail 'minio-objects.tar.age is missing from backup directory'

set -a
# shellcheck source=/dev/null
. "$env_file"
set +a

for variable in DB_HOST DB_PORT DB_USER DB_PASSWORD S3_ENDPOINT S3_ACCESS_KEY_ID S3_SECRET_ACCESS_KEY S3_REGION BACKUP_IDENTITY_FILE; do
  require_value "$variable"
done
[ -r "$BACKUP_IDENTITY_FILE" ] || fail 'BACKUP_IDENTITY_FILE is not readable'

case "$target_database" in
  *[!A-Za-z0-9_]*|'') fail 'database name may contain only letters, numbers, and underscores' ;;
esac

expected_confirmation="RESTORE database=${target_database};bucket=${target_bucket};prefixes=materials/,evidence/"
[ "$confirmation" = "$expected_confirmation" ] || fail 'restore confirmation does not exactly match the target scope'

if [ "$dry_run" -eq 1 ]; then
  echo 'restore dry run validated target scope and encrypted artifact presence; no restore was performed.'
  exit 0
fi

for command in age aws mariadb tar bash; do
  command -v "$command" >/dev/null 2>&1 || fail "required command is unavailable: $command"
done
[ -f "tests/smoke.sh" ] || fail 'tests/smoke.sh is required for post-restore verification'

stage_dir="$(mktemp -d "${TMPDIR:-/tmp}/derma-vault-restore.XXXXXX")"
cleanup() {
  rm -rf -- "$stage_dir"
}
trap cleanup EXIT

age --decrypt --identity "$BACKUP_IDENTITY_FILE" "$backup_dir/database.sql.age" | MYSQL_PWD="$DB_PASSWORD" mariadb \
  --host="$DB_HOST" \
  --port="$DB_PORT" \
  --user="$DB_USER" \
  --database="$target_database"

mkdir -p "$stage_dir/objects"
age --decrypt --identity "$BACKUP_IDENTITY_FILE" "$backup_dir/minio-objects.tar.age" | tar --extract --file - --directory "$stage_dir/objects"
[ -d "$stage_dir/objects/materials" ] || fail 'object backup has no materials prefix'
[ -d "$stage_dir/objects/evidence" ] || fail 'object backup has no evidence prefix'

export AWS_ACCESS_KEY_ID="$S3_ACCESS_KEY_ID"
export AWS_SECRET_ACCESS_KEY="$S3_SECRET_ACCESS_KEY"
export AWS_DEFAULT_REGION="$S3_REGION"
export AWS_EC2_METADATA_DISABLED=true
aws --endpoint-url "$S3_ENDPOINT" s3 sync "$stage_dir/objects/materials/" "s3://${target_bucket}/materials/" --no-progress --only-show-errors
aws --endpoint-url "$S3_ENDPOINT" s3 sync "$stage_dir/objects/evidence/" "s3://${target_bucket}/evidence/" --no-progress --only-show-errors

env DB_NAME="$target_database" bash tests/smoke.sh
echo 'restore and post-restore smoke test completed for the confirmed target scope.'
