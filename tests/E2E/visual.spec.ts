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

test('home brand artwork stays decorative and leaves the primary action usable', async ({ page }) => {
  await page.goto(base);
  const artwork = page.locator('.intro-artwork');
  await expect(artwork).toHaveAttribute('aria-hidden', 'true');
  await expect(artwork).toHaveCSS('pointer-events', 'none');
  await expect(page.locator('.intro-copy .button')).toBeVisible();
});

test('public home brings membership guidance into a compact reading flow', async ({ page }) => {
  for (const viewport of [
    { width: 1440, height: 900, guideTopLimit: 800 },
    { width: 390, height: 844, guideTopLimit: 950 },
  ]) {
    await page.setViewportSize(viewport);
    await page.goto(base);
    await page.evaluate(() => document.fonts.ready);
    const guideTop = await page.locator('.public-guide').evaluate((element) => element.getBoundingClientRect().top);
    expect(guideTop).toBeLessThan(viewport.guideTopLimit);
  }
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
