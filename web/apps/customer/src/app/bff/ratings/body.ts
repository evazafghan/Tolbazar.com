const TOPIC = /^[a-z_]{2,40}$/;
const score = (v: unknown) => typeof v === 'number' && Number.isInteger(v) && v >= 1 && v <= 5;

/** Checks the editable part of a rating; null when it is malformed. */
export function ratingBody(b: Record<string, unknown>): { overall?: number; scores?: Record<string, number>; comment?: string | null } | null {
  const out: { overall?: number; scores?: Record<string, number>; comment?: string | null } = {};
  if (b.overall !== undefined) {
    if (!score(b.overall)) return null;
    out.overall = b.overall as number;
  }
  if (b.scores !== undefined) {
    if (typeof b.scores !== 'object' || b.scores === null || Array.isArray(b.scores)) return null;
    const entries = Object.entries(b.scores as Record<string, unknown>);
    if (entries.length > 10 || entries.some(([k, v]) => !TOPIC.test(k) || !score(v))) return null;
    out.scores = Object.fromEntries(entries) as Record<string, number>;
  }
  if (b.comment !== undefined) {
    if (b.comment !== null && (typeof b.comment !== 'string' || b.comment.length > 1000)) return null;
    out.comment = b.comment as string | null;
  }
  return out;
}
