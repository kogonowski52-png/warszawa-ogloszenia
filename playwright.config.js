import { defineConfig, devices } from '@playwright/test';

const port = process.env.PROTOTYPE_TEST_PORT ?? '4174';
const origin = `http://127.0.0.1:${port}`;
const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;

export default defineConfig({
  testDir: './tests',
  fullyParallel: true,
  forbidOnly: Boolean(process.env.CI),
  workers: 3,
  timeout: 30_000,
  reporter: process.env.CI ? [['github'], ['html', { open: 'never' }], ['json', { outputFile: 'test-results/playwright.json' }]] : [['list']],
  use: {
    ...devices['Desktop Chrome'],
    baseURL: origin + '/ogloszenia/',
    launchOptions: executablePath ? { executablePath } : {},
    trace: 'retain-on-failure',
  },
  webServer: {
    command: 'npm run dev',
    url: origin + '/ogloszenia/',
    reuseExistingServer: false,
    timeout: 10_000,
    env: { PROTOTYPE_HOST: '127.0.0.1', PROTOTYPE_PORT: port },
  },
});
