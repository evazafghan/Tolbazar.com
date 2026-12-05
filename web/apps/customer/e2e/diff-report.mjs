// CI diagnostics for failed visual tests: prints, as text, where the changed pixels are
// (bounding box and a coarse 8x8 grid of counts) and Playwright's page snapshot, so a
// failure can be understood from the job log alone.
// Usage: node e2e/diff-report.mjs [test-results]
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { createRequire } from 'node:module';
import { join } from 'node:path';

// Resolved from the working directory (web/apps/customer), where Playwright is installed.
const require = createRequire(join(process.cwd(), 'noop.js'));
const { PNG } = require(require.resolve('playwright-core/lib/utilsBundle', { paths: [require.resolve('@playwright/test')] }));

const root = process.argv[2] ?? 'test-results';
const walk = (dir) => readdirSync(dir).flatMap((n) => (statSync(join(dir, n)).isDirectory() ? walk(join(dir, n)) : [join(dir, n)]));
let files = [];
try {
  files = walk(root);
} catch {
  console.log(`no ${root} directory`);
}

for (const f of files.filter((f) => f.endsWith('-diff.png'))) {
  const { width, height, data } = PNG.sync.read(readFileSync(f));
  const grid = Array.from({ length: 8 }, () => Array(8).fill(0));
  let [x0, y0, x1, y1, n] = [width, height, -1, -1, 0];
  for (let y = 0; y < height; y++) {
    for (let x = 0; x < width; x++) {
      const i = (y * width + x) * 4;
      // Playwright paints changed pixels red (and anti-aliasing differences yellow).
      if (data[i] > 200 && data[i + 1] < 80 && data[i + 2] < 80) {
        n++;
        x0 = Math.min(x0, x); y0 = Math.min(y0, y); x1 = Math.max(x1, x); y1 = Math.max(y1, y);
        grid[Math.floor((y * 8) / height)][Math.floor((x * 8) / width)]++;
      }
    }
  }
  console.log(`\n== ${f} (${width}x${height}): ${n} changed pixels, box x ${x0}-${x1}, y ${y0}-${y1}`);
  console.log(grid.map((r) => r.map((c) => String(c).padStart(6)).join('')).join('\n'));
}
for (const f of files.filter((f) => f.endsWith('error-context.md'))) {
  console.log(`\n== ${f}\n${readFileSync(f, 'utf8')}`);
}
