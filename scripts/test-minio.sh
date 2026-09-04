#!/usr/bin/env sh

set -eu

project_dir=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)

if [ ! -f "$project_dir/.env" ]; then
    echo 'MinIO test requires a local .env file.' >&2
    exit 1
fi

set -a
. "$project_dir/.env"
set +a

if [ -z "${S3_BUCKET:-${AWS_S3_BUCKET:-}}" ]; then
    echo 'MinIO test requires S3_BUCKET or AWS_S3_BUCKET.' >&2
    exit 1
fi

rewrite_localhost_endpoint() {
    case "$1" in
        http://localhost*) printf 'http://host.docker.internal%s' "${1#http://localhost}" ;;
        https://localhost*) printf 'https://host.docker.internal%s' "${1#https://localhost}" ;;
        *) printf '%s' "$1" ;;
    esac
}

S3_ENDPOINT=$(rewrite_localhost_endpoint "${S3_ENDPOINT:-}")
AWS_ENDPOINT_URL_S3=$(rewrite_localhost_endpoint "${AWS_ENDPOINT_URL_S3:-}")
AWS_ENDPOINT=$(rewrite_localhost_endpoint "${AWS_ENDPOINT:-}")
export S3_ENDPOINT AWS_ENDPOINT_URL_S3 AWS_ENDPOINT

exec docker run --rm \
    -e RUN_MINIO_TESTS=1 \
    -e S3_ENDPOINT -e S3_BUCKET -e S3_ACCESS_KEY_ID -e S3_SECRET_ACCESS_KEY -e S3_REGION -e S3_FORCE_PATH_STYLE \
    -e AWS_ENDPOINT_URL_S3 -e AWS_ENDPOINT -e AWS_S3_BUCKET -e AWS_ACCESS_KEY_ID -e AWS_SECRET_ACCESS_KEY -e AWS_REGION -e AWS_S3_FORCE_PATH_STYLE \
    --add-host host.docker.internal:host-gateway \
    --mount "type=bind,src=$project_dir,dst=/app" \
    --workdir /app \
    composer:2 \
    vendor/bin/phpunit tests/Integration/MinioStorageTest.php
