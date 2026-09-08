import { test, expect } from '@playwright/test';

const base = process.env.DV_BASE_URL || 'http://127.0.0.1:8080';

test('visitors reach login before any protected archive', async ({ page }) => {
  for (const path of ['/videos/', '/materials/', '/seminars/', '/notices/']) {
    await page.goto(base + path);
    await expect(page).toHaveURL(/\/login\//);
    await expect(page.getByRole('heading', { name: '다시 만나 반갑습니다.' })).toBeVisible();
    await expect(page.locator('iframe')).toHaveCount(0);
  }
});

test('registration has labeled evidence and consent controls', async ({ page }) => {
  await page.goto(base + '/register/');
  await expect(page.getByLabel('이름', { exact: true })).toBeVisible();
  await expect(page.getByLabel('증빙 서류', { exact: true })).toHaveAttribute('type', 'file');
  await expect(page.getByRole('checkbox')).not.toBeChecked();
  await expect(page.locator('form[enctype="multipart/form-data"]')).toHaveCount(1);
});

test('approved member searches and opens a webinar', async ({ page }) => {
  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an explicitly provisioned approved test member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page).toHaveURL(base + '/');
  await expect(page.locator('input[name="redirect_to"]')).toHaveCount(0);
  await page.goto(base + '/videos/');
  const archiveSearch = page.locator('#main').getByRole('search');
  await archiveSearch.getByRole('searchbox', { name: '영상 검색' }).fill(process.env.DV_TEST_SEARCH || '예시');
  await archiveSearch.getByRole('button', { name: '검색', exact: true }).click();
  await expect(page.locator('main')).toContainText('검색 결과');
  const first = page.locator('.content-card h2 a').first();
  await expect(first).toBeVisible();
  await first.click();
  await expect(page.locator('main h1')).toBeVisible();
  await expect(page.getByTitle('Vimeo 영상 플레이어').or(page.getByText('영상을 준비하고 있습니다.'))).toBeVisible();
  for (const width of [1440, 390]) {
    await page.setViewportSize({ width, height: width === 1440 ? 900 : 844 });
    for (const route of ['/', '/videos/', '/materials/', '/seminars/', '/notices/', '/profile/']) {
      await page.goto(base + route);
      await expect(page.locator('main')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
      await page.screenshot({ path: `test-results/member-${width}-${route.replaceAll('/', '') || 'home'}.png`, fullPage: true, animations: 'disabled' });
    }
  }
});

test('approved member home prioritizes recently published content', async ({ page }) => {
  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an explicitly provisioned approved test member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page).toHaveURL(base + '/');
  await expect(page.locator('.home-intro')).toHaveCount(0);
  await expect(page.locator('.member-home')).toBeVisible();
  await expect(page.getByRole('heading', { name: '내가 신청한 세미나' })).toBeVisible();
  await expect(page.getByRole('heading', { name: '최근 공개된 영상' })).toBeVisible();
  await expect(page.getByRole('heading', { name: '최신 자료' })).toBeVisible();
  await expect(page.locator('.member-material-list')).toBeVisible();
  await expect(page.locator('.member-material-row').first()).toBeVisible();
  await expect(page.locator('.member-material-row a').first()).toHaveAttribute('href', /open=1/);
  await expect(page.getByRole('heading', { name: '다가오는 세미나' })).toBeVisible();
  await expect(page.getByRole('heading', { name: '새 공지' })).toBeVisible();
});

test('pending members cannot open protected content', async ({ page }) => {
  test.skip(!process.env.DV_PENDING_EMAIL || !process.env.DV_PENDING_PASSWORD, 'Requires a pending test member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_PENDING_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_PENDING_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page).toHaveURL(/\/pending\//);
  for (const route of ['/videos/', '/materials/', '/seminars/', '/notices/', '/videos/e2e-dv_video/']) {
    await page.goto(base + route);
    await expect(page).toHaveURL(/\/pending\//);
    await expect(page.locator('iframe')).toHaveCount(0);
    await expect(page.locator('main')).not.toContainText('[예시]');
  }
});

test('invalid login explains how to recover', async ({ page }) => {
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill('nobody@example.invalid');
  await page.getByLabel('비밀번호', { exact: true }).fill('incorrect-test-password');
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('이메일과 비밀번호');
});

test('staff cannot bypass native MFA through member sign-in', async ({ page, context }) => {
  test.skip(!process.env.DV_ADMIN_EMAIL || !process.env.DV_ADMIN_PASSWORD, 'Requires a privileged test member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_ADMIN_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_ADMIN_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('추가 인증');
  await expect(page.getByRole('link', { name: '관리자 로그인' })).toHaveAttribute('href', /wp-login\.php/);
  expect((await context.cookies()).filter(cookie => cookie.name.startsWith('wordpress_logged_in_'))).toHaveLength(0);
});
