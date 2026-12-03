#!/usr/bin/env node
// Phase 6 exit check: Lighthouse mobile performance >= LH_MIN_SCORE (default 85) under a
// throttled 3G profile, on the home page and a product page of a running production build.
//
//   BASE_URL=http://localhost:3000 API_URL=http://localhost:8000 pnpm lighthouse
//
// Throttling is applied per request by Chrome (LH_THROTTLING=devtools, the default). Lighthouse's
// "simulate" mode estimates from an unthrottled trace; against a local server every request finishes
// before first paint, and it then charges an image LCP for all of them (product page: simulated
// LCP 5.0 s vs 2.4 s measured). Run with LH_THROTTLING=simulate to compare.
//
// Chrome comes from CHROME_PATH (default: Playwright's Chromium).
// Reports are written to lighthouse-reports/ (gitignored).
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { chromium } from '@playwright/test';
import lighthouse from 'lighthouse';
import * as chromeLauncher from 'chrome-launcher';

const BASE_URL = (process.env.BASE_URL ?? 'http://localhost:3000').replace(/\/$/, '');
const API_URL = (process.env.API_URL ?? 'http://localhost:8000').replace(/\/$/, '');
const MIN = Number(process.env.LH_MIN_SCORE ?? 85);
const RUNS = Number(process.env.LH_RUNS ?? 3);

// 3G: 300 ms RTT, 700 kbps, 4x CPU slowdown (mid-range phone). requestLatencyMs and the
// download/upload fields are what devtools throttling applies; rtt/throughput feed simulate mode.
const THROTTLING = {
  rttMs: 300,
  throughputKbps: 700,
  requestLatencyMs: 300 * 3.75,
  downloadThroughputKbps: 700 * 0.9,
  uploadThroughputKbps: 700 * 0.9,
  cpuSlowdownMultiplier: 4,
};

async function productPath() {
  const res = await fetch(`${API_URL}/api/v1/products?per_page=24`, { headers: { Accept: 'application/json' } });
  if (!res.ok) throw new Error(`API ${res.status} listing products`);
  const { data } = await res.json();
  const withImage = data.find((l) => l.product.image) ?? data[0];
  if (!withImage) throw new Error('No products: seed the demo catalogue first');
  return `/ps/p/${withImage.product.uuid}`;
}

const pages = [['home', '/ps'], ['product', await productPath()]];
const chrome = await chromeLauncher.launch({
  chromePath: process.env.CHROME_PATH || chromium.executablePath(),
  chromeFlags: ['--headless=new', '--no-sandbox', '--disable-gpu'],
});
mkdirSync('lighthouse-reports', { recursive: true });

let failed = false;
try {
  for (const [name, path] of pages) {
    const scores = [];
    let best;
    for (let i = 0; i < RUNS; i++) {
      const result = await lighthouse(`${BASE_URL}${path}`, {
        port: chrome.port,
        output: 'html',
        logLevel: 'error',
        onlyCategories: ['performance'],
        formFactor: 'mobile',
        screenEmulation: { mobile: true, width: 412, height: 823, deviceScaleFactor: 1.75, disabled: false },
        throttlingMethod: process.env.LH_THROTTLING ?? 'devtools',
        throttling: THROTTLING,
      });
      const score = Math.round((result.lhr.categories.performance.score ?? 0) * 100);
      scores.push(score);
      if (!best || score >= best.score) best = { score, result };
    }
    // Lighthouse scores vary run to run; the median is the documented way to judge them.
    const median = [...scores].sort((a, b) => a - b)[Math.floor(scores.length / 2)];
    const a = best.result.lhr.audits;
    writeFileSync(join('lighthouse-reports', `${name}.html`), best.result.report);
    console.log(
      `${name.padEnd(8)} ${path}\n  performance median ${median} (runs ${scores.join(', ')})` +
        `  FCP ${a['first-contentful-paint'].displayValue}  LCP ${a['largest-contentful-paint'].displayValue}` +
        `  TBT ${a['total-blocking-time'].displayValue}  CLS ${a['cumulative-layout-shift'].displayValue}`,
    );
    if (median < MIN) {
      failed = true;
      console.error(`  FAIL: below ${MIN}`);
    }
  }
} finally {
  await chrome.kill();
}
process.exit(failed ? 1 : 0);
