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
