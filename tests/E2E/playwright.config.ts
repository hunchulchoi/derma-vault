import { defineConfig } from '@playwright/test';

export default defineConfig({
  testDir: '.',
  outputDir: '../../test-results',
  workers: 1,
  use: {
    headless: true,
    launchOptions: process.env.DV_BROWSER_EXECUTABLE ? { executablePath: process.env.DV_BROWSER_EXECUTABLE } : {},
  },
});
