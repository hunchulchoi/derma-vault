/** Run against the isolated local WP fixture without printing its credentials. */
const { execFileSync, spawnSync } = require('node:child_process');
const path = require('node:path');
const credentials = JSON.parse(execFileSync('docker', ['compose', 'exec', '-T', 'e2e', 'cat', '/tmp/dv-e2e-credentials.json'], { encoding: 'utf8' }));
const cli = path.join(path.dirname(require.resolve('playwright/package.json')), 'cli.js');
const result = spawnSync(process.execPath, [cli, 'test', '--config', path.join(__dirname, 'playwright.config.ts'), '--reporter=line', ...process.argv.slice(2)], {
  stdio: 'inherit',
  env: { ...process.env, DV_BASE_URL: process.env.DV_BASE_URL || 'http://127.0.0.1:18081', DV_MEMBER_EMAIL: 'approved@example.invalid', DV_MEMBER_PASSWORD: credentials.approved.password, DV_PENDING_EMAIL: 'pending@example.invalid', DV_PENDING_PASSWORD: credentials.pending.password, DV_ADMIN_EMAIL: 'admin@example.invalid', DV_ADMIN_PASSWORD: credentials.admin.password },
});
process.exit(result.status ?? 1);
