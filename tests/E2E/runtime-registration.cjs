// Real local-only multipart registration and administrator approval regression.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const assert = require('node:assert/strict');
const crypto = require('node:crypto');
const base = 'http://127.0.0.1:18081';
const docker = args => execFileSync('docker', ['compose', 'exec', '-T', 'e2e', ...args], { encoding: 'utf8' });
(async () => {
  const credentials = JSON.parse(docker(['cat', '/tmp/dv-e2e-credentials.json']));
  const suffix = crypto.randomBytes(5).toString('hex');
  const email = `registration-${suffix}@example.invalid`;
  const password = crypto.randomBytes(20).toString('hex');
  const browser = await chromium.launch({ headless: true, executablePath: process.env.DV_BROWSER_EXECUTABLE });
  try {
    const memberContext = await browser.newContext();
    const page = await memberContext.newPage();
    await page.goto(base + '/register/');
    for (const [name, value] of Object.entries({name:'가입 검증 회원',hospital:'가입 검증 의원',email,phone:'010-1234-5678',password,identifier:'123456'})) {
      await page.locator(`[name="${name}"]`).fill(value);
    }
    await page.locator('[name="identifier_type"]').selectOption('medical_license');
    await page.locator('[name="evidence"]').setInputFiles({
      name: 'synthetic-evidence.png', mimeType: 'image/png',
      buffer: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jN1kAAAAASUVORK5CYII=', 'base64'),
    });
    await page.locator('[name="privacy_consent"]').check();
    await page.getByRole('button', { name: /회원가입 신청/ }).click();
    await page.waitForURL('**/pending/?registered=1');
    const memberId = Number(docker(['php','/tmp/wp-cli.phar','--allow-root','eval',`echo get_user_by('email','${email}')->ID;`]).trim());
    assert.ok(memberId > 0);
    await page.goto(base + '/login/');
    await page.locator('[name="email"]').fill(email);
    await page.locator('[name="password"]').fill(password);
    await page.getByRole('button', { name: /^로그인/ }).click();
    await page.waitForURL('**/pending/**');
    const denied = await page.request.get(base + '/wp-json/derma-vault/v1/materials/1/view');
    assert.ok([401,403].includes(denied.status()));
    const adminContext = await browser.newContext();
    const admin = await adminContext.newPage();
    await admin.goto(base + '/wp-login.php');
    await admin.locator('#user_login').fill(credentials.admin.username);
    await admin.locator('#user_pass').fill(credentials.admin.password);
    await admin.locator('#wp-submit').click();
    await admin.waitForURL('**/wp-admin/**');
    await admin.goto(base + '/wp-admin/admin.php?page=derma-vault-members&member=' + memberId);
    await admin.locator('button[value="approve"]').click();
    await admin.waitForURL('**updated=1');
    const status = docker(['php','/tmp/wp-cli.phar','--allow-root','eval',`echo get_user_meta(${memberId},'derma_membership_status',true);`]).trim();
    assert.equal(status, 'approved');
    await page.goto(base + '/videos/');
    assert.equal(new URL(page.url()).pathname, '/videos/');
    assert.ok(await page.locator('main').isVisible());
    console.log('PASS: real evidence upload, pending login, unauthorized REST denial, admin approval and approved archive access.');
    console.log('Synthetic test account and evidence retained in isolated E2E namespace for inspection.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
