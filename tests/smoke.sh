#!/usr/bin/env bash

# Default checks are intentionally offline and non-mutating. Set
# DV_SMOKE_NETWORK=1 only when a public HTTPS availability check is wanted.
set -euo pipefail

project_dir="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
cd "$project_dir"

for file in \
  README.md \
  docs/requirements.md \
  docs/screen-map.md \
  docs/database-schema.md \
  docs/deployment.md \
  docs/operations.md \
  docs/backup-restore.md; do
  test -s "$file" || { echo "missing document: $file" >&2; exit 1; }
done

for script in tests/smoke.sh bin/backup.sh bin/restore.sh scripts/verify-php.sh; do
  bash -n "$script"
done

if [ "${DV_SMOKE_NETWORK:-0}" = "1" ]; then
  curl --fail --silent --show-error --location --max-time 20 \
    https://derma-demo.devfor.link/ >/dev/null
  echo 'network smoke passed: public HTTPS homepage responded.'
fi

echo 'offline smoke passed: required handoff documents and shell syntax are valid.'
