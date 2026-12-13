/**
 * Vendor API client and contracts (VENDOR_WEB.md §3). Server-side only: the vendor website calls it with the token
 * from its HttpOnly session cookie. Every business-scoped call answers 404 for a business the caller is not a member
 * of (CLAUDE.md rule 8) and 403 VENDOR_ROLE_FORBIDDEN for an action the caller's role may not take.
 */
import { z } from 'zod';
import { createCaller, path, type ApiOptions } from './index';
import { isoDate, money, province, user, uuid, type Category, type Province, type User } from './schemas';

export const businessRole = z.enum(['owner', 'manager', 'staff']);
export const businessStatus = z.enum(['draft', 'pending_review', 'approved', 'rejected', 'suspended']);
export const businessType = z.enum(['sole_trader', 'company', 'cooperative', 'ngo']);

export const business = z.strictObject({
  uuid,
  legal_name: z.string(),
  /** In the request's language (falls back through ps → fa → en). */
  display_name: z.string().nullable(),
  type: businessType,
  licence_number: z.string().nullable(),
  /** Only ever the last 4 characters. */
  tax_number_last4: z.string().nullable(),
  phone: z.string().nullable(),
  email: z.string().nullable(),
  province: province.nullable(),
  address_text: z.string().nullable(),
  status: businessStatus,
  /** The reviewer's reason when rejected or suspended. */
  status_reason: z.string().nullable(),
  submitted_at: isoDate.nullable(),
  approved_at: isoDate.nullable(),
  my_role: businessRole.optional(),
  created_at: isoDate.nullable(),
});

export const documentType = z.enum(['business_licence', 'tax_certificate', 'national_id', 'other']);
export const businessDocument = z.strictObject({
  uuid,
  type: documentType,
  original_name: z.string().nullable(),
  mime_type: z.string(),
  size_bytes: z.number().int(),
  status: z.enum(['pending', 'approved', 'rejected']),
  /** The reviewer's note (e.g. why it was rejected). */
  notes: z.string().nullable(),
  reviewed_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
});

export const invitation = z.strictObject({
  uuid,
  role: businessRole,
  business: z.strictObject({ uuid, display_name: z.string().nullable() }),
  created_at: isoDate.nullable(),
});

export const twoFactorChallenge = z.strictObject({
  challenge_id: z.string(),
  method: z.enum(['totp', 'sms']),
  expires_in: z.number().int(),
});

/** The signed-in person (GET /me), with whether a password is set. */
export const vendorMe = user.and(z.object({ has_password: z.boolean() }));


/**
 * A translatable field: one string in the request's language, or every language ({ps, fa, en}) when the request
 * asks with `?include_translations=1` (edit forms).
 */
const translatable = z.union([z.string(), z.partialRecord(z.enum(['ps', 'fa', 'en']), z.string())]).nullable();
const cursorMeta = z.strictObject({ next_cursor: z.string().nullable() });
const attributeValues = z.record(z.string(), z.union([z.string(), z.number(), z.boolean(), z.array(z.string())]));

export const storeStatus = z.enum(['draft', 'active', 'paused', 'closed']);
export const storeHour = z.strictObject({
  /** 0 = Saturday … 6 = Friday (the Afghan week). */
  weekday: z.number().int().min(0).max(6),
  is_closed: z.boolean(),
  /** HH:MM, Kabul time. A closing time before the opening time means open past midnight. */
  opens_at: z.string().nullable(),
  closes_at: z.string().nullable(),
});
export const vendorStore = z.strictObject({
  uuid,
  slug: z.string(),
  name: translatable,
  description: translatable,
  phone: z.string().nullable(),
  province: province.nullable(),
  address_text: z.string().nullable(),
  location: z.strictObject({ lat: z.number(), lng: z.number() }),
  status: storeStatus,
  supports_platform_delivery: z.boolean(),
  supports_pickup: z.boolean(),
  pickup_instructions: translatable,
  vendor_delivery_enabled: z.boolean(),
  fulfillment_methods: z.array(z.enum(['pickup', 'platform_delivery', 'vendor_delivery'])),
  min_order: money.nullable(),
  prep_time_minutes: z.number().int().nullable(),
  hours: z.array(storeHour),
  created_at: isoDate.nullable(),
  updated_at: isoDate.nullable(),
});
/** The store's own delivery (vendor drivers). Fees are configured here, never hardcoded (CLAUDE.md rule 5). */
export const deliverySettings = z.union([
  z.strictObject({ is_enabled: z.literal(false) }),
  z.strictObject({
    is_enabled: z.boolean(),
    fee_mode: z.enum(['flat', 'by_distance']),
    flat_fee: money.nullable(),
    base_fee: money.nullable(),
    per_km: money.nullable(),
    free_over: money.nullable(),
    max_distance_km: z.number().nullable(),
    delivery_time_min: z.number().int().nullable(),
    delivery_time_max: z.number().int().nullable(),
  }),
]);

export const attributeDefinition = z.strictObject({
  uuid,
  code: z.string(),
  name: translatable,
  type: z.enum(['text', 'number', 'select', 'multiselect', 'bool']),
  unit: z.string().nullable(),
  options: z.array(z.strictObject({ value: z.string(), label: translatable })).nullable(),
  is_filterable: z.boolean(),
  is_required: z.boolean(),
  sort: z.number().int(),
});
/** GET /categories/{slug}: a category with its path, children and the attributes its products fill in. */
export const categoryDetail = z.strictObject({
  uuid,
  slug: z.string(),
  name: z.string().nullable(),
  description: z.string().nullable(),
  icon: z.string().nullable(),
  vertical: z.string(),
  sort: z.number().int(),
  path: z.array(z.strictObject({ uuid, slug: z.string(), name: z.string().nullable() })),
  children: z.array(z.unknown()),
  attributes: z.array(attributeDefinition),
});

export const productStatus = z.enum(['draft', 'pending_review', 'approved', 'rejected', 'archived']);
export const variant = z.strictObject({
  uuid,
  sku: z.string().nullable(),
  attributes: z.record(z.string(), z.string()),
  barcode: z.string().nullable(),
  weight_grams: z.number().int().nullable(),
  is_default: z.boolean(),
  is_active: z.boolean(),
});
/** Image URLs (WebP, AVIF when available) in three sizes; relative to the media origin in tests. */
const imageFormats = z.strictObject({ webp: z.string(), avif: z.string().optional() });
export const productImage = z.strictObject({
  uuid,
  variant_uuid: uuid.nullable(),
  width: z.number().int().nullable(),
  height: z.number().int().nullable(),
  alt: translatable,
  sort: z.number().int(),
  urls: z.strictObject({ sm: imageFormats, md: imageFormats, lg: imageFormats }),
});
export const vendorProduct = z.strictObject({
  uuid,
  slug: z.string(),
  name: translatable,
  description: translatable,
  brand: z.string().nullable(),
  condition: z.enum(['new', 'used', 'refurbished']).nullable(),
  category: z.strictObject({ uuid, slug: z.string(), name: z.string().nullable(), vertical: z.string() }),
  attributes: attributeValues,
  /** Real estate, vehicle or handicraft details (RATING_SYSTEM.md Part B); null for general categories. */
  details: z.record(z.string(), z.unknown()).nullable(),
  status: productStatus,
  /** The reviewer's reason when rejected. */
  status_reason: z.string().nullable(),
  has_variants: z.boolean(),
  variants: z.array(variant),
  images: z.array(productImage),
  submitted_at: isoDate.nullable(),
  approved_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
  updated_at: isoDate.nullable(),
});
export const productPage = z.strictObject({ data: z.array(vendorProduct), meta: cursorMeta });

/** A store's price and stock for one variant. Money is integer minor units (puls). */
export const offer = z.strictObject({
  uuid,
  product_uuid: uuid.nullable(),
  variant_uuid: uuid.nullable(),
  sku: z.string().nullable(),
  product_status: productStatus.nullable(),
  price: money,
  compare_at: money.nullable(),
  /** The price a customer pays now (after an active discount). */
  current_price: money.nullable(),
  active_discount_uuid: uuid.nullable(),
  is_active: z.boolean(),
  max_per_order: z.number().int().nullable(),
  inventory: z
    .strictObject({
      track_stock: z.boolean(),
      on_hand: z.number().int(),
      reserved: z.number().int(),
      available: z.number().int(),
      low_stock_threshold: z.number().int(),
      is_low: z.boolean(),
      /** Optimistic lock for "set the count": send it back as `expected_version`. */
      version: z.number().int(),
    })
    .nullable(),
  updated_at: isoDate.nullable(),
});
export const offerPage = z.strictObject({ data: z.array(offer), meta: cursorMeta });
export const stockMovement = z.strictObject({
  type: z.string(),
  /** Signed: + into stock, − out of it. */
  qty: z.number().int(),
  on_hand_after: z.number().int(),
  reason: z.string().nullable(),
  reference_type: z.string().nullable(),
  reference_id: uuid.nullable(),
  created_at: isoDate,
});
export const movementPage = z.strictObject({ data: z.array(stockMovement), meta: cursorMeta });

export const discountScope = z.enum(['business', 'store', 'category', 'product', 'variant']);
export const discount = z.strictObject({
  uuid,
  name: translatable,
  scope: discountScope,
  scope_uuid: uuid.nullable(),
  type: z.enum(['percent', 'fixed']),
  /** Percent in basis points (1000 = 10 %); fixed in minor units. */
  value: z.number().int(),
  currency: z.string().length(3),
  starts_at: isoDate,
  ends_at: isoDate.nullable(),
  max_uses: z.number().int().nullable(),
  uses_count: z.number().int(),
  is_active: z.boolean(),
});

export type BusinessRole = z.infer<typeof businessRole>;
export type BusinessStatus = z.infer<typeof businessStatus>;
export type BusinessType = z.infer<typeof businessType>;
export type Business = z.infer<typeof business>;
export type DocumentType = z.infer<typeof documentType>;
export type BusinessDocument = z.infer<typeof businessDocument>;
export type Invitation = z.infer<typeof invitation>;
export type TwoFactorChallenge = z.infer<typeof twoFactorChallenge>;
export type Translatable = z.infer<typeof translatable>;
export type StoreStatus = z.infer<typeof storeStatus>;
export type StoreHour = z.infer<typeof storeHour>;
export type VendorStore = z.infer<typeof vendorStore>;
export type DeliverySettings = z.infer<typeof deliverySettings>;
export type AttributeDefinition = z.infer<typeof attributeDefinition>;
export type CategoryDetail = z.infer<typeof categoryDetail>;
export type ProductStatus = z.infer<typeof productStatus>;
export type Variant = z.infer<typeof variant>;
export type ProductImage = z.infer<typeof productImage>;
export type VendorProduct = z.infer<typeof vendorProduct>;
export type ProductPage = z.infer<typeof productPage>;
export type VendorOffer = z.infer<typeof offer>;
export type OfferPage = z.infer<typeof offerPage>;
export type StockMovement = z.infer<typeof stockMovement>;
export type MovementPage = z.infer<typeof movementPage>;
export type DiscountScope = z.infer<typeof discountScope>;
export type Discount = z.infer<typeof discount>;
export type VendorMe = User & { has_password: boolean };

/** Fields of POST /vendor/businesses and PATCH /vendor/businesses/{business}. */
export interface BusinessInput {
  legal_name?: string;
  display_name?: Partial<Record<'ps' | 'fa' | 'en', string>>;
  type?: BusinessType;
  licence_number?: string | null;
  tax_number?: string | null;
  phone?: string;
  email?: string | null;
  province_code?: string;
  address_text?: string | null;
}

/** Query string from defined values only. */
function qs(q: Record<string, string | number | undefined>): string {
  const sp = new URLSearchParams();
  for (const [k, v] of Object.entries(q)) if (v !== undefined && v !== '') sp.set(k, String(v));
  const s = sp.toString();
  return s ? `?${s}` : '';
}

export function createVendorApi(opts: ApiOptions) {
  const { call, file } = createCaller(opts);
  const data = <T>(p: Promise<{ data: T }>) => p.then((r) => r.data);

  return {
    // Account
    me: () => data(call<{ data: VendorMe }>('GET', path('/me'))),
    updateMe: (body: { name?: string | null; locale?: string }) => data(call<{ data: VendorMe }>('PATCH', path('/me'), body)),
    setPassword: (body: { current_password?: string; password: string; password_confirmation: string }) =>
      call<void>('PUT', path('/me/password'), body),
    logout: () => call<void>('POST', path('/auth/logout')),
    logoutAll: () => call<void>('POST', path('/auth/logout-all')),
    provinces: () => data(call<{ data: Province[] }>('GET', path('/geo/provinces'))),

    // Invitations addressed to me
    invitations: () => data(call<{ data: Invitation[] }>('GET', path('/vendor/invitations'))),
    acceptInvitation: (id: string) =>
      data(call<{ data: { business_uuid: string; role: BusinessRole; status: 'active' } }>('POST', path('/vendor/invitations/{invitation}/accept', id))),
    declineInvitation: (id: string) => call<void>('POST', path('/vendor/invitations/{invitation}/decline', id)),

    // Businesses I belong to; applying
    businesses: () => data(call<{ data: Business[] }>('GET', path('/vendor/businesses'))),
    business: (b: string) => data(call<{ data: Business }>('GET', path('/vendor/businesses/{business}', b))),
    createBusiness: (body: BusinessInput) => data(call<{ data: Business }>('POST', path('/vendor/businesses'), body)),
    updateBusiness: (b: string, body: BusinessInput) => data(call<{ data: Business }>('PATCH', path('/vendor/businesses/{business}', b), body)),
    submitBusiness: (b: string) => data(call<{ data: Business }>('POST', path('/vendor/businesses/{business}/submit', b))),
    documents: (b: string) => data(call<{ data: BusinessDocument[] }>('GET', path('/vendor/businesses/{business}/documents', b))),
    /** Multipart: `type` and `file` (PDF, JPEG, PNG or WebP; the API checks the content, max 10 MB). */
    uploadDocument: (b: string, form: FormData) =>
      data(call<{ data: BusinessDocument }>('POST', path('/vendor/businesses/{business}/documents', b), form)),
    documentFile: (b: string, doc: string) => file(path('/vendor/businesses/{business}/documents/{document}/file', b, doc)),

    // Stores (business-scoped; the API answers 404 for another business's store)
    stores: (b: string) => data(call<{ data: VendorStore[] }>('GET', path('/vendor/businesses/{business}/stores', b))),
    store: (b: string, s: string) =>
      data(call<{ data: VendorStore }>('GET', `${path('/vendor/businesses/{business}/stores/{store}', b, s)}?include_translations=1`)),
    createStore: (b: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorStore }>('POST', path('/vendor/businesses/{business}/stores', b), body)),
    updateStore: (b: string, s: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorStore }>('PATCH', path('/vendor/businesses/{business}/stores/{store}', b, s), body)),
    saveHours: (b: string, s: string, hours: StoreHour[]) =>
      data(call<{ data: StoreHour[] }>('PUT', path('/vendor/businesses/{business}/stores/{store}/hours', b, s), { hours })),
    deliverySettings: (b: string, s: string) =>
      data(call<{ data: DeliverySettings }>('GET', path('/vendor/businesses/{business}/stores/{store}/delivery-settings', b, s))),
    saveDeliverySettings: (b: string, s: string, body: Record<string, unknown>) =>
      data(call<{ data: DeliverySettings }>('PUT', path('/vendor/businesses/{business}/stores/{store}/delivery-settings', b, s), body)),

    // Categories (public)
    categoryTree: () => data(call<{ data: Category[] }>('GET', path('/categories'))),
    category: (slug: string) => data(call<{ data: CategoryDetail }>('GET', path('/categories/{slug}', slug))),

    // Products
    products: (b: string, q: { status?: string; q?: string; cursor?: string; limit?: number } = {}) =>
      call<ProductPage>('GET', `${path('/vendor/businesses/{business}/products', b)}${qs(q)}`),
    product: (b: string, p: string) =>
      data(call<{ data: VendorProduct }>('GET', `${path('/vendor/businesses/{business}/products/{product}', b, p)}?include_translations=1`)),
    createProduct: (b: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorProduct }>('POST', path('/vendor/businesses/{business}/products', b), body)),
    updateProduct: (b: string, p: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorProduct }>('PATCH', path('/vendor/businesses/{business}/products/{product}', b, p), body)),
    deleteProduct: (b: string, p: string) => call<void>('DELETE', path('/vendor/businesses/{business}/products/{product}', b, p)),
    productAction: (b: string, p: string, action: 'submit' | 'archive' | 'restore') =>
      data(
        call<{ data: VendorProduct }>(
          'POST',
          action === 'submit'
            ? path('/vendor/businesses/{business}/products/{product}/submit', b, p)
            : action === 'archive'
              ? path('/vendor/businesses/{business}/products/{product}/archive', b, p)
              : path('/vendor/businesses/{business}/products/{product}/restore', b, p),
        ),
      ),
    addVariant: (b: string, p: string, body: Record<string, unknown>) =>
      data(call<{ data: Variant }>('POST', path('/vendor/businesses/{business}/products/{product}/variants', b, p), body)),
    updateVariant: (b: string, p: string, v: string, body: Record<string, unknown>) =>
      data(call<{ data: Variant }>('PATCH', path('/vendor/businesses/{business}/products/{product}/variants/{variant}', b, p, v), body)),
    deleteVariant: (b: string, p: string, v: string) =>
      call<void>('DELETE', path('/vendor/businesses/{business}/products/{product}/variants/{variant}', b, p, v)),
    /** Multipart: `image` (JPEG, PNG or WebP), optional `alt[ps|fa|en]`, `variant_uuid`, `sort`. */
    uploadImage: (b: string, p: string, form: FormData) =>
      data(call<{ data: ProductImage }>('POST', path('/vendor/businesses/{business}/products/{product}/images', b, p), form)),
    deleteImage: (b: string, p: string, i: string) =>
      call<void>('DELETE', path('/vendor/businesses/{business}/products/{product}/images/{image}', b, p, i)),

    // Offers and stock (per store)
    offers: (b: string, s: string, q: { product_uuid?: string; low_stock?: 1; cursor?: string; limit?: number } = {}) =>
      call<OfferPage>('GET', `${path('/vendor/businesses/{business}/stores/{store}/offers', b, s)}${qs(q)}`),
    offer: (b: string, s: string, o: string) =>
      data(call<{ data: VendorOffer }>('GET', path('/vendor/businesses/{business}/stores/{store}/offers/{offer}', b, s, o))),
    createOffer: (b: string, s: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorOffer }>('POST', path('/vendor/businesses/{business}/stores/{store}/offers', b, s), body)),
    updateOffer: (b: string, s: string, o: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorOffer }>('PATCH', path('/vendor/businesses/{business}/stores/{store}/offers/{offer}', b, s, o), body)),
    /** A stock movement (`type` + signed `qty`) or a counted total (`set_on_hand` + `expected_version`). */
    moveStock: (b: string, s: string, o: string, body: Record<string, unknown>) =>
      data(call<{ data: VendorOffer }>('POST', path('/vendor/businesses/{business}/stores/{store}/offers/{offer}/stock', b, s, o), body)),
    movements: (b: string, s: string, o: string, q: { cursor?: string } = {}) =>
      call<MovementPage>('GET', `${path('/vendor/businesses/{business}/stores/{store}/offers/{offer}/movements', b, s, o)}${qs(q)}`),

    // Discounts
    discounts: (b: string) =>
      data(call<{ data: Discount[] }>('GET', `${path('/vendor/businesses/{business}/discounts', b)}?include_translations=1`)),
    createDiscount: (b: string, body: Record<string, unknown>) =>
      data(call<{ data: Discount }>('POST', path('/vendor/businesses/{business}/discounts', b), body)),
    updateDiscount: (b: string, d: string, body: Record<string, unknown>) =>
      data(call<{ data: Discount }>('PATCH', path('/vendor/businesses/{business}/discounts/{discount}', b, d), body)),
    deleteDiscount: (b: string, d: string) => call<void>('DELETE', path('/vendor/businesses/{business}/discounts/{discount}', b, d)),

    /** Other vendor areas through one typed door: the path must exist in the OpenAPI spec (see `path`). */
    get: <T = unknown>(url: string) => call<T>('GET', url),
    post: <T = unknown>(url: string, body: unknown = {}, headers: Record<string, string> = {}) => call<T>('POST', url, body, headers),
    put: <T = unknown>(url: string, body: unknown = {}) => call<T>('PUT', url, body),
    patch: <T = unknown>(url: string, body: unknown = {}) => call<T>('PATCH', url, body),
    delete: <T = unknown>(url: string) => call<T>('DELETE', url),
  };
}

export type VendorApi = ReturnType<typeof createVendorApi>;
