'use server';

import { redirect } from 'next/navigation';
import type { StoreHour } from '@tolbazar/api-client';
import type { MessageKey } from '@tolbazar/i18n';
import type { ActionResult } from '@/components/Form';
import { attempt, bool, fail, int, localeOf, missingExplainer, text, translations } from './action-helpers';
import { UUID, vendorApi } from './api';
import { href } from './locale';
import { FEATURES, isVertical, splitList, type Vertical } from './verticals';
import {
  afghaniToMinor,
  kabulInputToIso,
  normalizeDigits,
  parseCoordinate,
  parseKm,
  parseOptions,
  percentToBps,
} from './text';

/*
 * Stores, products, stock and discounts (VENDOR_WEB.md §6, part 2). Every action checks the IDs it was given are
 * UUIDs and leaves the rest to the API, which refuses another business's data with 404 (CLAUDE.md rule 8) and a role
 * that may not act with 403. Money is typed in afghanis and sent as integer puls (CLAUDE.md rule 9).
 */

const ids = (form: FormData, ...names: string[]): string[] | null => {
  const out = names.map((n) => text(form, n, 36));
  return out.every((v) => UUID.test(v)) ? out : null;
};
const notFound = (form: FormData) => fail(localeOf(form), 'NOT_FOUND');
/** An amount in afghanis: '' → undefined, invalid → NaN. */
const amount = (form: FormData, name: string): number | undefined => {
  const v = text(form, name, 20);
  if (v === '') return undefined;
  return afghaniToMinor(v) ?? Number.NaN;
};
const bad = (n: number | undefined) => n !== undefined && Number.isNaN(n);

// ---------------------------------------------------------------- stores

function storeBody(form: FormData, creating: boolean): { body: Record<string, unknown> } | { field: string } {
  const body: Record<string, unknown> = {};
  const name = translations(form, 'name', 120);
  if (Object.keys(name).length) body.name = name;
  else return { field: 'name' };
  const slug = text(form, 'slug', 60).toLowerCase();
  if (slug) body.slug = slug;
  else if (creating) return { field: 'slug' };
  const description = translations(form, 'description', 2000);
  body.description = Object.keys(description).length ? description : null;
  const phone = normalizeDigits(text(form, 'phone', 32));
  if (!phone) return { field: 'phone' };
  body.phone = phone;
  const province = text(form, 'province_code', 8);
  if (!province) return { field: 'province_code' };
  body.province_code = province;
  const address = text(form, 'address_text', 500);
  if (address.length < 3) return { field: 'address_text' };
  body.address_text = address;
  const lat = parseCoordinate(text(form, 'location.lat', 20));
  if (lat === null) return { field: 'location.lat' };
  const lng = parseCoordinate(text(form, 'location.lng', 20));
  if (lng === null) return { field: 'location.lng' };
  body.location = { lat, lng };
  body.supports_pickup = bool(form, 'supports_pickup');
  body.supports_platform_delivery = bool(form, 'supports_platform_delivery');
  const pickup = translations(form, 'pickup_instructions', 1000);
  body.pickup_instructions = Object.keys(pickup).length ? pickup : null;
  const minOrder = amount(form, 'min_order_amount');
  if (bad(minOrder)) return { field: 'min_order_amount' };
  body.min_order_amount = minOrder ?? 0;
  const prep = int(form, 'prep_time_minutes');
  if (bad(prep)) return { field: 'prep_time_minutes' };
  if (prep !== undefined) body.prep_time_minutes = prep;
  return { body };
}

/** A new store starts as a draft; its page then asks for opening hours and delivery before it can open. */
export async function createStore(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b] = ids(form, 'business') ?? [];
  if (!b) return notFound(form);
  const built = storeBody(form, true);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  let created: string | undefined;
  const result = await attempt(locale, async () => {
    created = (await (await vendorApi(locale)).createStore(b, built.body)).uuid;
  });
  if (created) redirect(href.store(locale, b, created));
  return result;
}

export async function updateStore(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s] = ids(form, 'business', 'store') ?? [];
  if (!b || !s) return notFound(form);
  const built = storeBody(form, false);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  return attempt(locale, async () => (await vendorApi(locale)).updateStore(b, s, built.body));
}

/** Open, pause or close. Opening needs an approved business, hours and a way to get orders to customers. */
export async function setStoreStatus(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s] = ids(form, 'business', 'store') ?? [];
  const status = text(form, 'status', 10);
  if (!b || !s) return notFound(form);
  if (!['active', 'paused', 'closed'].includes(status)) return fail(locale, 'VALIDATION_FAILED');
  return attempt(
    locale,
    async () => (await vendorApi(locale)).updateStore(b, s, { status }),
    'vendor.store.statusSaved',
    missingExplainer('STORE_NOT_READY', 'vendor.store.missing'),
  );
}

const TIME = /^([01]\d|2[0-3]):[0-5]\d$/;

/** All seven days at once (0 = Saturday … 6 = Friday), Kabul time. */
export async function saveHours(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s] = ids(form, 'business', 'store') ?? [];
  if (!b || !s) return notFound(form);
  const hours: StoreHour[] = [];
  for (let d = 0; d < 7; d++) {
    const closed = bool(form, `hours.${d}.is_closed`);
    if (closed) {
      hours.push({ weekday: d, is_closed: true, opens_at: null, closes_at: null });
      continue;
    }
    const opens = normalizeDigits(text(form, `hours.${d}.opens_at`, 5));
    const closes = normalizeDigits(text(form, `hours.${d}.closes_at`, 5));
    if (!TIME.test(opens)) return fail(locale, 'VALIDATION_FAILED', `hours.${d}.opens_at`);
    if (!TIME.test(closes) || closes === opens) return fail(locale, 'VALIDATION_FAILED', `hours.${d}.closes_at`);
    hours.push({ weekday: d, is_closed: false, opens_at: opens, closes_at: closes });
  }
  return attempt(locale, async () => (await vendorApi(locale)).saveHours(b, s, hours));
}

/** The store's own delivery: fees come from these settings, never from code (CLAUDE.md rule 5). */
export async function saveDeliverySettings(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s] = ids(form, 'business', 'store') ?? [];
  if (!b || !s) return notFound(form);
  const mode = text(form, 'fee_mode', 12);
  if (mode !== 'flat' && mode !== 'by_distance') return fail(locale, 'VALIDATION_FAILED', 'fee_mode');
  const body: Record<string, unknown> = { is_enabled: bool(form, 'is_enabled'), fee_mode: mode };
  const fees = mode === 'flat' ? ['flat_fee_amount'] : ['base_fee_amount', 'per_km_amount'];
  for (const f of fees) {
    const v = amount(form, f);
    if (v === undefined || Number.isNaN(v)) return fail(locale, 'VALIDATION_FAILED', f);
    body[f] = v;
  }
  const free = amount(form, 'free_over_amount');
  if (bad(free) || free === 0) return fail(locale, 'VALIDATION_FAILED', 'free_over_amount');
  body.free_over_amount = free ?? null;
  const km = parseKm(text(form, 'max_distance_km', 6));
  if (km === null || km <= 0) return fail(locale, 'VALIDATION_FAILED', 'max_distance_km');
  body.max_distance_km = km;
  for (const f of ['delivery_time_min', 'delivery_time_max']) {
    const v = int(form, f);
    if (v === undefined || Number.isNaN(v)) return fail(locale, 'VALIDATION_FAILED', f);
    body[f] = v;
  }
  return attempt(locale, async () => (await vendorApi(locale)).saveDeliverySettings(b, s, body));
}

// ---------------------------------------------------------------- products

/**
 * Category attributes from the form: `attr.<code>` (text, number, select), `attrb.<code>` (yes/no) and
 * `attrm.<code>` (several choices). Empty answers are left out.
 */
function attributeValues(form: FormData): Record<string, string | boolean | string[]> {
  const out: Record<string, string | boolean | string[]> = {};
  for (const [key, raw] of form.entries()) {
    if (typeof raw !== 'string') continue;
    const m = /^attr([bm]?)\.([a-z0-9_]{1,40})$/.exec(key);
    if (!m) continue;
    const [, kind, code] = m as unknown as [string, string, string];
    if (kind === 'm') {
      const all = form.getAll(key).filter((v): v is string => typeof v === 'string' && v !== '');
      if (all.length) out[code] = all.slice(0, 20);
    } else if (kind === 'b') {
      if (raw === '1' || raw === '0') out[code] = raw === '1';
    } else {
      const v = normalizeDigits(raw.trim()).slice(0, 200);
      if (v) out[code] = v;
    }
  }
  return out;
}

/**
 * A property's, vehicle's or handicraft's details from `details.<field>` inputs. Only the shape is checked here (a
 * number is a number); the API checks every rule and names the field it refuses as `details.<field>`.
 */
function verticalDetails(form: FormData, vertical: Vertical): { details: Record<string, unknown> } | { field: string } {
  const field = (name: string, max = 80) => text(form, `details.${name}`, max) || null;
  const n = (name: string, required = false): number | null | { field: string } => {
    const v = int(form, `details.${name}`);
    if (v === undefined) return required ? { field: `details.${name}` } : null;
    return Number.isNaN(v) ? { field: `details.${name}` } : v;
  };
  const yes = (name: string) => form.getAll(`details.${name}`).at(-1) === '1';
  const numbers: Record<string, number | null> = {};
  const wanted: [string, boolean][] =
    vertical === 'real_estate' ? [['area_m2', true], ['rooms', false], ['floor', false]] : vertical === 'vehicles' ? [['year', true], ['mileage_km', false]] : [];
  for (const [name, required] of wanted) {
    const v = n(name, required);
    if (v !== null && typeof v === 'object') return v;
    numbers[name] = v;
  }
  if (vertical === 'real_estate') {
    const hasDeed = yes('has_deed');
    return {
      details: {
        purpose: field('purpose', 10),
        property_type: field('property_type', 20),
        ...numbers,
        has_deed: hasDeed,
        deed_type: hasDeed ? field('deed_type', 20) : null,
        features: form.getAll('details.features').filter((v): v is string => typeof v === 'string' && (FEATURES as readonly string[]).includes(v)),
      },
    };
  }
  if (vertical === 'vehicles') {
    const vin = field('vin', 17);
    return {
      details: {
        make: field('make', 40),
        model: field('model', 60),
        ...numbers,
        fuel: field('fuel', 10),
        transmission: field('transmission', 10),
        plate_province: field('plate_province', 8),
        customs_cleared: yes('customs_cleared'),
        vin: vin ? normalizeDigits(vin).toUpperCase() : null,
      },
    };
  }
  const materials = splitList(text(form, 'details.materials', 400));
  if (!materials.length) return { field: 'details.materials' };
  return {
    details: {
      origin_province: field('origin_province', 8),
      artisan_name: field('artisan_name'),
      materials,
      technique: field('technique'),
      handmade: bool(form, 'details.handmade'),
    },
  };
}

function productBody(form: FormData, creating: boolean): { body: Record<string, unknown> } | { field: string } {
  const body: Record<string, unknown> = {};
  if (creating) {
    const category = text(form, 'category_uuid', 36);
    if (!UUID.test(category)) return { field: 'category_uuid' };
    body.category_uuid = category;
  }
  const name = translations(form, 'name', 150);
  if (!Object.keys(name).length) return { field: 'name' };
  body.name = name;
  const description = translations(form, 'description', 5000);
  body.description = Object.keys(description).length ? description : null;
  const brand = text(form, 'brand', 120);
  body.brand = brand || null;
  const condition = text(form, 'condition', 12);
  if (!['new', 'used', 'refurbished'].includes(condition)) return { field: 'condition' };
  body.condition = condition;
  body.attributes = attributeValues(form);
  const vertical = text(form, 'vertical', 20);
  if (isVertical(vertical)) {
    const details = verticalDetails(form, vertical);
    if ('field' in details) return details;
    body.details = details.details;
  }
  if (creating) {
    const sku = text(form, 'sku', 64);
    if (sku) body.variants = [{ sku }];
  }
  return { body };
}

/** A new product is a draft; its page then takes photos, variants and the submission for review. */
export async function createProduct(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b] = ids(form, 'business') ?? [];
  if (!b) return notFound(form);
  const built = productBody(form, true);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  let created: string | undefined;
  const result = await attempt(locale, async () => {
    created = (await (await vendorApi(locale)).createProduct(b, built.body)).uuid;
  });
  if (created) redirect(href.product(locale, b, created));
  return result;
}

/** Changing what a reviewer checked on an approved product sends it back to review (the API decides). */
export async function updateProduct(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p] = ids(form, 'business', 'product') ?? [];
  if (!b || !p) return notFound(form);
  const built = productBody(form, false);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  return attempt(locale, async () => (await vendorApi(locale)).updateProduct(b, p, built.body));
}

export async function productAction(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p] = ids(form, 'business', 'product') ?? [];
  const action = text(form, 'action', 10);
  if (!b || !p) return notFound(form);
  if (action === 'delete') {
    const result = await attempt(locale, async () => (await vendorApi(locale)).deleteProduct(b, p));
    if (result.ok) redirect(href.products(locale, b));
    return result;
  }
  if (action !== 'submit' && action !== 'archive' && action !== 'restore') return fail(locale, 'VALIDATION_FAILED');
  return attempt(
    locale,
    async () => (await vendorApi(locale)).productAction(b, p, action),
    `vendor.product.done.${action}` as MessageKey,
    missingExplainer('PRODUCT_NOT_READY', 'vendor.product.missing'),
  );
}

const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

/** A photo (JPEG, PNG or WebP; the API checks the content and makes WebP/AVIF sizes). */
export async function uploadImage(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p] = ids(form, 'business', 'product') ?? [];
  const file = form.get('image');
  if (!b || !p) return notFound(form);
  if (!(file instanceof File) || file.size === 0) return fail(locale, 'VALIDATION_FAILED', 'image');
  if (file.size > MAX_IMAGE_BYTES) return fail(locale, 'FILE_TOO_LARGE', 'image');
  const upload = new FormData();
  upload.set('image', file, file.name.slice(-120));
  for (const [l, v] of Object.entries(translations(form, 'alt', 200))) upload.set(`alt[${l}]`, v);
  return attempt(locale, async () => (await vendorApi(locale)).uploadImage(b, p, upload), 'vendor.product.imageAdded');
}

export async function deleteImage(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p, i] = ids(form, 'business', 'product', 'image') ?? [];
  if (!b || !p || !i) return notFound(form);
  return attempt(locale, async () => (await vendorApi(locale)).deleteImage(b, p, i), 'vendor.form.removed');
}

/** A variant (e.g. a colour or size) with its own SKU; options are typed as "color: black, size: L". */
export async function addVariant(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p] = ids(form, 'business', 'product') ?? [];
  if (!b || !p) return notFound(form);
  const options = parseOptions(text(form, 'options', 400));
  if (!options || Object.keys(options).length === 0) return fail(locale, 'VARIANT_OPTIONS_INVALID', 'options');
  const body: Record<string, unknown> = { attributes: options };
  const sku = text(form, 'sku', 64);
  if (sku) body.sku = sku;
  const barcode = text(form, 'barcode', 32);
  if (barcode) body.barcode = barcode;
  return attempt(locale, async () => (await vendorApi(locale)).addVariant(b, p, body), 'vendor.product.variantAdded');
}

export async function variantAction(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, p, v] = ids(form, 'business', 'product', 'variant') ?? [];
  const action = text(form, 'action', 12);
  if (!b || !p || !v) return notFound(form);
  return attempt(locale, async () => {
    const api = await vendorApi(locale);
    if (action === 'default') return api.updateVariant(b, p, v, { is_default: true });
    if (action === 'activate' || action === 'deactivate') return api.updateVariant(b, p, v, { is_active: action === 'activate' });
    if (action === 'delete') return api.deleteVariant(b, p, v);
    throw new Error('unknown variant action');
  });
}

// ---------------------------------------------------------------- offers and stock

function offerRules(form: FormData): { body: Record<string, unknown> } | { field: string } {
  const body: Record<string, unknown> = {};
  const price = amount(form, 'price_amount');
  if (price === undefined || Number.isNaN(price) || price < 1) return { field: 'price_amount' };
  body.price_amount = price;
  const compare = amount(form, 'compare_at_amount');
  if (bad(compare)) return { field: 'compare_at_amount' };
  body.compare_at_amount = compare || null;
  const maxPer = int(form, 'max_per_order');
  if (bad(maxPer)) return { field: 'max_per_order' };
  body.max_per_order = maxPer ?? null;
  const low = int(form, 'low_stock_threshold');
  if (bad(low)) return { field: 'low_stock_threshold' };
  if (low !== undefined) body.low_stock_threshold = low;
  body.is_active = bool(form, 'is_active');
  body.track_stock = bool(form, 'track_stock');
  return { body };
}

/** Sell a variant from this store at a price, with the stock counted in now. */
export async function createOffer(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, v] = ids(form, 'business', 'store', 'variant_uuid') ?? [];
  if (!b || !s) return notFound(form);
  if (!v) return fail(locale, 'VALIDATION_FAILED', 'variant_uuid');
  const built = offerRules(form);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  const initial = int(form, 'initial_stock');
  if (bad(initial)) return fail(locale, 'VALIDATION_FAILED', 'initial_stock');
  return attempt(
    locale,
    async () => (await vendorApi(locale)).createOffer(b, s, { variant_uuid: v, initial_stock: initial ?? 0, ...built.body }),
    'vendor.stock.offerAdded',
  );
}

export async function updateOffer(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, o] = ids(form, 'business', 'store', 'offer') ?? [];
  if (!b || !s || !o) return notFound(form);
  const built = offerRules(form);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  return attempt(locale, async () => (await vendorApi(locale)).updateOffer(b, s, o, built.body));
}

const INTO = ['receive', 'return'];
const OUT = ['damage'];

/**
 * A stock movement. Received and returned units go in, damaged ones out (the person types how many); a correction
 * takes a signed number. Every movement is kept with its reason (the ledger is never edited).
 */
export async function moveStock(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, o] = ids(form, 'business', 'store', 'offer') ?? [];
  if (!b || !s || !o) return notFound(form);
  const type = text(form, 'type', 10);
  if (![...INTO, ...OUT, 'adjust'].includes(type)) return fail(locale, 'VALIDATION_FAILED', 'type');
  const qty = int(form, 'qty');
  if (qty === undefined || Number.isNaN(qty) || qty === 0 || (type !== 'adjust' && qty < 0)) return fail(locale, 'VALIDATION_FAILED', 'qty');
  const reason = text(form, 'reason', 500);
  if (type !== 'receive' && !reason) return fail(locale, 'STOCK_REASON_REQUIRED', 'reason');
  return attempt(
    locale,
    async () => (await vendorApi(locale)).moveStock(b, s, o, { type, qty, ...(reason ? { reason } : {}) }),
    'vendor.stock.moved',
  );
}

/**
 * A counted total ("we have 12 on the shelf"). `expected_version` makes it fail with STOCK_VERSION_CONFLICT when the
 * stock changed after the page was loaded (e.g. an order came in), so a stale count never overwrites a sale.
 */
export async function countStock(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, s, o] = ids(form, 'business', 'store', 'offer') ?? [];
  if (!b || !s || !o) return notFound(form);
  const onHand = int(form, 'set_on_hand');
  const version = int(form, 'expected_version');
  if (onHand === undefined || Number.isNaN(onHand) || onHand < 0) return fail(locale, 'VALIDATION_FAILED', 'set_on_hand');
  if (version === undefined || Number.isNaN(version)) return fail(locale, 'VALIDATION_FAILED');
  const reason = text(form, 'reason', 500);
  return attempt(
    locale,
    async () => (await vendorApi(locale)).moveStock(b, s, o, { set_on_hand: onHand, expected_version: version, ...(reason ? { reason } : {}) }),
    'vendor.stock.counted',
  );
}

// ---------------------------------------------------------------- discounts

const SCOPES = ['business', 'store', 'category', 'product', 'variant'];

function discountBody(form: FormData, creating: boolean): { body: Record<string, unknown> } | { field: string } {
  const body: Record<string, unknown> = {};
  const name = translations(form, 'name', 120);
  if (!Object.keys(name).length) return { field: 'name' };
  body.name = name;
  if (creating) {
    // "Applies to" is one choice: "business" or "<scope>:<uuid>".
    const [scope, target] = text(form, 'target', 60).split(':');
    if (!scope || !SCOPES.includes(scope)) return { field: 'target' };
    body.scope = scope;
    if (scope !== 'business') {
      if (!target || !UUID.test(target)) return { field: 'target' };
      body.scope_uuid = target;
    }
  }
  const type = text(form, 'type', 8);
  if (type !== 'percent' && type !== 'fixed') return { field: 'type' };
  body.type = type;
  const raw = text(form, 'value', 20);
  const value = type === 'percent' ? percentToBps(raw) : afghaniToMinor(raw);
  if (value === null || value < 1 || (type === 'percent' && value > 10000)) return { field: 'value' };
  body.value = value;
  const starts = kabulInputToIso(text(form, 'starts_at', 20));
  if (!starts) return { field: 'starts_at' };
  body.starts_at = starts;
  const endsRaw = text(form, 'ends_at', 20);
  const ends = endsRaw ? kabulInputToIso(endsRaw) : null;
  if (endsRaw && !ends) return { field: 'ends_at' };
  body.ends_at = ends;
  const maxUses = int(form, 'max_uses');
  if (bad(maxUses)) return { field: 'max_uses' };
  body.max_uses = maxUses ?? null;
  body.is_active = bool(form, 'is_active');
  return { body };
}

export async function createDiscount(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b] = ids(form, 'business') ?? [];
  if (!b) return notFound(form);
  const built = discountBody(form, true);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  return attempt(locale, async () => (await vendorApi(locale)).createDiscount(b, built.body), 'vendor.discount.created');
}

export async function updateDiscount(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, d] = ids(form, 'business', 'discount') ?? [];
  if (!b || !d) return notFound(form);
  const built = discountBody(form, false);
  if ('field' in built) return fail(locale, 'VALIDATION_FAILED', built.field);
  return attempt(locale, async () => (await vendorApi(locale)).updateDiscount(b, d, built.body));
}

/** A discount that was used on an order is kept for the record (DISCOUNT_IN_USE): turn it off instead. */
export async function deleteDiscount(_: ActionResult, form: FormData): Promise<ActionResult> {
  const locale = localeOf(form);
  const [b, d] = ids(form, 'business', 'discount') ?? [];
  if (!b || !d) return notFound(form);
  return attempt(locale, async () => (await vendorApi(locale)).deleteDiscount(b, d), 'vendor.form.removed');
}

