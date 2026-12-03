#!/usr/bin/env node
// Generates platform token files from the single source of truth, design/tokens.json:
//   web/packages/tokens/src/theme.css          Tailwind v4 @theme (default palette removed)
//   web/packages/tokens/src/tokens.ts          typed values for TS code
//   mobile/packages/ui/lib/src/tokens.g.dart   Flutter constants
// `--check` exits 1 when a generated file is out of date (used by tests and CI).
import { readFileSync, writeFileSync, mkdirSync, existsSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = resolve(here, '../../../..');
const tokens = JSON.parse(readFileSync(resolve(root, 'design/tokens.json'), 'utf8'));
const HEADER = 'GENERATED from design/tokens.json by web/packages/tokens/scripts/build.mjs. Do not edit.';

const colors = Object.fromEntries(Object.entries(tokens.color).map(([k, v]) => [k, v.value]));
const rem = (px) => `${px / 16}rem`;
const camel = (s) => s.replace(/-([a-z0-9])/g, (_, c) => c.toUpperCase());
const dartName = (s) => {
  const c = camel(s);
  return /^[0-9]/.test(c) ? `s${c}` : c;
};

function css() {
  const l = [`/* ${HEADER} */`, '@theme {'];
  // Reset Tailwind's defaults so only TolBazar tokens exist as utilities.
  for (const ns of ['color', 'font', 'text', 'radius', 'shadow', 'leading']) l.push(`  --${ns}-*: initial;`);
  for (const [k, v] of Object.entries(colors)) l.push(`  --color-${k}: ${v};`);
  l.push('  --color-transparent: transparent;', '  --color-current: currentColor;');
  l.push(`  --font-arabic: ${tokens.font['family-arabic-script'].value};`);
  l.push(`  --font-latin: ${tokens.font['family-latin'].value};`);
  for (const [k, px] of Object.entries(tokens.font.size)) l.push(`  --text-${k}: ${rem(px)};`);
  for (const [k, w] of Object.entries(tokens.font.weight)) l.push(`  --font-weight-${k}: ${w};`);
  l.push(`  --leading-arabic: ${tokens.font['line-height-arabic-script']};`);
  l.push(`  --leading-latin: ${tokens.font['line-height-latin']};`);
  l.push(`  --leading-none: 1;`);
  l.push(`  --spacing: ${rem(tokens.space['1'])};`);
  for (const [k, px] of Object.entries(tokens.radius)) l.push(`  --radius-${k}: ${k === 'pill' ? '9999px' : rem(px)};`);
  for (const [k, v] of Object.entries(tokens.shadow)) l.push(`  --shadow-${k}: ${v};`);
  for (const [k, px] of Object.entries(tokens.size)) l.push(`  --size-${k}: ${rem(px)};`);
  l.push(`  --duration-fast: ${tokens.motion.fast};`, `  --duration-base: ${tokens.motion.base};`);
  l.push('}', '');
  return l.join('\n');
}

function ts() {
  const out = {
    color: colors,
    font: {
      arabicScript: tokens.font['family-arabic-script'].value,
      latin: tokens.font['family-latin'].value,
      size: tokens.font.size,
      weight: tokens.font.weight,
      lineHeightArabicScript: tokens.font['line-height-arabic-script'],
      lineHeightLatin: tokens.font['line-height-latin'],
    },
    space: tokens.space,
    radius: tokens.radius,
    shadow: tokens.shadow,
    size: tokens.size,
    motion: { fast: tokens.motion.fast, base: tokens.motion.base },
  };
  return `// ${HEADER}\nexport const tokens = ${JSON.stringify(out, null, 2)} as const;\n\nexport type ColorToken = keyof typeof tokens.color;\n`;
}

function dart() {
  const hex = (v) => `Color(0xFF${v.slice(1).toUpperCase()})`;
  const ms = (v) => Number.parseInt(v, 10);
  const l = [`// ${HEADER}`, '// ignore_for_file: constant_identifier_names', "import 'package:flutter/painting.dart';", ''];
  l.push('/// Brand colours.', 'abstract final class TbColors {');
  for (const [k, v] of Object.entries(colors)) l.push(`  static const ${dartName(k)} = ${hex(v)};`);
  l.push('}', '', '/// Spacing scale (logical pixels).', 'abstract final class TbSpace {');
  for (const [k, v] of Object.entries(tokens.space)) l.push(`  static const double ${dartName(k)} = ${v};`);
  l.push('}', '', 'abstract final class TbRadius {');
  for (const [k, v] of Object.entries(tokens.radius)) l.push(`  static const double ${dartName(k)} = ${v};`);
  l.push('}', '', 'abstract final class TbFontSize {');
  for (const [k, v] of Object.entries(tokens.font.size)) l.push(`  static const double ${dartName(k)} = ${v};`);
  l.push('}', '', 'abstract final class TbType {');
  l.push(`  static const arabicScriptFamily = 'Vazirmatn';`, `  static const latinFamily = 'Inter';`);
  l.push(`  static const double lineHeightArabicScript = ${tokens.font['line-height-arabic-script']};`);
  l.push(`  static const double lineHeightLatin = ${tokens.font['line-height-latin']};`);
  for (const [k, v] of Object.entries(tokens.font.weight)) l.push(`  static const FontWeight ${dartName(k)} = FontWeight.w${v};`);
  l.push('}', '', 'abstract final class TbSize {');
  for (const [k, v] of Object.entries(tokens.size)) l.push(`  static const double ${dartName(k)} = ${v};`);
  l.push('}', '', 'abstract final class TbMotion {');
  l.push(`  static const fast = Duration(milliseconds: ${ms(tokens.motion.fast)});`);
  l.push(`  static const base = Duration(milliseconds: ${ms(tokens.motion.base)});`);
  l.push('}', '');
  return l.join('\n');
}

const outputs = [
  [resolve(here, '../src/theme.css'), css()],
  [resolve(here, '../src/tokens.ts'), ts()],
  [resolve(root, 'mobile/packages/ui/lib/src/tokens.g.dart'), dart()],
];

const check = process.argv.includes('--check');
let stale = 0;
for (const [file, content] of outputs) {
  const current = existsSync(file) ? readFileSync(file, 'utf8') : null;
  if (current === content) continue;
  if (check) {
    console.error(`stale: ${file}`);
    stale++;
  } else {
    mkdirSync(dirname(file), { recursive: true });
    writeFileSync(file, content);
    console.log(`wrote ${file}`);
  }
}
if (stale) {
  console.error('Run `pnpm --filter @tolbazar/tokens generate`.');
  process.exit(1);
}
