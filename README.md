# Derma Vault

Derma Vault is a WordPress membership MVP for a medical-professional education
archive. It protects videos, materials, seminars, and notices behind manual
membership approval. This repository is an MVP handoff, not a claim of
production readiness; see [deployment notes](docs/deployment.md#known-gaps-before-production).

## Start locally (about 15 minutes)

The Compose stack uses **existing** MariaDB and Traefik Docker networks; it
does not create a database or object-storage service. Obtain a non-production
database, MinIO/S3 bucket, and credentials from the environment owner before
starting. Do not use a production database, bucket, or `.env` file for local
work.

`WP_DB_HOST` is the database address resolved inside the WordPress containers;
`DB_HOST` is the address used by host-side backup tools. Configure both for
their respective networks. `MARIADB_NETWORK` and `TRAEFIK_NETWORK` select the
existing external networks (defaults: `mariadb_default`, `traefik_default`).

```sh
git clone ssh://git@forgejo.dgst.me:2222/choihunchul/derma-vault.git derma-vault
cd derma-vault
cp .env.example .env
chmod 600 .env
# Edit .env with non-production DB and S3 values. Set WP_URL=http://localhost:18080
# and WP_PORT=18080. Set S3_BROWSER_ENDPOINT to the browser-reachable endpoint.
# Do not commit .env.
docker network inspect mariadb_default >/dev/null
docker network inspect traefik_default >/dev/null
docker compose config --quiet
./scripts/verify-php.sh
docker compose up -d wordpress
docker compose ps wordpress
```

The first WordPress container boot populates the named `wordpress_core` volume.
For a new non-production site, use an approved local URL and a newly chosen
administrator password; do not re-run this on an installed site.

```sh
docker compose run --rm wp-cli core is-installed
```

If this fails, inspect the connection/configuration error first. Only after
confirming that the intended database is new and empty, install WordPress:

```sh
docker compose run --rm wp-cli core install \
    --url=http://localhost:18080 \
    --title='Derma Vault local' \
    --admin_user=local-derma-admin \
    --admin_email=operator@example.invalid \
    --skip-email --prompt=admin_password
docker compose run --rm wp-cli plugin activate derma-vault
docker compose run --rm wp-cli theme activate derma-vault
docker compose run --rm wp-cli rewrite structure '/%postname%/'
docker compose run --rm wp-cli rewrite flush
```

The theme then serves `http://localhost:18080/`, `/register/`, `/login/`, and
the protected archives. Deployment-specific setup is in
[docs/deployment.md](docs/deployment.md); operator workflows are in
[docs/operations.md](docs/operations.md).

## Verification

Default smoke is offline and makes no network, database, bucket, or browser
changes:

```sh
bash tests/smoke.sh
```

It checks the handoff documents and shell syntax only. To additionally test
whether the public HTTPS homepage responds (not authentication, content
authorization, storage, or restore correctness), opt in explicitly:

```sh
DV_SMOKE_NETWORK=1 bash tests/smoke.sh
```

Run PHP verification from any directory with Docker available:

```sh
./scripts/verify-php.sh
```

It validates Compose with `docker compose config --quiet`, then uses the
official `composer:2` container to install dependencies, run PHPUnit, and run
PHPCS. Quiet Compose validation deliberately avoids rendering values from the
real `.env` file. Browser tests and their isolated table namespace are
documented in [tests/E2E/README.md](tests/E2E/README.md).

## Repository map

- `wp-content/plugins/derma-vault/` — membership, content, storage, audit, and security plugin.
- `wp-content/themes/derma-vault/` — member-facing UI and guarded routes.
- `docs/` — requirements, screen map, schema, deployment, operations, and backup/restore runbooks.
- `tests/` — PHP tests, browser E2E fixtures, and this repository's smoke checks.
- `bin/` — scoped encrypted backups and offline artifact verification. Live restore is disabled.

Recovery is a release blocker: `bin/restore.sh` always refuses before any data
operation. A verified backup is not proof of data restoration or application
recovery; see [the recovery runbook](docs/backup-restore.md).

Secrets, runtime administrator credentials, backups, and test artifacts are
not source-controlled and must never be pasted into tickets, logs, or commits.
