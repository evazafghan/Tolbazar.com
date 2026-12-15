/**
 * Vendor API client and contracts (VENDOR_WEB.md §3). Server-side only: the vendor website calls it with the token
 * from its HttpOnly session cookie. Every business-scoped call answers 404 for a business the caller is not a member
 * of (CLAUDE.md rule 8) and 403 VENDOR_ROLE_FORBIDDEN for an action the caller's role may not take.
 */
import { z } from 'zod';
import { createCaller, path, type ApiOptions } from './index';
import {
  deliveryJobStatus,
  fulfillmentMethod,
  imageSet,
  isoDate,
  money,
  province,
  storeRef,
  totals,
  user,
  uuid,
  vehicleType,
  vendorOrderStatus,
  myRating,
  type Category,
  type Province,
  type User,
} from './schemas';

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
export type StoreOrderAction = z.infer<typeof vendorOrderAction>;
export type StoreOrder = z.infer<typeof vendorOrder>;
export type StoreOrderPage = z.infer<typeof vendorOrderPage>;
export type DeliveryJob = z.infer<typeof deliveryJob>;
export type VendorDriver = z.infer<typeof vendorDriver>;
export type Member = z.infer<typeof member>;
export type StoreRole = z.infer<typeof storeRole>;
export type StoreStaff = z.infer<typeof storeStaff>;
export type Statement = z.infer<typeof statement>;
export type PayoutStatus = z.infer<typeof payoutStatus>;
export type Payout = z.infer<typeof payout>;
export type StoreRatingForVendor = z.infer<typeof storeRatingForVendor>;
export type StoreRatingForVendorPage = z.infer<typeof storeRatingForVendorPage>;
export type VendorMe = User & { has_password: boolean };
// Orders and delivery (VENDOR_WEB.md §6, part 3)
export const vendorOrderAction = z.enum([
  'accept',
  'reject',
  'preparing',
  'ready',
  'ready-for-pickup',
  'pickup-confirm',
  'cancel',
  'accept-return',
  'reject-return',
]);
export const vendorOrder = z.strictObject({
  uuid,
  number: z.string(),
  status: vendorOrderStatus,
  fulfillment_method: fulfillmentMethod,
  store: storeRef.nullable(),
  created_at: isoDate,
  eta_minutes: z.strictObject({ min: z.number().int(), max: z.number().int() }).nullable(),
  items: z.array(
    z.strictObject({
      product_uuid: uuid.nullable(),
      variant_uuid: uuid.nullable(),
      name: z.string().nullable(),
      variant: z.record(z.string(), z.union([z.string(), z.number(), z.boolean()])),
      image: imageSet.nullable(),
      qty: z.number().int(),
      unit_price: money,
      discount: money,
      line_total: money,
    }),
  ),
  totals,
  cancellation: z.strictObject({ by: z.string(), reason_code: z.string(), reason: z.string().nullable() }).nullable(),
  refunds: z.array(z.strictObject({ uuid, amount: money, method: z.string(), status: z.string() })),
  order_number: z.string(),
  payment_method: z.string(),
  /** Only while the order waits to be accepted: after this the API rejects it on the store's behalf. */
  accept_by: isoDate.nullable(),
  /** What the store may do next; the site shows exactly these buttons. */
  allowed_actions: z.array(vendorOrderAction),
  // Detail view only (GET …/orders/{vendorOrder}):
  note: z.string().nullable().optional(),
  /** Only for the store's own delivery. */
  delivery_address: z
    .strictObject({
      label: z.string().nullable(),
      recipient_name: z.string(),
      recipient_phone: z.string(),
      province_code: z.string().nullable(),
      landmark: z.string(),
      address_line: z.string().nullable(),
      lat: z.number(),
      lng: z.number(),
    })
    .nullable()
    .optional(),
  history: z
    .array(z.strictObject({ from: vendorOrderStatus.nullable(), status: vendorOrderStatus, actor: z.string(), reason: z.string().nullable(), at: isoDate }))
    .optional(),
});
export const vendorOrderPage = z.strictObject({ data: z.array(vendorOrder), meta: cursorMeta });

export const deliveryJob = z.strictObject({
  uuid,
  mode: z.enum(['platform', 'vendor']),
  status: deliveryJobStatus,
  vendor_order: z.strictObject({ uuid, number: z.string(), status: vendorOrderStatus }).nullable(),
  store: z.strictObject({
    uuid: uuid.nullable(),
    name: translatable,
    province: province.nullable(),
    address: z.string().nullable(),
    phone: z.string().nullable(),
    location: z.strictObject({ lat: z.number(), lng: z.number() }),
  }),
  dropoff: z.strictObject({
    province: province.nullable(),
    /** Contact details only while the job is live. */
    recipient_name: z.string().nullable(),
    recipient_phone: z.string().nullable(),
    landmark: z.string().nullable(),
    address_line: z.string().nullable(),
    location: z.strictObject({ lat: z.number(), lng: z.number() }).nullable(),
  }),
  distance_m: z.number().int().nullable(),
  cash_to_collect: money,
  fee: money,
  earning: money.nullable(),
  wave: z.number().int().nullable(),
  escalated: z.boolean(),
  courier: z
    .union([
      z.strictObject({ type: z.literal('vendor'), uuid, name: z.string() }),
      z.strictObject({ type: z.literal('platform'), name: z.string().nullable() }),
    ])
    .nullable(),
  code_attempts_left: z.number().int().nullable(),
  assigned_at: isoDate.nullable(),
  picked_up_at: isoDate.nullable(),
  delivered_at: isoDate.nullable(),
  ended_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
});

/** The business's own drivers (`vendor_drivers`), never the platform's couriers (CLAUDE.md rule 7). */
export const vendorDriver = z.strictObject({
  uuid,
  name: z.string(),
  phone: z.string().nullable(),
  vehicle_type: vehicleType,
  status: z.enum(['active', 'inactive']),
  last_location_at: isoDate.nullable(),
  active_jobs: z.number().int(),
});

// Team, money and ratings (VENDOR_WEB.md §6, part 3b)
const person = z.strictObject({ uuid, name: z.string().nullable(), phone: z.string().nullable() });
export const member = z.strictObject({
  uuid,
  role: businessRole,
  status: z.enum(['invited', 'active']),
  user: person.nullable(),
  joined_at: isoDate.nullable(),
  created_at: isoDate.nullable(),
});
export const storeRole = z.enum(['manager', 'cashier', 'packer']);
export const storeStaff = z.strictObject({ member_uuid: uuid, store_role: storeRole, business_role: businessRole, user: person.nullable() });

export const statement = z.strictObject({
  /** What TolBazar owes the business (sales it settled, less commission). */
  payable: money,
  /** Commission the business owes TolBazar on cash it collected itself. */
  commission_owed: money,
  available_for_payout: money,
  totals: z.strictObject({ completed_orders: z.number().int(), sales: money, commission: money, paid_out: money }),
  sales: z.array(z.strictObject({ vendor_order_uuid: uuid, sales: money, commission: money, settled_at: isoDate })),
});
export const payoutStatus = z.enum(['requested', 'approved', 'paid', 'rejected']);
export const payout = z.strictObject({
  uuid,
  amount: money,
  status: payoutStatus,
  note: z.string().nullable(),
  netted: money.nullable(),
  payment_reference: z.string().nullable(),
  rejection_reason: z.string().nullable(),
  approved_at: isoDate.nullable(),
  paid_at: isoDate.nullable(),
  created_at: isoDate,
});

/** A rating of one of the business's stores (1–5 feedback, never Stars). */
export const storeRatingForVendor = myRating.omit({ editable_until: true, can_edit: true });
export const storeRatingForVendorPage = z.strictObject({ data: z.array(storeRatingForVendor), meta: z.strictObject({ next_cursor: uuid.nullable() }) });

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

/** Each order action has its own path in the spec (typed templates, no string building). */
function orderActionPath(b: string, o: string, action: StoreOrderAction) {
  switch (action) {
    case 'accept':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/accept', b, o);
    case 'reject':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/reject', b, o);
    case 'preparing':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/preparing', b, o);
    case 'ready':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/ready', b, o);
    case 'ready-for-pickup':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/ready-for-pickup', b, o);
    case 'pickup-confirm':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/pickup-confirm', b, o);
    case 'cancel':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/cancel', b, o);
    case 'accept-return':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/accept-return', b, o);
    case 'reject-return':
      return path('/vendor/businesses/{business}/orders/{vendorOrder}/reject-return', b, o);
  }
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

    // Orders (business-scoped; another business's order answers 404)
    orders: (b: string, q: { status?: string; store?: string; cursor?: string; limit?: number } = {}) =>
      call<StoreOrderPage>(
        'GET',
        `${path('/vendor/businesses/{business}/orders', b)}${qs({ 'status[]': q.status, store: q.store, cursor: q.cursor, limit: q.limit })}`,
      ),
    order: (b: string, o: string) => data(call<{ data: StoreOrder }>('GET', path('/vendor/businesses/{business}/orders/{vendorOrder}', b, o))),
    /**
     * One of the order's `allowed_actions`. Bodies: reject {reason_code, reason?}, cancel {reason_code, reason},
     * pickup-confirm {code}, accept-return {restock, note?}, reject-return {reason}; the others none.
     */
    orderAction: (b: string, o: string, action: StoreOrderAction, body: Record<string, unknown> = {}) =>
      data(call<{ data: StoreOrder }>('POST', orderActionPath(b, o, action), body)),
    orderDelivery: (b: string, o: string) =>
      data(call<{ data: DeliveryJob | null }>('GET', path('/vendor/businesses/{business}/orders/{vendorOrder}/delivery', b, o))),
    /** Own delivery: give the ready order to one of the business's active drivers (or another one before pickup). */
    assignDriver: (b: string, o: string, driver: string) =>
      data(call<{ data: DeliveryJob }>('POST', path('/vendor/businesses/{business}/orders/{vendorOrder}/delivery/assign', b, o), { driver })),
    /** Platform delivery: ask for a courier again after a failed delivery. */
    redispatch: (b: string, o: string) =>
      data(call<{ data: DeliveryJob }>('POST', path('/vendor/businesses/{business}/orders/{vendorOrder}/delivery/redispatch', b, o))),
    deliveryJobs: (b: string, q: { status?: string } = {}) =>
      data(call<{ data: DeliveryJob[] }>('GET', `${path('/vendor/businesses/{business}/delivery-jobs', b)}${qs({ 'status[]': q.status })}`)),

    // The business's own drivers
    drivers: (b: string) => data(call<{ data: VendorDriver[] }>('GET', path('/vendor/businesses/{business}/drivers', b))),
    addDriver: (b: string, body: { phone: string; name: string; vehicle_type: string }) =>
      data(call<{ data: VendorDriver }>('POST', path('/vendor/businesses/{business}/drivers', b), body)),
    updateDriver: (b: string, d: string, body: { name?: string; vehicle_type?: string; status?: 'active' | 'inactive' }) =>
      data(call<{ data: VendorDriver }>('PATCH', path('/vendor/businesses/{business}/drivers/{driver}', b, d), body)),

    // Team (owners manage managers and staff; managers manage staff)
    members: (b: string) => data(call<{ data: Member[] }>('GET', path('/vendor/businesses/{business}/members', b))),
    /** Invites by mobile number: the person gets an SMS and accepts after signing in. */
    inviteMember: (b: string, body: { phone: string; role: 'manager' | 'staff' }) =>
      data(call<{ data: Member }>('POST', path('/vendor/businesses/{business}/members', b), body)),
    updateMember: (b: string, m: string, role: 'manager' | 'staff') =>
      data(call<{ data: Member }>('PATCH', path('/vendor/businesses/{business}/members/{member}', b, m), { role })),
    /** Removes a member or cancels an invitation; their store roles go too. */
    removeMember: (b: string, m: string) => call<void>('DELETE', path('/vendor/businesses/{business}/members/{member}', b, m)),
    storeStaff: (b: string, s: string) => data(call<{ data: StoreStaff[] }>('GET', path('/vendor/businesses/{business}/stores/{store}/staff', b, s))),
    setStoreStaff: (b: string, s: string, m: string, role: StoreRole) =>
      call<unknown>('PUT', path('/vendor/businesses/{business}/stores/{store}/staff/{member}', b, s, m), { role }),
    removeStoreStaff: (b: string, s: string, m: string) =>
      call<void>('DELETE', path('/vendor/businesses/{business}/stores/{store}/staff/{member}', b, s, m)),

    // Money
    statement: (b: string) => data(call<{ data: Statement }>('GET', path('/vendor/businesses/{business}/finance/statement', b))),
    payouts: (b: string) => data(call<{ data: Payout[] }>('GET', path('/vendor/businesses/{business}/finance/payouts', b))),
    /** Amount in puls. The same `idempotencyKey` never makes a second request (a double click, a retry). */
    requestPayout: (b: string, body: { amount: number; note?: string | null }, idempotencyKey: string) =>
      data(call<{ data: Payout }>('POST', path('/vendor/businesses/{business}/finance/payouts', b), body, { 'Idempotency-Key': idempotencyKey })),

    // Ratings of the business's stores
    ratings: (b: string, q: { store?: string; cursor?: string } = {}) =>
      call<StoreRatingForVendorPage>('GET', `${path('/vendor/businesses/{business}/ratings', b)}${qs(q)}`),
    /** The store's one public reply to a rating. */
    respondToRating: (b: string, r: string, body: string) =>
      data(call<{ data: StoreRatingForVendor }>('POST', path('/vendor/businesses/{business}/ratings/{rating}/response', b, r), { body })),

    /** Other vendor areas through one typed door: the path must exist in the OpenAPI spec (see `path`). */
    get: <T = unknown>(url: string) => call<T>('GET', url),
    post: <T = unknown>(url: string, body: unknown = {}, headers: Record<string, string> = {}) => call<T>('POST', url, body, headers),
    put: <T = unknown>(url: string, body: unknown = {}) => call<T>('PUT', url, body),
    patch: <T = unknown>(url: string, body: unknown = {}) => call<T>('PATCH', url, body),
    delete: <T = unknown>(url: string) => call<T>('DELETE', url),
  };
}

export type VendorApi = ReturnType<typeof createVendorApi>;
