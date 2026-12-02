import { defineConfig, devices } from '@playwright/test';

const executablePath = process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH;
const phase = process.env.STAGE05_PHASE;
const suffix = phase ? `-${phase}` : '';
const certificate = process.env.STAGE05_TLS_SPKI;

export default defineConfig({
  testDir: './tests-portal',
  workers: 2,
  forbidOnly: Boolean(process.env.CI),
  reporter: [['list'], ['json', { outputFile: `test-results-stage05/playwright${suffix}.json` }]],
  outputDir: `test-results-stage05/traces${suffix}`,
  use: {
    ...devices['Desktop Chrome'],
    baseURL: process.env.STAGE05_URL ?? 'https://127.0.0.1:4443/ogloszenia/',
    launchOptions: { executablePath, args: certificate ? [`--ignore-certificate-errors-spki-list=${certificate}`] : [] },
    trace: phase ? 'off' : 'retain-on-failure',
  },
});
