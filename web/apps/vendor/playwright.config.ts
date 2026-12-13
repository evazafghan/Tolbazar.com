import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end tests of the vendor site (production build) against a real API seeded with the DEMO vendor accounts
 * (start it with e2e/backend.sh). Many owners run a shop from a phone: the phone project covers the main flows.
 */
const PORT = Number(process.env.E2E_WEB_PORT ?? 3500);
const API = process.env.E2E_API_URL ?? 'http://127.0.0.1:8003/api/v1';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['github'], ['list']] : 'list',
  use: { baseURL: `http://127.0.0.1:${PORT}`, trace: 'off' },
  projects: [
    { name: 'desktop-chromium', use: { ...devices['Desktop Chrome'] }, grepInvert: /@mobile/ },
    { name: 'mobile-chromium', use: { ...devices['Pixel 7'] }, grep: /@mobile/ },
  ],
  webServer: {
    command: `node scripts/copy-fonts.mjs && next build && next start --port ${PORT}`,
    url: `http://127.0.0.1:${PORT}/ps/signin`,
    timeout: 240_000,
    reuseExistingServer: !process.env.CI,
    env: { API_URL: API, NEXT_TELEMETRY_DISABLED: '1' },
  },
});
