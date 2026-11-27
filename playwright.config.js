const { defineConfig, devices } = require('@playwright/test');

const configuredBaseUrl = process.env.WIKIPLANT_BASE_URL;
const rawBaseUrl = configuredBaseUrl && configuredBaseUrl.includes('/COS10026-WikiPlant')
  ? configuredBaseUrl
  : 'http://localhost/COS10026-WikiPlant';
const baseURL = `${rawBaseUrl.replace(/\/+$/, '')}/`;

module.exports = defineConfig({
  testDir: './tests',
  timeout: 30_000,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL,
    trace: 'on-first-retry',
    screenshot: 'only-on-failure'
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'], channel: 'chrome' }
    }
  ]
});
