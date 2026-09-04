# Derma Vault

## PHP verification

Run the reproducible PHP verification command from any directory with Docker
available:

```sh
./scripts/verify-php.sh
```

It validates Compose with `docker compose config --quiet`, then uses the
official `composer:2` container to install dependencies, run PHPUnit, and run
PHPCS. The quiet Compose validation deliberately avoids rendering values from
the real `.env` file to terminal output.
