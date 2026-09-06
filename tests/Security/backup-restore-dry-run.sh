#!/usr/bin/env bash
set -euo pipefail
# Kept as a compatibility entry point; dummy ciphertext is never treated as valid.
project_dir="$(cd "$(dirname "$0")/../.." && pwd)"
bash "$project_dir/tests/Security/recovery-fail-closed.sh"
