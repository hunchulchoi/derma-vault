#!/usr/bin/env bash
# Read-only source snapshot. Only encrypted artifacts leave the private stage.
set -euo pipefail
umask 077
fail() { echo "backup refused: $*" >&2; exit 1; }
env_file=.env; output_dir=; confirmation=; table_prefix=; tables_file=; runtime_config=; dry_run=0
while [ "$#" -gt 0 ]; do
  case "$1" in
    --env-file) env_file="${2:?}"; shift 2 ;;
    --output-dir) output_dir="${2:?}"; shift 2 ;;
    --confirm-scope) confirmation="${2:?}"; shift 2 ;;
    --table-prefix) table_prefix="${2:?}"; shift 2 ;;
    --tables-file) tables_file="${2:?}"; shift 2 ;;
    --runtime-config) runtime_config="${2:?}"; shift 2 ;;
    --dry-run) dry_run=1; shift ;;
    --help|-h) echo 'Usage: backup.sh --output-dir NEW_DIR --table-prefix PREFIX --tables-file FILE --runtime-config FILE --confirm-scope TEXT [--env-file FILE] [--dry-run]'; exit 0 ;;
    *) fail "unknown argument: $1" ;;
  esac
done
for argument in output_dir confirmation table_prefix tables_file runtime_config; do
  [ -n "${!argument}" ] || fail "required argument: $argument"
done
[ -r "$env_file" ] || fail 'unreadable environment file'
set -a
# Trusted operator configuration, never printed.
. "$env_file"
set +a
for variable in DB_NAME DB_HOST DB_PORT DB_USER DB_PASSWORD S3_ENDPOINT S3_BUCKET S3_ACCESS_KEY_ID S3_SECRET_ACCESS_KEY S3_REGION BACKUP_ENCRYPTION_RECIPIENT; do
  [ -n "${!variable:-}" ] || fail "required variable: $variable"
done
[[ "$DB_NAME" =~ ^[A-Za-z0-9_][A-Za-z0-9_-]{0,63}$ ]] || fail 'invalid database name'
[[ "$DB_PORT" =~ ^[0-9]+$ ]] || fail 'invalid database port'
[[ "$S3_BUCKET" =~ ^[a-z0-9][a-z0-9.-]+[a-z0-9]$ ]] || fail 'invalid bucket'
[ -f "$runtime_config" ] && [ ! -L "$runtime_config" ] && [ -r "$runtime_config" ] || fail 'runtime config must be an explicit readable regular file'
config_mode="$(stat -c %a "$runtime_config")"
(( (8#$config_mode & 077) == 0 )) || fail 'runtime config must have no group/world permissions'
[ ! -e "$output_dir" ] && [ ! -L "$output_dir" ] || fail 'output directory already exists'
project_dir="$(cd "$(dirname "$0")/.." && pwd)"
PHP_BIN="${PHP_BIN:-php}"
for client in "$PHP_BIN" age aws mariadb mariadb-dump tar sha256sum; do command -v "$client" >/dev/null || fail "required command unavailable: $client"; done
tables_csv="$("$PHP_BIN" "$project_dir/bin/recovery-manifest.php" inventory "$table_prefix" "$tables_file")"
expected="database=${DB_HOST}:${DB_PORT}/${DB_NAME};table-prefix=${table_prefix};tables=${tables_csv};bucket=${S3_ENDPOINT%/}/${S3_BUCKET};prefixes=materials/,evidence/"
[ "$confirmation" = "$expected" ] || fail 'scope does not exactly bind source endpoint, instance, table set and bucket'
[[ "$BACKUP_ENCRYPTION_RECIPIENT" == age1* ]] || fail 'age public recipient required'
if [ "$dry_run" -eq 1 ]; then echo 'Backup dry run validated explicit source scope/config path; no source connection or snapshot performed.'; exit 0; fi
stage="$(mktemp -d "${TMPDIR:-/tmp}/derma-vault-backup.XXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/objects" "$stage/objects/materials" "$stage/objects/evidence" "$stage/encrypted"
IFS=',' read -r -a tables <<< "$tables_csv"
printf '%s\n' "${tables[@]}" > "$stage/tables.txt"
MYSQL_PWD="$DB_PASSWORD" mariadb --no-defaults --protocol=TCP --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --database="$DB_NAME" --batch --skip-column-names --execute="SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME" > "$stage/actual-tables.txt"
for table in "${tables[@]}"; do grep -Fxq "$table" "$stage/actual-tables.txt" || fail 'confirmed table absent from source'; done
for suffix in relevanssi relevanssi_log relevanssi_stopwords; do
  table="${table_prefix}${suffix}"
  if grep -Fxq "$table" "$stage/actual-tables.txt"; then grep -Fxq "$table" "$stage/tables.txt" || fail 'installed Relevanssi table omitted'; fi
done
# Exact positional table arguments exclude nested E2E namespaces. Never routines/events/triggers.
MYSQL_PWD="$DB_PASSWORD" mariadb-dump --no-defaults --protocol=TCP --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --single-transaction --skip-lock-tables --skip-add-locks --skip-add-drop-table --skip-triggers --skip-routines --skip-events --skip-comments --skip-extended-insert --hex-blob --default-character-set=utf8mb4 "$DB_NAME" "${tables[@]}" > "$stage/database.sql"
cp -- "$runtime_config" "$stage/runtime-config.php"
export AWS_ACCESS_KEY_ID="$S3_ACCESS_KEY_ID" AWS_SECRET_ACCESS_KEY="$S3_SECRET_ACCESS_KEY" AWS_DEFAULT_REGION="$S3_REGION" AWS_EC2_METADATA_DISABLED=true
for prefix in materials evidence; do
  aws --endpoint-url "$S3_ENDPOINT" s3api list-object-versions --bucket "$S3_BUCKET" --prefix "$prefix/" --output json > "$stage/$prefix-versions.json"
  aws --endpoint-url "$S3_ENDPOINT" s3 sync "s3://$S3_BUCKET/$prefix/" "$stage/objects/$prefix/" --no-progress --only-show-errors
done
tar --format=ustar --create --file "$stage/minio-objects.tar" --directory "$stage/objects" materials evidence
"$PHP_BIN" "$project_dir/bin/recovery-manifest.php" create "$stage" "$expected" "$table_prefix"
"$PHP_BIN" "$project_dir/bin/recovery-manifest.php" verify "$stage" "$expected"
artifacts=(database.sql minio-objects.tar runtime-config.php materials-versions.json evidence-versions.json tables.txt manifest.json)
for artifact in "${artifacts[@]}"; do
  age --encrypt --recipient "$BACKUP_ENCRYPTION_RECIPIENT" --output "$stage/encrypted/$artifact.age" "$stage/$artifact"
done
(cd "$stage/encrypted"; sha256sum *.age > SHA256SUMS)
# Atomic refusal if another process created this exact output while we staged.
mkdir -- "$output_dir"
cp -- "$stage/encrypted/"* "$output_dir/"
echo 'Encrypted scoped backup created, including runtime configuration. Offline verification and isolated recovery remain separate checks.'
