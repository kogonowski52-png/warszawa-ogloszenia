import { defineConfig, devices } from '@playwright/test';

const origin = 'http://127.0.0.1:4173';
const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;

export default defineConfig({
  testDir: './tests',
  fullyParallel: true,
  forbidOnly: Boolean(process.env.CI),
  workers: 3,
  timeout: 30_000,
  reporter: process.env.CI ? [['github'], ['html', { open: 'never' }]] : [['list']],
  use: {
    ...devices['Desktop Chrome'],
    baseURL: origin + '/ogloszenia/',
    launchOptions: executablePath ? { executablePath } : {},
    trace: 'retain-on-failure',
  },
  webServer: {
    command: 'npm run dev',
    url: origin + '/ogloszenia/',
    reuseExistingServer: !process.env.CI,
    timeout: 10_000,
    env: { PROTOTYPE_HOST: '127.0.0.1', PROTOTYPE_PORT: '4173' },
  },
});
