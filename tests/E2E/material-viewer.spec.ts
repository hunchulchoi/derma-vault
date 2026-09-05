import { test, expect } from '@playwright/test';

const base = process.env.DV_BASE_URL || 'http://127.0.0.1:18081';
test.beforeEach(async ({ page }) => {
  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an approved fixture member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await page.goto(base + '/materials/e2e-dv_material/');
});

test('authorized viewer renders server watermark and closes an expired session', async ({ page }) => {
  await page.route('**/derma-vault/v1/materials/*/view', route => route.fulfill({ json: {
    url: base + '/__synthetic-viewer-image.png', mimeType: 'image/png', downloadAllowed: false,
    expiresAt: Math.floor(Date.now() / 1000) + 2,
    watermark: { name: '예시 열람자', hospital: '예시 의원', viewedAt: '2026-09-05T00:00:00Z' },
  } }));
  await page.route('**/__synthetic-viewer-image.png', route => route.fulfill({ contentType: 'image/png', body: Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jXioAAAAASUVORK5CYII=', 'base64') }));
  await page.getByRole('button', { name: '자료 열기', exact: true }).click();
  await expect(page.locator('.document-watermark')).toContainText('예시 열람자 · 예시 의원');
  await expect(page.locator('.document-image')).toBeVisible();
  await expect(page.locator('[data-material-download]')).not.toBeVisible();
  await expect(page.getByRole('status')).toContainText('만료되었습니다', { timeout: 5000 });
  await expect(page.locator('.document-image')).toHaveCount(0);
});

test('viewer rejects HTML and a retry can recover', async ({ page }) => {
  let request = 0;
  await page.route('**/derma-vault/v1/materials/*/view', route => {
    request++;
    return route.fulfill({ json: { url: base + '/__synthetic-document.pdf', mimeType: request === 1 ? 'text/html' : 'application/pdf', downloadAllowed: false, expiresAt: Math.floor(Date.now() / 1000) + 120, watermark: { name: '예시', hospital: '검증', viewedAt: '2026-09-05T00:00:00Z' } } });
  });
  await page.route('**/__synthetic-document.pdf', route => route.fulfill({ contentType: 'application/pdf', body: '%PDF-1.4\n%%EOF' }));
  await page.getByRole('button', { name: '자료 열기', exact: true }).click();
  await expect(page.getByRole('status')).toContainText('이 파일 형식은 웹에서 열 수 없습니다');
  await expect(page.getByTitle('보호 자료 보기')).not.toBeVisible();
  await page.getByRole('button', { name: '다시 시도', exact: true }).click();
  await expect(page.getByTitle('보호 자료 보기')).toBeVisible();
  await expect(page.getByTitle('보호 자료 보기')).toHaveAttribute('src', /#toolbar=0&navpanes=0$/);
});

test('viewer never opens an already expired response', async ({ page }) => {
  await page.route('**/derma-vault/v1/materials/*/view', route => route.fulfill({ json: { url: base + '/old.pdf', mimeType: 'application/pdf', expiresAt: 1, downloadAllowed: false, watermark: { name: '예시' } } }));
  await page.getByRole('button', { name: '자료 열기', exact: true }).click();
  await expect(page.getByRole('status')).toContainText('만료되었습니다');
  await expect(page.getByTitle('보호 자료 보기')).not.toHaveAttribute('src');
});
