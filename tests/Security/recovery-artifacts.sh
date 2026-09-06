#!/usr/bin/env bash
# Run in recovery toolkit; actual age/tar/checksums, controlled DB/S3 boundary clients.
set -euo pipefail
root="$(cd "$(dirname "$0")/../.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/bin"
export RECOVERY_TEST_STAGE="$stage"
cat > "$stage/bin/mariadb" <<'CLIENT'
#!/usr/bin/env bash
cat "$RECOVERY_TEST_STAGE/tables"
echo dv_e2e_20260905_posts
CLIENT
cat > "$stage/bin/mariadb-dump" <<'CLIENT'
#!/usr/bin/env bash
printf '%s\n' "$@" > "$RECOVERY_TEST_STAGE/dump-args"
while read -r table; do
  printf 'CREATE TABLE `%s` (\n  `id` int NOT NULL\n);\n' "$table"
  printf 'INSERT INTO `%s` VALUES (1);\n' "$table"
done < "$RECOVERY_TEST_STAGE/tables"
CLIENT
cat > "$stage/bin/aws" <<'CLIENT'
#!/usr/bin/env bash
case " $* " in
  *' list-object-versions '*) printf '{"Versions":[]}\n' ;;
  *' s3 sync '*)
    for arg in "$@"; do
      case "$arg" in "$RECOVERY_TEST_STAGE"/*/objects/materials/) printf 'synthetic object\n' > "$arg/00000000-0000-4000-8000-000000000001" ;; esac
    done ;;
  *) exit 1 ;;
esac
CLIENT
chmod +x "$stage/bin/"*
age-keygen -o "$stage/key" 2> "$stage/key-info"
export BACKUP_ENCRYPTION_RECIPIENT="$(age-keygen -y "$stage/key")"
export BACKUP_IDENTITY_FILE="$stage/key"
export DB_HOST=database.internal DB_PORT=3306 DB_NAME=derma-vault DB_USER=test DB_PASSWORD=synthetic
export S3_ENDPOINT=https://s3.internal S3_BUCKET=derma-vault S3_REGION=us-east-1 S3_ACCESS_KEY_ID=test S3_SECRET_ACCESS_KEY=synthetic
for suffix in commentmeta comments links options postmeta posts term_relationships term_taxonomy termmeta terms usermeta users derma_vault_audit_log relevanssi relevanssi_log relevanssi_stopwords; do echo "dv_$suffix"; done | sort > "$stage/tables"
printf '<?php\n' > "$stage/wp-config.php"
for key in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do printf "define('%s', 'synthetic');\n" "$key" >> "$stage/wp-config.php"; done
chmod 600 "$stage/wp-config.php"
scope="database=database.internal:3306/derma-vault;table-prefix=dv_;tables=$(paste -sd, "$stage/tables");bucket=https://s3.internal/derma-vault;prefixes=materials/,evidence/"
export PATH="$stage/bin:$PATH" TMPDIR="$stage"
for invalid_database in '-options' 'derma/vault' 'derma;vault' "$(printf 'x%.0s' {1..65})"; do
  if DB_NAME="$invalid_database" bash "$root/bin/backup.sh" --env-file /dev/null --output-dir "$stage/rejected" --table-prefix dv_ --tables-file "$stage/tables" --runtime-config "$stage/wp-config.php" --confirm-scope "$scope" --dry-run > "$stage/invalid-name-error" 2>&1; then
    echo 'FAIL: accepted unsafe or overlong database name'; exit 1
  fi
  grep -q 'invalid database name' "$stage/invalid-name-error"
done
bash "$root/bin/backup.sh" --env-file /dev/null --output-dir "$stage/backup" --table-prefix dv_ --tables-file "$stage/tables" --runtime-config "$stage/wp-config.php" --confirm-scope "$scope" --dry-run
test ! -e "$stage/backup"
test ! -e "$stage/dump-args"
bash "$root/bin/backup.sh" --env-file /dev/null --output-dir "$stage/backup" --table-prefix dv_ --tables-file "$stage/tables" --runtime-config "$stage/wp-config.php" --confirm-scope "$scope"
if grep -Eq -- '--routines|--events|dv_e2e' "$stage/dump-args"; then echo 'FAIL: dump escaped exact instance scope'; exit 1; fi
for table in dv_posts dv_derma_vault_audit_log dv_relevanssi; do grep -qx "$table" "$stage/dump-args"; done
grep -qx 'derma-vault' "$stage/dump-args"
bash "$root/bin/verify-backup.sh" --backup-dir "$stage/backup" --identity-file "$stage/key" --confirm-scope "$scope"
if bash "$root/bin/verify-backup.sh" --backup-dir "$stage/backup" --identity-file "$stage/key" --confirm-scope wrong > /dev/null 2>&1; then echo 'FAIL: accepted wrong encrypted scope'; exit 1; fi
cp -a "$stage/backup" "$stage/corrupt"
printf damage >> "$stage/corrupt/database.sql.age"
if bash "$root/bin/verify-backup.sh" --backup-dir "$stage/corrupt" --identity-file "$stage/key" --confirm-scope "$scope" > /dev/null 2>&1; then echo 'FAIL: accepted damaged ciphertext'; exit 1; fi
cp -a "$stage/backup" "$stage/mixed"
printf 'different config' | age -r "$BACKUP_ENCRYPTION_RECIPIENT" > "$stage/mixed/runtime-config.php.age"
(cd "$stage/mixed"; sha256sum *.age > SHA256SUMS)
if bash "$root/bin/verify-backup.sh" --backup-dir "$stage/mixed" --identity-file "$stage/key" --confirm-scope "$scope" > /dev/null 2>&1; then echo 'FAIL: accepted mixed valid encrypted artifacts'; exit 1; fi
cp -a "$stage/backup" "$stage/late-corruption"
printf damage >> "$stage/late-corruption/database.sql.age"
(cd "$stage/late-corruption"; sha256sum *.age > SHA256SUMS)
if bash "$root/bin/verify-backup.sh" --backup-dir "$stage/late-corruption" --identity-file "$stage/key" --confirm-scope "$scope" > /dev/null 2>&1; then echo 'FAIL: accepted late age authentication failure'; exit 1; fi
for attack in symlink traversal; do
  cp -a "$stage/backup" "$stage/$attack"
  mkdir -p "$stage/payload-$attack/materials" "$stage/payload-$attack/evidence"
  if [ "$attack" = symlink ]; then
    ln -s /etc/passwd "$stage/payload-$attack/materials/00000000-0000-4000-8000-000000000001"
    tar --format=ustar -cf "$stage/attack.tar" -C "$stage/payload-$attack" materials evidence
  else
    printf synthetic > "$stage/payload-$attack/materials/00000000-0000-4000-8000-000000000001"
    tar --format=ustar --transform='s#materials/#../#' -cf "$stage/attack.tar" -C "$stage/payload-$attack" materials evidence
  fi
  age -d -i "$stage/key" "$stage/backup/manifest.json.age" | jq --arg hash "$(sha256sum "$stage/attack.tar" | cut -d' ' -f1)" '.artifacts["minio-objects.tar"] = $hash' > "$stage/attack-manifest.json"
  age -r "$BACKUP_ENCRYPTION_RECIPIENT" < "$stage/attack.tar" > "$stage/$attack/minio-objects.tar.age"
  age -r "$BACKUP_ENCRYPTION_RECIPIENT" < "$stage/attack-manifest.json" > "$stage/$attack/manifest.json.age"
  (cd "$stage/$attack"; sha256sum *.age > SHA256SUMS)
  if bash "$root/bin/verify-backup.sh" --backup-dir "$stage/$attack" --identity-file "$stage/key" --confirm-scope "$scope" > "$stage/error" 2>&1; then echo "FAIL: accepted $attack archive"; exit 1; fi
  grep -q 'Unsafe archive member path or type' "$stage/error"
done
cp "$stage/tables" "$stage/wrong-tables"
echo dv_e2e_20260905_posts >> "$stage/wrong-tables"
if bash "$root/bin/backup.sh" --env-file /dev/null --output-dir "$stage/foreign" --table-prefix dv_ --tables-file "$stage/wrong-tables" --runtime-config "$stage/wp-config.php" --confirm-scope "$scope" > /dev/null 2>&1; then echo 'FAIL: accepted nested E2E namespace'; exit 1; fi
echo 'PASS: exact dump scope, real age roundtrip, wrong scope, damaged/mixed/late-corrupt artifacts, archive traversal/symlinks, nested namespace refusal (DB/S3 clients stubbed).'
