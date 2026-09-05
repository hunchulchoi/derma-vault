#!/usr/bin/env bash

# Creates an encrypted, project-scoped recovery set. It never uploads, deletes,
# or restores production data; all data movement is source -> local output.
set -euo pipefail
umask 077

usage() {
  cat <<'USAGE'
Usage: bin/backup.sh --output-dir DIR --confirm-scope TEXT [--env-file FILE] [--dry-run]

The exact confirmation text is printed in the documentation and is derived
from the selected environment: database=DB;bucket=BUCKET;prefixes=materials/,evidence/
An age public recipient is required in BACKUP_ENCRYPTION_RECIPIENT.
USAGE
}

fail() {
  echo "backup refused: $*" >&2
  exit 1
}

require_value() {
  local name="$1"
  [ -n "${!name:-}" ] || fail "missing required environment variable: $name"
}

env_file=".env"
output_dir=""
confirmation=""
dry_run=0

while [ "$#" -gt 0 ]; do
  case "$1" in
    --env-file) env_file="${2:-}"; shift 2 ;;
    --output-dir) output_dir="${2:-}"; shift 2 ;;
    --confirm-scope) confirmation="${2:-}"; shift 2 ;;
    --dry-run) dry_run=1; shift ;;
    --help|-h) usage; exit 0 ;;
    *) fail "unknown argument: $1" ;;
  esac
done

[ -n "$output_dir" ] || fail '--output-dir is required'
[ -n "$confirmation" ] || fail '--confirm-scope is required'
[ -r "$env_file" ] || fail "environment file is not readable: $env_file"

# The deployment environment file is trusted configuration and must be readable
# only by the deployment operator. Values are never printed by this script.
set -a
# shellcheck source=/dev/null
. "$env_file"
set +a

for variable in DB_NAME DB_HOST DB_PORT DB_USER DB_PASSWORD S3_ENDPOINT S3_BUCKET S3_ACCESS_KEY_ID S3_SECRET_ACCESS_KEY S3_REGION BACKUP_ENCRYPTION_RECIPIENT; do
  require_value "$variable"
done

case "$BACKUP_ENCRYPTION_RECIPIENT" in
  age1[0-9a-z]*) ;;
  *) fail 'BACKUP_ENCRYPTION_RECIPIENT must be an age public recipient' ;;
esac

expected_scope="database=${DB_NAME};bucket=${S3_BUCKET};prefixes=materials/,evidence/"
[ "$confirmation" = "$expected_scope" ] || fail 'scope confirmation does not exactly match the configured database, bucket, and prefixes'
[ ! -e "$output_dir" ] || fail "output directory already exists: $output_dir"

if [ "$dry_run" -eq 1 ]; then
  echo 'backup dry run validated scope and encryption settings; no data operation was performed.'
  exit 0
fi

for command in age aws mariadb-dump tar sha256sum; do
  command -v "$command" >/dev/null 2>&1 || fail "required command is unavailable: $command"
done

stage_dir="$(mktemp -d "${TMPDIR:-/tmp}/derma-vault-backup.XXXXXX")"
cleanup() {
  rm -rf -- "$stage_dir"
}
trap cleanup EXIT

mkdir -p "$stage_dir/objects/materials" "$stage_dir/objects/evidence" "$stage_dir/manifest"

MYSQL_PWD="$DB_PASSWORD" mariadb-dump \
  --host="$DB_HOST" \
  --port="$DB_PORT" \
  --user="$DB_USER" \
  --single-transaction \
  --routines \
  --events \
  --default-character-set=utf8mb4 \
  "$DB_NAME" | age --encrypt --recipient "$BACKUP_ENCRYPTION_RECIPIENT" > "$stage_dir/database.sql.age"

export AWS_ACCESS_KEY_ID="$S3_ACCESS_KEY_ID"
export AWS_SECRET_ACCESS_KEY="$S3_SECRET_ACCESS_KEY"
export AWS_DEFAULT_REGION="$S3_REGION"
export AWS_EC2_METADATA_DISABLED=true

aws --endpoint-url "$S3_ENDPOINT" s3api list-object-versions \
  --bucket "$S3_BUCKET" --prefix 'materials/' --output json > "$stage_dir/manifest/materials-versions.json"
aws --endpoint-url "$S3_ENDPOINT" s3api list-object-versions \
  --bucket "$S3_BUCKET" --prefix 'evidence/' --output json > "$stage_dir/manifest/evidence-versions.json"

# This is the object backup itself, not merely a version manifest. It copies
# the current objects under the two application-owned private prefixes.
aws --endpoint-url "$S3_ENDPOINT" s3 sync "s3://${S3_BUCKET}/materials/" "$stage_dir/objects/materials/" --no-progress --only-show-errors
aws --endpoint-url "$S3_ENDPOINT" s3 sync "s3://${S3_BUCKET}/evidence/" "$stage_dir/objects/evidence/" --no-progress --only-show-errors

tar --create --file - --directory "$stage_dir/objects" materials evidence | age --encrypt --recipient "$BACKUP_ENCRYPTION_RECIPIENT" > "$stage_dir/minio-objects.tar.age"
tar --create --file - --directory "$stage_dir/manifest" materials-versions.json evidence-versions.json | age --encrypt --recipient "$BACKUP_ENCRYPTION_RECIPIENT" > "$stage_dir/minio-version-manifest.tar.age"

(
  cd "$stage_dir"
  sha256sum database.sql.age minio-objects.tar.age minio-version-manifest.tar.age > SHA256SUMS
)

mkdir -p "$output_dir"
mv "$stage_dir/database.sql.age" "$stage_dir/minio-objects.tar.age" "$stage_dir/minio-version-manifest.tar.age" "$stage_dir/SHA256SUMS" "$output_dir/"
echo 'encrypted backup completed; database and copied MinIO objects are in the requested output directory.'
