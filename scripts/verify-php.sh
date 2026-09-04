#!/usr/bin/env sh

set -eu

project_dir=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

# --quiet validates interpolation without rendering values sourced from .env.
docker compose --project-directory "$project_dir" config --quiet

docker run --rm \
    --entrypoint sh \
    --mount "type=bind,src=$project_dir,dst=/app" \
    --workdir /app \
    composer:2 \
    -ec 'composer install --no-interaction --prefer-dist && composer test && composer lint'

if [ "${RUN_MINIO_TESTS:-0}" = '1' ]; then
    "$project_dir/scripts/test-minio.sh"
fi
