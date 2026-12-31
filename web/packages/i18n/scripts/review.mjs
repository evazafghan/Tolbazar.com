#!/usr/bin/env node
// Native-speaker review of the Pashto and Dari texts (GO_LIVE_CHECKLIST.md 5.5).
//
//   node scripts/review.mjs export [file.csv]   one row per text: key, area, English, Pashto, Dari, and empty
//                                               "corrected" columns for the reviewer (default: i18n-review.csv)
//   node scripts/review.mjs import file.csv     applies the filled-in corrected cells, then regenerates the
//                                               Flutter ARB files (build-arb.mjs)
//
// Sources: web/packages/i18n/messages/{en,ps,fa}.json (the websites and, through build-arb.mjs, both Flutter
// apps) and backend/lang/{en,ps,fa}/*.php (API error and SMS texts; flat `'KEY' => '...',` lines).
// The CSV is UTF-8 with a byte-order mark so Excel and Google Sheets show the Arabic script correctly.
// Import refuses a row (and changes nothing at all) when the text changed since the export, or when a
// correction adds or drops a placeholder ({name} on the web, :name in the API), and lists every refusal.
// Options: --root <repo> (tests), --no-generate (skip build-arb.mjs).
import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const args = process.argv.slice(2);
const opt = (name) => {
  const i = args.indexOf(name);
  if (i < 0) return undefined;
  const v = args[i + 1];
  args.splice(i, 2);
  return v;
};
const flag = (name) => {
  const i = args.indexOf(name);
  if (i >= 0) args.splice(i, 1);
  return i >= 0;
};
const root = resolve(opt('--root') ?? resolve(here, '../../../..'));
const noGenerate = flag('--no-generate');
const [command, file] = args;

const REVIEWED = ['ps', 'fa'];
const HEADER = ['key', 'area', 'en', 'ps', 'ps_corrected', 'fa', 'fa_corrected', 'reviewer_note'];
const webFile = (l) => join(root, 'web/packages/i18n/messages', `${l}.json`);
const phpDir = (l) => join(root, 'backend/lang', l);
const PHP_LINE = /^(\s*)'([^'\\]+)' => '((?:[^'\\]|\\.)*)',(\s*)$/;

function flatten(obj, prefix = '', out = {}) {
  for (const [k, v] of Object.entries(obj)) {
    if (v && typeof v === 'object') flatten(v, `${prefix}${k}.`, out);
    else out[`${prefix}${k}`] = v;
  }
  return out;
}

/** Where a web key is mainly shown, from its namespace (build-arb.mjs sends the same namespaces to the apps). */
function area(key) {
  const ns = key.split('.')[0];
  if (ns === 'vendor') return 'vendor website';
  if (ns === 'admin') return 'admin website';
  if (ns === 'driver') return 'driver app';
  if (['lang', 'common', 'auth', 'error'].includes(ns)) return 'all websites and apps';
  return 'customer website and app';
}

const unescapePhp = (s) => s.replace(/\\(['\\])/g, '$1');
const escapePhp = (s) => s.replace(/[\\']/g, (c) => `\\${c}`);

function readPhp(path) {
  const out = {};
  for (const line of readFileSync(path, 'utf8').split('\n')) {
    const m = PHP_LINE.exec(line);
    if (m) out[m[2]] = unescapePhp(m[3]);
  }
  return out;
}

/** Every text, keyed `web:<dotted key>` or `api:<file>.<KEY>`, with its value per locale. */
function load() {
  const rows = new Map();
  for (const l of ['en', ...REVIEWED]) {
    for (const [k, v] of Object.entries(flatten(JSON.parse(readFileSync(webFile(l), 'utf8'))))) {
      const id = `web:${k}`;
      if (!rows.has(id)) rows.set(id, { key: id, area: area(k) });
      rows.get(id)[l] = v;
    }
    for (const f of readdirSync(phpDir(l)).filter((n) => n.endsWith('.php')).sort()) {
      for (const [k, v] of Object.entries(readPhp(join(phpDir(l), f)))) {
        const id = `api:${f.slice(0, -4)}.${k}`;
        if (!rows.has(id)) rows.set(id, { key: id, area: 'API messages (errors, SMS)' });
        rows.get(id)[l] = v;
      }
    }
  }
  return rows;
}

const csvCell = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;

function parseCsv(text) {
  const rows = [];
  let row = [];
  let cell = '';
  let quoted = false;
  const s = text.replace(/^\uFEFF/, '');
  for (let i = 0; i < s.length; i++) {
    const c = s[i];
    if (quoted) {
      if (c === '"' && s[i + 1] === '"') (cell += '"'), i++;
      else if (c === '"') quoted = false;
      else cell += c;
    } else if (c === '"') quoted = true;
    else if (c === ',') row.push(cell), (cell = '');
    else if (c === '\n' || c === '\r') {
      if (c === '\r' && s[i + 1] === '\n') i++;
      row.push(cell), rows.push(row), (row = []), (cell = '');
    } else cell += c;
  }
  if (cell !== '' || row.length) row.push(cell), rows.push(row);
  return rows.filter((r) => r.some((v) => v !== ''));
}

/** {name} placeholders on the web, :name in the API; compared as sorted lists. */
const placeholders = (id, s) => (s.match(id.startsWith('api:') ? /:[a-z_]+/g : /\{[^{}\s]+\}/g) ?? []).sort().join(' ');

function exportCsv(path) {
  const lines = [HEADER.map(csvCell).join(',')];
  for (const r of load().values()) {
    lines.push([r.key, r.area, r.en, r.ps, '', r.fa, '', ''].map(csvCell).join(','));
  }
  writeFileSync(path, `\uFEFF${lines.join('\r\n')}\r\n`);
  console.log(`wrote ${lines.length - 1} texts to ${path}`);
}

function setWeb(obj, dotted, value) {
  const parts = dotted.split('.');
  let o = obj;
  for (const p of parts.slice(0, -1)) o = o[p];
  o[parts.at(-1)] = value;
}

function importCsv(path) {
  const [head, ...body] = parseCsv(readFileSync(path, 'utf8'));
  const col = Object.fromEntries(head.map((h, i) => [h.trim(), i]));
  for (const h of HEADER.slice(0, 7)) if (!(h in col)) throw new Error(`column "${h}" is missing from ${path}`);
  const current = load();
  const changes = [];
  const refused = [];
  for (const cells of body) {
    const id = cells[col.key];
    for (const l of REVIEWED) {
      const next = (cells[col[`${l}_corrected`]] ?? '').trim();
      if (!next) continue;
      const was = cells[col[l]];
      const now = current.get(id)?.[l];
      if (now === undefined) refused.push(`${id} (${l}): no such text any more`);
      else if (now !== was) refused.push(`${id} (${l}): changed since the export; export again`);
      else if (placeholders(id, next) !== placeholders(id, now))
        refused.push(`${id} (${l}): placeholders must stay "${placeholders(id, now)}" (got "${placeholders(id, next)}")`);
      else if (next !== now) changes.push({ id, l, next });
    }
  }
  if (refused.length) {
    console.error(`nothing changed; ${refused.length} row(s) refused:\n  ${refused.join('\n  ')}`);
    process.exit(1);
  }
  for (const l of REVIEWED) {
    const mine = changes.filter((c) => c.l === l);
    const web = mine.filter((c) => c.id.startsWith('web:'));
    if (web.length) {
      const raw = readFileSync(webFile(l), 'utf8');
      const json = JSON.parse(raw);
      for (const c of web) setWeb(json, c.id.slice(4), c.next);
      const indent = raw.startsWith('{\n  "') ? 2 : undefined;
      writeFileSync(webFile(l), JSON.stringify(json, null, indent) + (raw.endsWith('\n') ? '\n' : ''));
    }
    for (const c of mine.filter((x) => x.id.startsWith('api:'))) {
      const [f, ...k] = c.id.slice(4).split('.');
      const p = join(phpDir(l), `${f}.php`);
      const lines = readFileSync(p, 'utf8').split('\n');
      const i = lines.findIndex((line) => PHP_LINE.exec(line)?.[2] === k.join('.'));
      const m = PHP_LINE.exec(lines[i]);
      lines[i] = `${m[1]}'${m[2]}' => '${escapePhp(c.next)}',${m[4]}`;
      writeFileSync(p, lines.join('\n'));
    }
  }
  console.log(`applied ${changes.length} correction(s): ${REVIEWED.map((l) => `${l} ${changes.filter((c) => c.l === l).length}`).join(', ')}`);
  if (changes.length && !noGenerate) execFileSync(process.execPath, [join(here, 'build-arb.mjs')], { stdio: 'inherit' });
}

if (command === 'export') exportCsv(resolve(file ?? 'i18n-review.csv'));
else if (command === 'import' && file) importCsv(resolve(file));
else {
  console.error('usage: review.mjs export [file.csv] | review.mjs import file.csv [--no-generate]');
  process.exit(2);
}
