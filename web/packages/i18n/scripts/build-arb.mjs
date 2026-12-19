#!/usr/bin/env node
// Generates the Flutter apps' ARB files from the web message catalogues, so
// ps / fa / en wording has one source of truth (messages/*.json):
//   mobile/apps/customer/lib/l10n/app_{en,ps,fa}.arb  (everything except driver.*, admin.* and vendor.* (web only))
//   mobile/apps/driver/lib/l10n/app_{en,ps,fa}.arb    (driver.* plus the shared lang, common, auth, error)
// - keys: dots become underscores (cart.issue.UNAVAILABLE → cart_issue_UNAVAILABLE)
// - `x.one` / `x.other` pairs (two or more plural forms) become one ICU plural `x`; a lone
//   key that happens to be named `other` (orders.reason.other) stays a plain string; inside
//   a plural `{count}` is shown as
//   `{countText}` so the app can pass the number with Pashto/Dari digits
// - every other placeholder is a String (the app formats numbers and dates first)
// `--check` exits 1 when a generated file is out of date (tests and CI).
import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = resolve(here, '../../../..');
const locales = ['en', 'ps', 'fa'];
const targets = [
  { dir: 'mobile/apps/customer/lib/l10n', keep: (ns) => ns !== 'driver' && ns !== 'admin' && ns !== 'vendor' },
  { dir: 'mobile/apps/driver/lib/l10n', keep: (ns) => ['lang', 'common', 'auth', 'error', 'driver'].includes(ns) },
];

function flatten(obj, prefix = '', out = {}) {
  for (const [k, v] of Object.entries(obj)) {
    if (v && typeof v === 'object') flatten(v, `${prefix}${k}.`, out);
    else out[`${prefix}${k}`] = v;
  }
  return out;
}

function arb(locale, keep) {
  const all = JSON.parse(readFileSync(resolve(here, `../messages/${locale}.json`), 'utf8'));
  const flat = flatten(Object.fromEntries(Object.entries(all).filter(([ns]) => keep(ns))));
  const out = { '@@locale': locale };
  const plurals = new Map();
  const pluralForm = (key) => key.match(/^(.*)\.(zero|one|two|few|many|other)$/);
  const formCount = {};
  for (const key of Object.keys(flat)) {
    const m = pluralForm(key);
    if (m) formCount[m[1]] = (formCount[m[1]] ?? 0) + 1;
  }
  for (const [key, text] of Object.entries(flat)) {
    const m = pluralForm(key);
    if (m && formCount[m[1]] > 1) {
      if (!plurals.has(m[1])) plurals.set(m[1], {});
      plurals.get(m[1])[m[2]] = text;
      continue;
    }
    const name = key.replaceAll('.', '_');
    out[name] = text;
    const params = [...text.matchAll(/\{(\w+)\}/g)].map((p) => p[1]);
    if (locale === 'en' && params.length) {
      out[`@${name}`] = { placeholders: Object.fromEntries(params.map((p) => [p, { type: 'String' }])) };
    }
  }
  for (const [key, forms] of plurals) {
    const name = key.replaceAll('.', '_');
    const branches = Object.entries(forms)
      .map(([form, text]) => `${form === 'zero' ? '=0' : form}{${text.replaceAll('{count}', '{countText}')}}`)
      .join(' ');
    out[name] = `{count, plural, ${branches}}`;
    if (locale === 'en') {
      out[`@${name}`] = { placeholders: { count: { type: 'int' }, countText: { type: 'String' } } };
    }
  }
  return `${JSON.stringify(out, null, 2)}\n`;
}

const check = process.argv.includes('--check');
let stale = 0;
for (const target of targets) for (const locale of locales) {
  const outDir = resolve(root, target.dir);
  const file = resolve(outDir, `app_${locale}.arb`);
  const content = arb(locale, target.keep);
  if (existsSync(file) && readFileSync(file, 'utf8') === content) continue;
  if (check) {
    console.error(`stale: ${file}`);
    stale++;
  } else {
    mkdirSync(outDir, { recursive: true });
    writeFileSync(file, content);
    console.log(`wrote ${file}`);
  }
}
if (stale) {
  console.error('Run `pnpm --filter @tolbazar/i18n generate`.');
  process.exit(1);
}
