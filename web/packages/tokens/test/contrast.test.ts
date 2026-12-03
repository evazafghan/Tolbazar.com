import { describe, expect, it } from 'vitest';
import { tokens } from '../src/tokens';

// WCAG 2.x relative luminance and contrast ratio.
function luminance(hex: string): number {
  const [r, g, b] = [1, 3, 5].map((i) => {
    const c = Number.parseInt(hex.slice(i, i + 2), 16) / 255;
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
  }) as [number, number, number];
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
export function contrast(a: string, b: string): number {
  const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x) as [number, number];
  return (hi + 0.05) / (lo + 0.05);
}

const c = tokens.color;

describe('design token contrast (DESIGN_SYSTEM.md §3)', () => {
  // Pairs used for body-size text must reach WCAG AA 4.5:1.
  it.each([
    ['text on surface', c.text, c.surface],
    ['text on background', c.text, c.background],
    ['text-muted-strong on surface', c['text-muted-strong'], c.surface],
    ['text-muted-strong on background', c['text-muted-strong'], c.background],
    ['on-primary on primary-dark (app bar, buttons)', c['on-primary'], c['primary-dark']],
    ['text on primary-soft (chips, selected states)', c.text, c['primary-soft']],
    ['on-primary on danger', c['on-primary'], c.danger],
  ])('%s reaches 4.5:1', (_, fg, bg) => {
    expect(contrast(fg, bg)).toBeGreaterThanOrEqual(4.5);
  });

  // Large/bold-only pairs must at least reach 3:1.
  it.each([
    ['on-primary on primary (large/bold only)', c['on-primary'], c.primary],
    ['text-muted on surface (large/decorative only)', c['text-muted'], c.surface],
  ])('%s reaches 3:1', (_, fg, bg) => {
    expect(contrast(fg, bg)).toBeGreaterThanOrEqual(3);
  });

  it('documents the pairs that must not carry body-size text', () => {
    // Body text on teal uses primary-dark; small metadata uses text-muted-strong.
    expect(contrast(c['on-primary'], c.primary)).toBeLessThan(4.5);
    expect(contrast(c['text-muted'], c.surface)).toBeLessThan(4.5);
    // Chip labels use `text`, not primary-dark (4.47:1).
    expect(contrast(c['primary-dark'], c['primary-soft'])).toBeLessThan(4.5);
    // Status badges: coloured dot + `text` label, never white on success/pending/info.
    for (const s of [c.success, c.pending, c.info]) expect(contrast(c['on-primary'], s)).toBeLessThan(4.5);
  });
});
