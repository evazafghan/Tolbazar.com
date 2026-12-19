/** Eastern Arabic and Persian digits (as typed on ps/fa keyboards) → ASCII digits. */
export function normalizeDigits(s: string): string {
  return s.replace(/[۰-۹]/g, (d) => String('۰۱۲۳۴۵۶۷۸۹'.indexOf(d))).replace(/[٠-٩]/g, (d) => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
}

/** "1,250.5" afghanis → 125050 puls (minor units). Up to two decimals, string arithmetic only (no floats). */
export function afghaniToMinor(input: string): number | null {
  const v = normalizeDigits(input).replace(/[,\s٬،]/g, '').replace('٫', '.');
  const m = /^(\d{1,12})(?:\.(\d{1,2}))?$/.exec(v);
  if (!m) return null;
  return Number(m[1]) * 100 + Number((m[2] ?? '').padEnd(2, '0'));
}

/** 125050 puls → "1250.50" for an input's default value (no grouping, so it parses back unchanged). */
export function minorToInput(minor: number | null | undefined): string {
  if (minor === null || minor === undefined) return '';
  const sign = minor < 0 ? '-' : '';
  const abs = Math.abs(minor);
  const cents = abs % 100;
  return `${sign}${Math.floor(abs / 100)}${cents ? `.${String(cents).padStart(2, '0')}` : ''}`;
}

/** "12.5" % → 1250 basis points (the API's percent unit); same exact arithmetic as money. */
export const percentToBps = afghaniToMinor;
export const bpsToInput = minorToInput;

/** Kabul is UTC+4:30 all year (no daylight saving). */
const KABUL_OFFSET_MIN = 270;

/** A `datetime-local` value typed in Kabul time ("2026-12-13T10:00") → UTC ISO string; invalid → null. */
export function kabulInputToIso(input: string): string | null {
  const m = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(normalizeDigits(input.trim()));
  if (!m) return null;
  const [y, mo, d, h, mi] = m.slice(1).map(Number) as [number, number, number, number, number];
  const ms = Date.UTC(y, mo - 1, d, h, mi) - KABUL_OFFSET_MIN * 60_000;
  const back = new Date(ms + KABUL_OFFSET_MIN * 60_000);
  if (back.getUTCMonth() !== mo - 1 || back.getUTCDate() !== d || h > 23 || mi > 59) return null;
  return new Date(ms).toISOString().replace('.000Z', 'Z');
}

/** UTC ISO string → `datetime-local` value in Kabul time (for an input's default value). */
export function isoToKabulInput(iso: string | null | undefined): string {
  if (!iso) return '';
  const t = Date.parse(iso);
  if (Number.isNaN(t)) return '';
  return new Date(t + KABUL_OFFSET_MIN * 60_000).toISOString().slice(0, 16);
}

/** A distance in km with at most one decimal ("12.5"); invalid → null. */
export function parseKm(input: string): number | null {
  const v = normalizeDigits(input).trim().replace('٫', '.');
  return /^\d{1,3}(?:\.\d)?$/.test(v) ? Number(v) : null;
}

/** A latitude/longitude typed by hand ("34.5281"); up to 7 decimals; invalid → null. */
export function parseCoordinate(input: string): number | null {
  const v = normalizeDigits(input).trim().replace('٫', '.');
  return /^-?\d{1,3}(?:\.\d{1,7})?$/.test(v) ? Number(v) : null;
}

/**
 * Variant options typed as "color: black, size: L" (one pair per comma, Arabic comma or line) → {color: "black",
 * size: "L"}. Null when a pair has no name or value, or there are more than 5 (the API's limit).
 */
export function parseOptions(input: string): Record<string, string> | null {
  const out: Record<string, string> = {};
  const pairs = input.split(/[,،\n]/).map((p) => p.trim()).filter(Boolean);
  if (pairs.length > 5) return null;
  for (const p of pairs) {
    const i = p.search(/[:：]/);
    if (i < 1) return null;
    const k = p.slice(0, i).trim().slice(0, 40);
    const v = p.slice(i + 1).trim().slice(0, 60);
    if (!k || !v) return null;
    out[k] = v;
  }
  return out;
}

export const optionsToText = (o: Record<string, string> | null | undefined) =>
  Object.entries(o ?? {})
    .map(([k, v]) => `${k}: ${v}`)
    .join(', ');
