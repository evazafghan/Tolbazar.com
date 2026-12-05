import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end and RTL visual tests against a production build of the customer site and a
 * real API seeded with the demo catalogue (start it with e2e/backend.sh).
 */
const PORT = Number(process.env.E2E_WEB_PORT ?? 3100);
const API = process.env.E2E_API_URL ?? 'http://127.0.0.1:8001/api/v1';

export default defineConfig({
  testDir: './e2e',
  fullyParallel: false,
  workers: 1,
  retries: process.env.CI ? 1 : 0,
  reporter: process.env.CI ? [['github'], ['list']] : 'list',
  expect: { toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: 'disabled' } },
  // Baselines are rendered in CI (web workflow, "snapshots" job); text anti-aliasing differs
  // between machines, so other machines skip the pixel comparison unless E2E_VISUAL=1.
  ignoreSnapshots: !process.env.CI && !process.env.E2E_VISUAL,
  snapshotPathTemplate: '{testDir}/__screenshots__/{testFilePath}/{arg}{ext}',
  use: {
    baseURL: `http://127.0.0.1:${PORT}`,
    trace: 'off',
    ...devices['Pixel 7'],
    // Pixel 7 sets deviceScaleFactor 2.625; snapshots use 1 to stay small and stable.
    deviceScaleFactor: 1,
  },
  projects: [{ name: 'mobile-chromium', use: { browserName: 'chromium' } }],
  webServer: {
    command: `node scripts/copy-fonts.mjs && next build && next start --port ${PORT}`,
    url: `http://127.0.0.1:${PORT}/ps`,
    timeout: 240_000,
    reuseExistingServer: !process.env.CI,
    env: {
      API_URL: API,
      // Product photos are served on the site's origin as in production (e2e/backend.sh sets
      // MEDIA_URL); this build proxies them to the test API (dev/test-only rewrite).
      MEDIA_ORIGIN: process.env.E2E_MEDIA_ORIGIN ?? `http://localhost:${PORT}`,
      MEDIA_PROXY_TARGET: new URL(API).origin,
      NEXT_TELEMETRY_DISABLED: '1',
    },
  },
});
