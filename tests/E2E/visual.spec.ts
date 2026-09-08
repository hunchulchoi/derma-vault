import { test, expect } from '@playwright/test';

const base = process.env.DV_BASE_URL || 'http://127.0.0.1:8080';

test('brand mark and browser icons are available', async ({ page, request }) => {
  await page.goto(base);
  const brand = page.locator('.site-header .brand');
  await expect(brand).toHaveAccessibleName('Derma Vault 홈');
  await expect(brand.locator('img.brand-mark')).toBeVisible();
  await expect(page.locator('link[rel="icon"][type="image/svg+xml"]')).toHaveAttribute('href', /favicon\.svg/);
  await expect(page.locator('link[rel="icon"][sizes="32x32"]')).toHaveAttribute('href', /favicon-32\.png/);
  await expect(page.locator('link[rel="apple-touch-icon"]')).toHaveAttribute('href', /apple-touch-icon\.png/);

  for (const path of ['/wp-content/themes/derma-vault/assets/brand/logo-mark.svg', '/wp-content/themes/derma-vault/assets/brand/favicon.svg', '/wp-content/themes/derma-vault/assets/brand/favicon-32.png', '/wp-content/themes/derma-vault/assets/brand/apple-touch-icon.png']) {
    const response = await request.get(base + path);
    expect(response.ok(), `${path} should be served`).toBe(true);
  }
});

test('home photograph stays decorative and leaves the primary action usable', async ({ page }) => {
  await page.goto(base);
  const media = page.locator('.home-hero-media');
  await expect(media).toHaveAttribute('aria-hidden', 'true');
  await expect(media).toHaveCSS('pointer-events', 'none');
  await expect(page.locator('.intro-copy .button')).toBeVisible();
});

test('home and login heroes use locally served editorial photography', async ({ page, request }) => {
  await page.goto(base);
  const homePhoto = page.locator('.home-hero-photo');
  await expect(homePhoto).toBeVisible();
  await expect(homePhoto).toHaveAttribute('alt', '');

  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(base + '/login/');
  const loginPhoto = page.locator('.auth-hero-photo');
  await expect(loginPhoto).toBeVisible();
  await expect(loginPhoto).toHaveAttribute('alt', '');

  for (const path of [
    '/wp-content/themes/derma-vault/assets/images/home-seminar-hero.png',
    '/wp-content/themes/derma-vault/assets/images/login-learning-hero.png',
  ]) {
    const response = await request.get(base + path);
    expect(response.ok(), `${path} should be served`).toBe(true);
    expect(response.headers()['content-type']).toMatch(/^image\/png/);
  }
});

test('login keeps demo access as a compact final option', async ({ page }) => {
  await page.goto(base + '/login/');
  const section = page.locator('.auth-form-section');
  const standardLogin = section.locator('form.member-form');
  const demoLogin = section.locator('form.demo-login-form');

  await expect(page.getByText('데모 테스트용', { exact: true })).toBeVisible();
  await expect(section.locator('.demo-login-box')).toHaveCount(0);
  await expect(page.locator('.demo-banner-form')).toHaveCount(0);
  await expect(demoLogin.getByRole('button', { name: '데모 ID로 로그인', exact: true })).toBeVisible();
  expect(await standardLogin.evaluate((form, demo) => Boolean(form.compareDocumentPosition(demo as Node) & Node.DOCUMENT_POSITION_FOLLOWING), await demoLogin.elementHandle())).toBe(true);
});

test('public home brings membership guidance into a compact reading flow', async ({ page }) => {
  for (const viewport of [
    { width: 1440, height: 900, guideTopLimit: 800, paddingLimit: 55 },
    { width: 390, height: 844, guideTopLimit: 1200, paddingLimit: 28 },
  ]) {
    await page.setViewportSize(viewport);
    await page.goto(base);
    await page.evaluate(() => document.fonts.ready);
    const guideTop = await page.locator('.public-guide').evaluate((element) => element.getBoundingClientRect().top);
    const paddingTop = await page.locator('.home-intro').evaluate((element) => Number.parseFloat(getComputedStyle(element).paddingTop));
    expect(guideTop).toBeLessThan(viewport.guideTopLimit);
    expect(paddingTop).toBeLessThanOrEqual(viewport.paddingLimit);
  }
});

test('home directory stays text-led without decorative category icons', async ({ page }) => {
  await page.goto(base);
  const directoryRows = page.locator('.directory-row');
  await expect(directoryRows).toHaveCount(4);
  await expect(directoryRows.locator('.directory-arrow')).toHaveCount(4);
  await expect(directoryRows.locator('.directory-context-icon')).toHaveCount(0);
  await expect(directoryRows.nth(0)).toHaveAccessibleName(/영상 아카이브/);
  await expect(directoryRows.nth(1)).toHaveAccessibleName(/자료 라이브러리/);
  await expect(directoryRows.nth(2)).toHaveAccessibleName(/세미나 일정/);
  await expect(directoryRows.nth(3)).toHaveAccessibleName(/공지사항/);
  await expect(page.locator('.membership-step > .icon')).toHaveCount(3);
});

test('header navigation pairs every menu label with a decorative icon', async ({ page }) => {
  await page.goto(base);
  const navigation = page.getByRole('navigation', { name: '주 메뉴' });
  for (const name of ['영상 아카이브', '자료 라이브러리', '세미나 일정', '공지사항', '로그인', '회원가입']) {
    const icon = navigation.getByRole('link', { name, exact: true }).locator('svg.icon');
    await expect(icon).toHaveCount(1);
    await expect(icon).toHaveAttribute('aria-hidden', 'true');
  }
});

test('secondary header actions use the light green button treatment', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base);

  const membership = page.getByRole('link', { name: '회원가입', exact: true });
  const search = page.getByRole('button', { name: '검색', exact: true });
  for (const control of [membership, search]) {
    await expect(control).toHaveCSS('background-color', 'rgb(220, 234, 228)');
    await expect(control).toHaveCSS('color', 'rgb(23, 79, 69)');
    await expect(control).toHaveCSS('border-color', 'rgb(185, 210, 200)');
  }

  await membership.hover();
  await expect(membership).toHaveCSS('background-color', 'rgb(23, 92, 80)');
  await expect(membership).toHaveCSS('color', 'rgb(255, 255, 255)');
});

test('approved member header gives search more room with a compact icon-only logout', async ({ page }) => {
  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an approved member.');
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();

  const logout = page.getByRole('link', { name: '로그아웃', exact: true });
  await expect(logout).toBeVisible();
  expect((await logout.textContent())?.trim()).toBe('');
  expect((await logout.boundingBox())?.width ?? 0).toBeLessThanOrEqual(48);
  expect((await page.locator('.header-search').boundingBox())?.width ?? 0).toBeGreaterThan(400);
});

test('header and breadcrumb icons remain legible beside their labels', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base + '/login/');
  const headerIconWidth = await page.getByRole('navigation', { name: '주 메뉴' }).locator('.nav-icon').first().evaluate(element => element.getBoundingClientRect().width);
  const breadcrumbIconWidth = await page.getByRole('navigation', { name: '현재 위치' }).locator('.breadcrumb-icon').first().evaluate(element => element.getBoundingClientRect().width);
  expect(headerIconWidth).toBeGreaterThanOrEqual(12);
  expect(breadcrumbIconWidth).toBeGreaterThanOrEqual(10);
});

for (const viewport of [{ width: 1440, height: 900 }, { width: 390, height: 844 }]) {
  test(`public interface at ${viewport.width}px`, async ({ page }) => {
    await page.setViewportSize(viewport);
    for (const route of ['/', '/login/', '/register/', '/pending/']) {
      await page.goto(base + route);
      await page.evaluate(() => document.fonts.ready);
      await expect(page.locator('main')).toBeVisible();
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
      await expect(page.locator('h1')).toHaveCount(1);
      await page.screenshot({ path: `test-results/visual-${viewport.width}-${route.replaceAll('/', '') || 'home'}.png`, fullPage: true, animations: 'disabled' });
    }
  });
}

test('mobile navigation supports keyboard dismissal', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto(base);
  const menu = page.getByRole('button', { name: '메뉴 열기' });
  await menu.click();
  await expect(menu).toHaveAttribute('aria-expanded', 'true');
  await page.keyboard.press('Escape');
  await expect(menu).toHaveAttribute('aria-expanded', 'false');
  await expect(menu).toBeFocused();
});

test('content surfaces use compact borders and an asymmetric member grid', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base);
  const publicRhythm = await page.locator('.home-intro').evaluate(element => ({
    paddingTop: Number.parseFloat(getComputedStyle(element).paddingTop),
    paddingBottom: Number.parseFloat(getComputedStyle(element).paddingBottom),
  }));
  expect(publicRhythm.paddingTop).toBeLessThanOrEqual(40);
  expect(publicRhythm.paddingBottom).toBeLessThanOrEqual(40);
  await expect(page.locator('.public-guide')).toHaveCSS('border-top-width', '1px');

  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an approved member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();
  await expect(page).toHaveURL(base + '/');
  const columns = await page.locator('.member-home-secondary').evaluate(element =>
    getComputedStyle(element).gridTemplateColumns.split(' ').map(Number.parseFloat),
  );
  expect(columns[0]).toBeGreaterThan(columns[1] * 1.3);
  await expect(page.locator('.member-home-secondary')).toHaveCSS('align-items', 'stretch');
  const secondaryHeights = await page.locator('.member-home-secondary > section').evaluateAll(elements =>
    elements.map(element => element.getBoundingClientRect().height),
  );
  expect(Math.max(...secondaryHeights) - Math.min(...secondaryHeights)).toBeLessThanOrEqual(1);
  await expect(page.locator('.member-home-secondary > section').first()).toHaveCSS('border-top-width', '1px');
  await expect(page.locator('.member-material-open')).toHaveCount(0);
});

test('editorial surfaces use restrained corners while controls stay compact', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base);

  await expect(page.locator('.public-guide')).toHaveCSS('border-radius', '8px');
  await expect(page.locator('.home-hero-media')).toHaveCSS('border-radius', '8px');

  await page.goto(base + '/login/');
  await expect(page.locator('.auth-aside')).toHaveCSS('border-radius', '8px');
  await expect(page.getByRole('button', { name: '로그인', exact: true })).toHaveCSS('border-radius', '4px');
});

test('public routes expose location breadcrumbs while home stays uncluttered', async ({ page }) => {
  await page.goto(base);
  await expect(page.getByRole('navigation', { name: '현재 위치' })).toHaveCount(0);

  await page.goto(base + '/login/');
  const breadcrumbs = page.getByRole('navigation', { name: '현재 위치' });
  await expect(breadcrumbs.getByRole('listitem')).toHaveCount(2);
  await expect(breadcrumbs.getByRole('link', { name: '홈', exact: true })).toHaveAttribute('href', base + '/');
  await expect(breadcrumbs.getByText('로그인', { exact: true })).toHaveAttribute('aria-current', 'page');
  await expect(breadcrumbs.locator('.breadcrumb-icon')).toHaveCount(2);
});

test('member content breadcrumbs preserve archive hierarchy', async ({ page }) => {
  test.skip(!process.env.DV_MEMBER_EMAIL || !process.env.DV_MEMBER_PASSWORD, 'Requires an approved member.');
  await page.goto(base + '/login/');
  await page.getByLabel('이메일', { exact: true }).fill(process.env.DV_MEMBER_EMAIL!);
  await page.getByLabel('비밀번호', { exact: true }).fill(process.env.DV_MEMBER_PASSWORD!);
  await page.getByRole('button', { name: '로그인', exact: true }).click();

  await page.goto(base + '/videos/');
  const archiveBreadcrumbs = page.getByRole('navigation', { name: '현재 위치' });
  await expect(archiveBreadcrumbs.getByText('영상 아카이브', { exact: true })).toHaveAttribute('aria-current', 'page');

  const firstVideo = page.locator('.content-card h2 a').first();
  const title = (await firstVideo.textContent())?.trim() ?? '';
  await firstVideo.click();
  const detailBreadcrumbs = page.getByRole('navigation', { name: '현재 위치' });
  await expect(detailBreadcrumbs.getByRole('link', { name: '영상 아카이브', exact: true })).toHaveAttribute('href', base + '/videos/');
  await expect(detailBreadcrumbs.getByText(title, { exact: true })).toHaveAttribute('aria-current', 'page');
  await expect(detailBreadcrumbs.locator('.breadcrumb-icon')).toHaveCount(2);
  await expect(detailBreadcrumbs.locator('[aria-current="page"] .breadcrumb-icon')).toHaveCount(0);
});
