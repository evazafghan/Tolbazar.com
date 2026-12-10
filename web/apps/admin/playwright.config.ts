import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end tests of the admin site (production build) against a real API with the DEMO staff accounts
 * (start it with e2e/backend.sh). Staff work on desktops, but every screen must also work on a phone.
 */
const PORT = Number(process.env.E2E_WEB_PORT ?? 3300);
const API = process.env.E2E_API_URL ?? 'http://127.0.0.1:8002/api/v1';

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
