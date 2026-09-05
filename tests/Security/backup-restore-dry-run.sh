#!/usr/bin/env bash

set -euo pipefail

project_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
temp_dir="$(mktemp -d)"
trap 'rm -rf "$temp_dir"' EXIT

scope='database=derma_vault;bucket=derma-vault;prefixes=materials/,evidence/'

env \
  DB_NAME=derma_vault \
  DB_HOST=database.internal \
  DB_PORT=3306 \
  DB_USER=backup_user \
  DB_PASSWORD=not-a-real-password \
  S3_ENDPOINT=https://minio.internal \
  S3_BUCKET=derma-vault \
  S3_ACCESS_KEY_ID=not-a-real-key \
  S3_SECRET_ACCESS_KEY=not-a-real-secret \
  S3_REGION=us-east-1 \
  BACKUP_ENCRYPTION_RECIPIENT=age1testrecipient \
  bash "$project_root/bin/backup.sh" \
    --env-file /dev/null \
    --dry-run \
    --output-dir "$temp_dir/backup" \
    --confirm-scope "$scope"

if [ -e "$temp_dir/backup" ]; then
  echo 'backup dry run created an output directory' >&2
  exit 1
fi

if env \
  DB_NAME=derma_vault \
  DB_HOST=database.internal \
  DB_PORT=3306 \
  DB_USER=backup_user \
  DB_PASSWORD=not-a-real-password \
  S3_ENDPOINT=https://minio.internal \
  S3_BUCKET=derma-vault \
  S3_ACCESS_KEY_ID=not-a-real-key \
  S3_SECRET_ACCESS_KEY=not-a-real-secret \
  S3_REGION=us-east-1 \
  BACKUP_ENCRYPTION_RECIPIENT=age1testrecipient \
  bash "$project_root/bin/backup.sh" \
    --env-file /dev/null \
    --dry-run \
    --output-dir "$temp_dir/backup" \
    --confirm-scope 'database=wrong;bucket=derma-vault;prefixes=materials/,evidence/'; then
  echo 'backup accepted an incorrect scope confirmation' >&2
  exit 1
fi

install -m 600 /dev/null "$temp_dir/database.sql.age"
install -m 600 /dev/null "$temp_dir/minio-objects.tar.age"
install -m 600 /dev/null "$temp_dir/age-identity.txt"

env \
  DB_HOST=database.internal \
  DB_PORT=3306 \
  DB_USER=restore_user \
  DB_PASSWORD=not-a-real-password \
  S3_ENDPOINT=https://minio.internal \
  S3_ACCESS_KEY_ID=not-a-real-key \
  S3_SECRET_ACCESS_KEY=not-a-real-secret \
  S3_REGION=us-east-1 \
  BACKUP_IDENTITY_FILE="$temp_dir/age-identity.txt" \
  bash "$project_root/bin/restore.sh" \
    --env-file /dev/null \
    --dry-run \
    --backup-dir "$temp_dir" \
    --database derma_vault_restore_test \
    --target-bucket derma-vault-restore-test \
    --confirm-restore 'RESTORE database=derma_vault_restore_test;bucket=derma-vault-restore-test;prefixes=materials/,evidence/'
