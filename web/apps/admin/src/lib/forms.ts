/**
 * Typed form fields for staff create forms and multi-field actions. The registry (areas.ts) lists the fields; this
 * module turns the submitted text into the JSON body the API expects. Money is typed in afghanis and sent in minor
 * units (puls) with string arithmetic only, never floats; percentages are sent as basis points. Rates, fees and Stars
 * values always come from what staff type here: nothing is hardcoded (CLAUDE.md rule 5).
 */

export type FieldKind =
  | 'text'
  | 'textarea'
  | 'translatable'
  | 'money'
  | 'int'
  | 'percent'
  | 'select'
  | 'datetime'
  | 'uuid'
  | 'uuids'
  | 'boolean'
  | 'json'
  | 'options';

export interface FormField {
  /** Body key, e.g. `rate_bps`. */
  name: string;
  /** admin.field.* */
  label: string;
  kind: FieldKind;
  required?: boolean;
  /** select: allowed values (labels from `optionLabels.<value>`, falling back to the value). */
  options?: readonly string[];
  optionLabels?: string;
  /** text / textarea / translatable: maximum length. */
  max?: number;
  /** text: a pattern the value must match. */
  pattern?: RegExp;
  /** int / percent: inclusive bounds (percent bounds are in basis points). */
  min?: number;
  maxValue?: number;
  /** admin.hint.* shown under the field. */
  hint?: string;
  /** boolean: the initial state. */
  checked?: boolean;
}

export const LOCALES = ['ps', 'fa', 'en'] as const;
/** Hidden keys the server actions read from every staff form; a field may never use one of these names (a test checks). */
export const META_KEYS = ['locale', '_area', '_action', '_id', 'idempotency_key'] as const;
const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;

/** "1,250.5" → 125050 puls. Up to two decimals; null when not a plain non-negative amount. */
export function afghaniToMinor(input: string): number | null {
  const v = input.replace(/[,\s]/g, '');
  const m = /^(\d{1,12})(?:\.(\d{1,2}))?$/.exec(v);
  if (!m) return null;
  return Number(m[1]) * 100 + Number((m[2] ?? '').padEnd(2, '0'));
}

/** "12.5" (%) → 1250 basis points. Up to two decimals. */
export function percentToBps(input: string): number | null {
  const v = input.replace(/\s/g, '');
  const m = /^(\d{1,4})(?:\.(\d{1,2}))?$/.exec(v);
  if (!m) return null;
  return Number(m[1]) * 100 + Number((m[2] ?? '').padEnd(2, '0'));
}

/** A `datetime-local` value is Kabul wall time (UTC+04:30, no DST) → ISO 8601 with offset. */
export function kabulLocalToIso(input: string): string | null {
  const m = /^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2})(?::\d{2})?$/.exec(input);
  if (!m) return null;
  const iso = `${m[1]}T${m[2]}:00+04:30`;
  return Number.isNaN(Date.parse(iso)) ? null : iso;
}

/** Attribute options, one per line: `value | پښتو | دری | English`. */
export function parseOptions(input: string): { value: string; label: Record<string, string> }[] | null {
  const lines = input
    .split('\n')
    .map((l) => l.trim())
    .filter(Boolean);
  const out: { value: string; label: Record<string, string> }[] = [];
  for (const line of lines) {
    const [value, ps, fa, en] = line.split('|').map((p) => p.trim());
    if (!value || !/^[a-z0-9_-]{1,60}$/.test(value) || !(ps || fa || en)) return null;
    const label: Record<string, string> = {};
    if (ps) label.ps = ps.slice(0, 80);
    if (fa) label.fa = fa.slice(0, 80);
    if (en) label.en = en.slice(0, 80);
    out.push({ value, label });
  }
  return out.length > 200 ? null : out;
}

export type BodyResult = { ok: true; body: Record<string, unknown> } | { ok: false; field: string };

/**
 * Builds the API body from submitted values. Empty optional fields are left out (the API applies its defaults);
 * a bad value names its field so the form can point at it. The API validates everything again.
 */
export function buildBody(fields: readonly FormField[], get: (name: string) => string, extra: Record<string, unknown> = {}): BodyResult {
  const body: Record<string, unknown> = { ...extra };
  for (const f of fields) {
    if (f.kind === 'translatable') {
      const value: Record<string, string> = {};
      for (const l of LOCALES) {
        const v = get(`${f.name}.${l}`)
          .trim()
          .slice(0, f.max ?? 255);
        if (v) value[l] = v;
      }
      if (Object.keys(value).length === 0) {
        if (f.required) return { ok: false, field: f.name };
        continue;
      }
      body[f.name] = value;
      continue;
    }
    if (f.kind === 'boolean') {
      body[f.name] = get(f.name) === 'on';
      continue;
    }
    const raw = get(f.name).trim();
    if (!raw) {
      if (f.required) return { ok: false, field: f.name };
      continue;
    }
    let value: unknown;
    switch (f.kind) {
      case 'text':
        if (raw.length > (f.max ?? 255) || (f.pattern && !f.pattern.test(raw))) return { ok: false, field: f.name };
        value = raw;
        break;
      case 'textarea':
        value = raw.slice(0, f.max ?? 1000);
        break;
      case 'money':
        value = afghaniToMinor(raw);
        break;
      case 'percent':
        value = percentToBps(raw);
        break;
      case 'int':
        value = /^-?\d{1,12}$/.test(raw) ? Number(raw) : null;
        break;
      case 'select':
        value = f.options?.includes(raw) ? raw : null;
        break;
      case 'datetime':
        value = kabulLocalToIso(raw);
        break;
      case 'uuid':
        value = UUID.test(raw) ? raw.toLowerCase() : null;
        break;
      case 'uuids': {
        const ids = raw.split(/[\s,]+/).filter(Boolean);
        value = ids.length > 0 && ids.length <= 50 && ids.every((i) => UUID.test(i)) ? ids.map((i) => i.toLowerCase()) : null;
        break;
      }
      case 'json':
        try {
          const parsed = JSON.parse(raw) as unknown;
          value = parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : null;
        } catch {
          value = null;
        }
        break;
      case 'options':
        value = parseOptions(raw);
        break;
    }
    if (value === null || value === undefined) return { ok: false, field: f.name };
    if (typeof value === 'number' && ((f.min !== undefined && value < f.min) || (f.maxValue !== undefined && value > f.maxValue))) {
      return { ok: false, field: f.name };
    }
    body[f.name] = value;
  }
  return { ok: true, body };
}

/** Every input name a field submits (translatable fields submit one per locale). */
export function inputNames(fields: readonly FormField[]): string[] {
  return fields.flatMap((f) => (f.kind === 'translatable' ? LOCALES.map((l) => `${f.name}.${l}`) : [f.name]));
}
