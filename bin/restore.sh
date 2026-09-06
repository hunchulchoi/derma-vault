#!/usr/bin/env bash
set -euo pipefail
# Fail before parsing/sourcing configuration or invoking any data client.
echo 'Live restore is disabled: isolated-target SQL preflight, empty-target guards and post-import recovery verification are not implemented.' >&2
echo 'Use bin/verify-backup.sh for offline artifact verification only. It does not establish application recovery.' >&2
exit 1
