# Browser verification

These tests run against a real WordPress instance. The local fixture uses the isolated `dv_e2e_20260905_` tables and the `e2e` Compose service. Never point the registration or seed scripts at production.

Install `@playwright/test` in your development environment, then run:

```sh
npx playwright test --config tests/E2E/playwright.config.ts
```

Set `DV_BASE_URL`, `DV_MEMBER_EMAIL`, `DV_MEMBER_PASSWORD`, `DV_PENDING_EMAIL`, `DV_PENDING_PASSWORD`, `DV_ADMIN_EMAIL`, and `DV_ADMIN_PASSWORD` to use explicitly provisioned fixtures. Credential-dependent tests skip when their fixtures are absent. Never commit credentials.

For the local Compose fixture, `node tests/E2E/run-local.cjs` reads synthetic credentials directly from the test container into the child process, without printing them. Pass `--grep` to select a test. Set `DV_BROWSER_EXECUTABLE` if using an already installed Chromium executable instead of Playwright's bundled version.

`member-journey.spec.ts` verifies real server membership gates, search, detail routes, invalid-login recovery, and privileged-account handoff to native MFA. `visual.spec.ts` checks desktop/mobile overflow, headings and keyboard menu dismissal. Full-page captures are written to `test-results/`.

For real indexed metadata, taxonomy and pagination tests, prepare the isolated fixtures with `docker compose exec -T e2e php < tests/E2E/seed-query-fixtures.php`, then run with `DV_QUERY_FIXTURES=1`. The fixture script refuses any database prefix other than the dedicated E2E namespace. `archive-query.spec.ts` checks actual server filtering, a metadata-only search term, empty state and the next result page.

`material-viewer.spec.ts` deliberately intercepts the signed-URL response to verify client watermark, MIME rejection, retry and expiry behavior. Its synthetic image and minimal PDF do **not** establish that a production file or Vimeo video exists. Real storage/registration integration is verified separately.
