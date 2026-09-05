import { test, expect } from '@playwright/test';
const base = process.env.DV_BASE_URL || 'http://127.0.0.1:18081';

test.beforeEach(async ({ page }) => {
  test.skip(!process.env.DV_QUERY_FIXTURES || !process.env.DV_MEMBER_PASSWORD, 'Requires isolated query fixtures.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
});

test('archive search includes indexed presenter metadata and a taxonomy filter', async ({ page }) => {
  await page.goto(base + '/videos/');
  await page.getByRole('searchbox', { name: '영상 검색' }).fill('검색검증연자');
  await page.getByRole('combobox', { name: '주제', exact: true }).selectOption('e2e-category');
  await page.getByRole('button', { name: '검색', exact: true }).click();
  await expect(page.locator('.content-card')).toHaveCount(1);
  await expect(page.locator('.content-card')).toContainText('[예시] 리프팅 교육 영상');
  await expect(page.getByRole('combobox', { name: '주제', exact: true })).toHaveValue('e2e-category');
  await page.getByRole('searchbox', { name: '영상 검색' }).fill('존재하지않는검증검색어');
  await page.getByRole('button', { name: '검색', exact: true }).click();
  await expect(page.getByRole('heading', { name: '검색 결과가 없습니다.' })).toBeVisible();
});

test('server pagination preserves sort and importance filters return matching notices', async ({ page }) => {
  await page.goto(base + '/notices/?sort=oldest');
  await expect(page.locator('.content-card')).toHaveCount(9);
  const firstTitle = await page.locator('.content-card h2').first().textContent();
  await page.getByRole('link', { name: '다음', exact: true }).click();
  await expect(page).toHaveURL(/\/page\/2\//);
  await expect(page.getByRole('combobox', { name: '정렬', exact: true })).toHaveValue('oldest');
  expect(await page.locator('.content-card h2').allTextContents()).not.toContain(firstTitle);
  await page.goto(base + '/notices/?important=1');
  await expect(page.locator('.content-card')).toHaveCount(1);
  await expect(page.locator('.content-card .badge')).toHaveText('중요');
});
