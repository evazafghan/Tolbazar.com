/**
 * Real estate, vehicle and handicraft product details: a copy of the choices in DbVerticalDetails
 * (backend/app/Modules/Verticals/Services/DbVerticalDetails.php). The API validates every value again.
 */
export const VERTICALS = ['real_estate', 'vehicles', 'handicrafts'] as const;
export type Vertical = (typeof VERTICALS)[number];
export const isVertical = (v: unknown): v is Vertical => (VERTICALS as readonly unknown[]).includes(v);
/**
 * Categories whose products this site creates and edits: ordinary ones (general, grocery, restaurant food — the API
 * asks for no extra details, RATING_SYSTEM.md Part B) and the verticals above, whose form asks for more.
 */
export const ORDINARY = ['general', 'grocery', 'food'] as const;
export const isListable = (v: unknown): boolean => (ORDINARY as readonly unknown[]).includes(v) || isVertical(v);
/** Customers enquire (call the store) instead of ordering online. */
export const ENQUIRY_ONLY: readonly Vertical[] = ['real_estate', 'vehicles'];

export const PURPOSES = ['sale', 'rent'] as const;
export const PROPERTY_TYPES = ['house', 'apartment', 'land', 'shop', 'office', 'other'] as const;
export const DEED_TYPES = ['sharia', 'customary', 'other'] as const;
export const FEATURES = ['water', 'electricity', 'solar', 'generator', 'well', 'parking', 'garden', 'furnished', 'heating', 'basement', 'balcony', 'security'] as const;
export const FUELS = ['petrol', 'diesel', 'hybrid', 'electric', 'lpg', 'cng'] as const;
export const TRANSMISSIONS = ['manual', 'automatic'] as const;

/** "wool, natural dyes" (or "،" in ps/fa) → ['wool', 'natural dyes']. */
export const splitList = (s: string): string[] =>
  s
    .split(/[,،;\n]/)
    .map((v) => v.trim().replace(/\s+/g, ' '))
    .filter(Boolean);
