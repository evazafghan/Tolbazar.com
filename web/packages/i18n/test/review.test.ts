import { execFileSync, spawnSync } from 'node:child_process';
import { cpSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

/*
 * scripts/review.mjs: the reviewer spreadsheet for Pashto and Dari (GO_LIVE_CHECKLIST.md 5.5), run on a copy of
 * the message files so the real ones are never touched.
 */
const here = dirname(fileURLToPath(import.meta.url));
const repo = resolve(here, '../../../..');
const script = resolve(here, '../scripts/review.mjs');
let root = '';
let csv = '';

const run = (...a: string[]) => spawnSync(process.execPath, [script, ...a, '--root', root, '--no-generate'], { encoding: 'utf8' });
const read = (p: string) => readFileSync(join(root, p), 'utf8');

/** A minimal CSV reader for the test (the script has its own). */
function rows(text: string): string[][] {
  const out: string[][] = [];
  let row: string[] = [];
  let cell = '';
  let q = false;
  const s = text.replace(/^\uFEFF/, '');
  for (let i = 0; i < s.length; i++) {
    const c = s[i]!;
    if (q) {
      if (c === '"' && s[i + 1] === '"') (cell += '"'), i++;
      else if (c === '"') q = false;
      else cell += c;
    } else if (c === '"') q = true;
    else if (c === ',') row.push(cell), (cell = '');
    else if (c === '\r') continue;
    else if (c === '\n') row.push(cell), out.push(row), (row = []), (cell = '');
    else cell += c;
  }
  return out;
}
const write = (r: string[][]) => writeFileSync(csv, '\uFEFF' + r.map((x) => x.map((v) => `"${v.replace(/"/g, '""')}"`).join(',')).join('\r\n') + '\r\n');
function edit(key: string, column: string, value: string) {
  const r = rows(readFileSync(csv, 'utf8'));
  const c = r[0]!.indexOf(column);
  const line = r.find((x) => x[0] === key)!;
  line[c] = value;
  write(r);
  return line;
}

beforeEach(() => {
  root = mkdtempSync(join(tmpdir(), 'i18n-review-'));
  cpSync(join(repo, 'web/packages/i18n/messages'), join(root, 'web/packages/i18n/messages'), { recursive: true });
  for (const l of ['en', 'ps', 'fa']) {
    mkdirSync(join(root, 'backend/lang', l), { recursive: true });
    cpSync(join(repo, 'backend/lang', l), join(root, 'backend/lang', l), { recursive: true });
  }
  csv = join(root, 'review.csv');
  expect(run('export', csv).status).toBe(0);
});
afterEach(() => rmSync(root, { recursive: true, force: true }));

describe('review spreadsheet', () => {
  it('lists every web and API text once, with English, Pashto and Dari, as UTF-8 with a byte-order mark', () => {
    const text = readFileSync(csv, 'utf8');
    expect(text.startsWith('\uFEFF')).toBe(true);
    const r = rows(text);
    expect(r[0]).toEqual(['key', 'area', 'en', 'ps', 'ps_corrected', 'fa', 'fa_corrected', 'reviewer_note']);
    const flat = (o: object, p = ''): string[] =>
      Object.entries(o).flatMap(([k, v]) => (v && typeof v === 'object' ? flat(v, `${p}${k}.`) : [`${p}${k}`]));
    const web = flat(JSON.parse(read('web/packages/i18n/messages/en.json')));
    // Every `'KEY' => '...'` line of the API files is read (a line the pattern missed would vanish from the review)
    const files: string[] = readdirSync(join(root, 'backend/lang/en'));
    const api = files.reduce(
      (n: number, f: string) => n + read(`backend/lang/en/${f}`).split('\n').filter((l: string) => l.includes('=>')).length,
      0,
    );
    expect(r.length - 1).toBe(web.length + api);
    expect(new Set(r.map((x) => x[0])).size).toBe(r.length);
    for (const x of r.slice(1)) for (const i of [2, 3, 5]) expect(x[i], `${x[0]} column ${i}`).not.toBe('');
    const otp = r.find((x) => x[0] === 'api:identity.otp_sms')!;
    expect(otp[1]).toBe('API messages (errors, SMS)');
    expect(otp[3]).toContain(':code');
  });

  it('applies only the filled-in corrections, to the web JSON and the API files, keeping their layout', () => {
    const before = { en: read('web/packages/i18n/messages/en.json'), fa: read('web/packages/i18n/messages/fa.json') };
    edit('web:vendor.vertical.purpose', 'ps_corrected', 'پلور که کرایه');
    edit('api:problems.NOT_FOUND', 'ps_corrected', "ونه موندل شو — 'ازمېښت'");
    const res = run('import', csv);
    expect(res.status, res.stderr).toBe(0);
    expect(res.stdout).toContain('applied 2 correction(s): ps 2, fa 0');
    expect(JSON.parse(read('web/packages/i18n/messages/ps.json')).vendor.vertical.purpose).toBe('پلور که کرایه');
    expect(read('backend/lang/ps/problems.php')).toContain(`'NOT_FOUND' => 'ونه موندل شو — \\'ازمېښت\\'',`);
    // PHP still reads it back as the reviewer wrote it
    const php = execFileSync('php', ['-r', `echo (require '${join(root, 'backend/lang/ps/problems.php')}')['NOT_FOUND'];`], { encoding: 'utf8' });
    expect(php).toBe("ونه موندل شو — 'ازمېښت'");
    expect(read('web/packages/i18n/messages/en.json')).toBe(before.en);
    expect(read('web/packages/i18n/messages/fa.json')).toBe(before.fa);
    // Only the corrected line changed
    const diff = (a: string, b: string) => a.split('\n').filter((l, i) => l !== b.split('\n')[i]).length;
    expect(diff(read('web/packages/i18n/messages/ps.json'), readFileSync(join(repo, 'web/packages/i18n/messages/ps.json'), 'utf8'))).toBe(1);
  });

  it('refuses the whole file, changing nothing, when a placeholder is lost or the text changed since the export', () => {
    const ps = read('web/packages/i18n/messages/ps.json');
    const php = read('backend/lang/ps/identity.php');
    edit('api:identity.otp_sms', 'ps_corrected', 'ټول بازار کوډ: :code.');
    edit('web:vendor.vertical.purpose', 'fa_corrected', 'فروش یا اجاره');
    writeFileSync(
      join(root, 'web/packages/i18n/messages/fa.json'),
      read('web/packages/i18n/messages/fa.json').replace('"فروش یا کرایه"', '"تغییر داده شد"'),
    );
    const res = run('import', csv);
    expect(res.status).toBe(1);
    expect(res.stderr).toContain('api:identity.otp_sms (ps): placeholders must stay ":code :minutes"');
    expect(res.stderr).toContain('web:vendor.vertical.purpose (fa): changed since the export');
    expect(read('web/packages/i18n/messages/ps.json')).toBe(ps);
    expect(read('backend/lang/ps/identity.php')).toBe(php);
  });
});
