#!/usr/bin/env bash
set -euo pipefail
project_dir="$(cd "$(dirname "$0")/../.." && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf -- "$stage"' EXIT
mkdir "$stage/bin"
for client in mariadb mariadb-dump aws age tar; do
  printf '#!/bin/sh\necho invoked >> "$CALL_LOG"\nexit 0\n' > "$stage/bin/$client"
  chmod +x "$stage/bin/$client"
done
export CALL_LOG="$stage/calls"
for case_name in corrupt-artifacts wrong-scope nonempty-target same-source plausible-target; do
  if PATH="$stage/bin:$PATH" bash "$project_dir/bin/restore.sh" \
    --backup-dir "$stage" --database isolated --target-bucket isolated \
    --confirm-restore "$case_name" --env-file /dev/null > "$stage/output" 2>&1; then
    echo "FAIL: live restore accepted $case_name" >&2; exit 1
  fi
  if ! grep -q 'Live restore is disabled' "$stage/output"; then
    echo 'FAIL: live restore must explicitly report disabled recovery before inspecting inputs.' >&2; exit 1
  fi
done
test ! -e "$CALL_LOG"
echo 'PASS: all live restore attempts fail closed before any data client, decryption or target write.'
