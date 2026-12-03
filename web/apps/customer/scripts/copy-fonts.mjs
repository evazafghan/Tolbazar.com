#!/usr/bin/env node
// Copies self-hosted fonts into public/fonts (no third-party font CDN; see packages/ui/fonts/README.md).
import { copyFileSync, mkdirSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const here = dirname(fileURLToPath(import.meta.url));
const out = resolve(here, '../public/fonts');
mkdirSync(out, { recursive: true });
const pkg = (name) => dirname(require.resolve(`${name}/package.json`));

const files = [
  [pkg('@fontsource-variable/vazirmatn'), 'files/vazirmatn-arabic-wght-normal.woff2'],
  [pkg('@fontsource-variable/vazirmatn'), 'files/vazirmatn-latin-wght-normal.woff2'],
  [pkg('@fontsource-variable/inter'), 'files/inter-latin-wght-normal.woff2'],
  [pkg('@fontsource-variable/inter'), 'files/inter-latin-ext-wght-normal.woff2'],
  [resolve(here, '../../../packages/ui/fonts'), 'afghani-sign-400.woff2'],
  [resolve(here, '../../../packages/ui/fonts'), 'afghani-sign-700.woff2'],
];
for (const [dir, file] of files) copyFileSync(resolve(dir, file), resolve(out, file.split('/').pop()));
console.log(`copied ${files.length} font files to public/fonts`);
