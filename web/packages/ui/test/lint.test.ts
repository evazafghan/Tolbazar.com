import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, resolve } from 'node:path';
import { describe, expect, it } from 'vitest';

// Shared UI and every web app (SYSTEM_ARCHITECTURE.md §5, CLAUDE.md conventions).
const web = resolve(__dirname, '../../..');
const roots = [resolve(web, 'packages/ui/src'), ...readdirSync(resolve(web, 'apps')).map((a) => resolve(web, 'apps', a, 'src'))];

function files(dir: string): string[] {
  let out: string[] = [];
  let entries: string[] = [];
  try {
    entries = readdirSync(dir);
  } catch {
    return out;
  }
  for (const e of entries) {
    const p = join(dir, e);
    if (statSync(p).isDirectory()) out = out.concat(files(p));
    else if (/\.(tsx?|css)$/.test(e)) out.push(p);
  }
  return out;
}

function offenders(re: RegExp): string[] {
  return roots.flatMap(files).flatMap((f) =>
    readFileSync(f, 'utf8')
      .split('\n')
      .map((line, i) => (re.test(line) && !line.includes('lint-allow') ? `${f.replace(web, 'web')}:${i + 1}: ${line.trim()}` : null))
      .filter((x): x is string => x !== null),
  );
}

describe('UI conventions', () => {
  it('uses logical properties only (no ml-/mr-/pl-/pr-/left-/right-/text-left/rounded-l…)', () => {
    const physical =
      /(?<![\w-])-?(ml|mr|pl|pr|left|right|border-l|border-r|rounded-l|rounded-r|rounded-tl|rounded-tr|rounded-bl|rounded-br|scroll-ml|scroll-mr)-[\w[]|(?<![\w-])text-(left|right)\b|(?<![\w-])(float|clear)-(left|right)\b|margin-(left|right)|padding-(left|right)/;
    expect(offenders(physical)).toEqual([]);
  });

  it('uses design tokens only (no raw colours or arbitrary colour classes)', () => {
    const raw = /#[0-9a-fA-F]{3,8}\b|rgba?\(|hsla?\(|(?<![\w-])(bg|text|border|fill|stroke|ring|outline)-\[(#|rgb|hsl)/;
    expect(offenders(raw)).toEqual([]);
  });
});
