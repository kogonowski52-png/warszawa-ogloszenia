import { defineConfig, devices } from '@playwright/test';

const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;
const fixture = process.env.STAGE03_FIXTURE_SESSION_FILE;

export default defineConfig({
  testDir: './tests-portal',
  workers: 2,
  reporter: [['list'], ['json', { outputFile: `test-results-stage03/playwright${fixture ? '-fixture' : ''}.json` }]],
  outputDir: `test-results-stage03/traces${fixture ? '-fixture' : ''}`,
  use: {
    ...devices['Desktop Chrome'],
    baseURL: process.env.STAGE03_URL ?? 'http://127.0.0.1:4180/ogloszenia/',
    launchOptions: executablePath ? { executablePath } : {},
    trace: fixture ? 'off' : 'retain-on-failure',
  },
});
