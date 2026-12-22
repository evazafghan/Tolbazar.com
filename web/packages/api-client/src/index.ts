import type { paths } from './schema.gen';
import type {
  Address,
  AuctionDetail,
  AuctionImage,
  AuctionPage,
  AuctionBid,
  AuctionSummary,
  AuctionTransaction,
  BidPlaced,
  DisputeReason,
  MyAuctionBid,
  SellerProfile,
  Cart,
  Coupon,
  StarRedemption,
  StarReward,
  StarTransactionPage,
  StarsWallet,
  FulfillmentMethod,
  Order,
  OrderListPage,
  Province,
  Quote,
  Category,
  ListingPage,
  OtpRequested,
  Problem,
  ProductContact,
  ProductDetail,
  Session,
  Store,
  Tracking,
  User,
  WishlistItem,
  MyRating,
  MyRatingPage,
  RatingOpportunity,
  RatingSubject,
  StoreRatingPage,
} from './schemas';

export type * from './schemas';
export { createAdminApi, type AdminApi } from './admin';
export type * from './admin';
export { createVendorApi, type VendorApi } from './vendor';
export type * from './vendor';
export type { paths };

/** Every route path the client calls must exist in the generated OpenAPI spec. */
type ApiPath = keyof paths;
type Fill<P extends string> = P extends `${infer A}{${string}}${infer B}` ? `${A}${string}${Fill<B>}` : P;
export function path<P extends ApiPath>(template: P, ...params: string[]): Fill<P> {
  let i = 0;
  return template.replace(/\{[^}]+\}/g, () => encodeURIComponent(params[i++] ?? '')) as Fill<P>;
}

/** Mirrors the validator in Search\Http\Controllers\BrowseController::search (not in the spec). */
/** Vertical filters (RATING_SYSTEM.md Part B); mirrors Verticals\Contracts\VerticalFilter::rules. */
export interface VerticalQuery {
  vertical?: 'real_estate' | 'vehicles' | 'handicrafts';
  make?: string;
  year_min?: number;
  year_max?: number;
  fuel?: 'petrol' | 'diesel' | 'hybrid' | 'electric' | 'lpg' | 'cng';
  transmission?: 'manual' | 'automatic';
  purpose?: 'sale' | 'rent';
  property_type?: 'house' | 'apartment' | 'land' | 'shop' | 'office' | 'other';
  rooms_min?: number;
  area_min?: number;
}

export interface ProductQuery extends VerticalQuery {
  q?: string;
  category?: string;
  province?: string;
  min_price?: number;
  max_price?: number;
  in_stock?: boolean;
  condition?: 'new' | 'used' | 'refurbished';
  sort?: 'relevance' | 'price_asc' | 'price_desc' | 'newest';
  page?: number;
  per_page?: number;
}

/** Mirrors the validator in Auctions\Http\Controllers\AuctionController::index. */
export interface AuctionQuery extends VerticalQuery {
  status?: 'live' | 'scheduled' | 'ended';
  category?: string;
  province?: string;
  seller?: string;
  q?: string;
  sort?: 'ending_soon' | 'newest' | 'price_asc' | 'price_desc' | 'most_bids';
  page?: number;
}

/** Translatable text: at least one of ps/fa/en. */
export type TranslatableInput = Partial<Record<'ps' | 'fa' | 'en', string>>;

/** Mirrors MyAuctionController::attributes (amounts in minor units). */
export interface AuctionInput {
  title: TranslatableInput;
  description: TranslatableInput;
  condition: 'new' | 'used' | 'refurbished';
  category_uuid: string;
  province: string;
  starting_price: number;
  reserve_price?: number | null;
  min_increment: number;
  starts_at?: string | null;
  duration_hours: number;
  allows_pickup?: boolean;
  allows_seller_delivery?: boolean;
}

export interface NewAddress {
  label?: string | null;
  recipient_name: string;
  recipient_phone: string;
  province_code: string;
  landmark: string;
  address_line?: string | null;
  location: { lat: number; lng: number };
  is_default?: boolean;
}

/** A new rating (RATING_SYSTEM.md §A8): the store of a completed store order, or whoever delivered it. */
export interface RatingInput {
  vendor_order: string;
  subject: RatingSubject;
  overall: number;
  /** Topic code => 1–5 (store: quality, communication, packaging, preparation; driver: speed, behavior, handling, communication). */
  scores?: Record<string, number>;
  comment?: string | null;
}

export interface QuoteInput {
  address_id?: string | null;
  fulfillment?: Array<{ store: string; method: FulfillmentMethod }>;
  /** A Stars coupon uuid; the quote says why it cannot be used, if so. */
  coupon?: string | null;
}

export interface PlaceOrderInput {
  quote_id: string;
  payment_method: 'cod';
  note?: string | null;
}

/** Mirrors OrderController::CANCEL_REASONS. */
export const CANCEL_REASONS = ['changed_mind', 'ordered_by_mistake', 'found_cheaper', 'delivery_too_slow', 'other'] as const;
export type CancelReason = (typeof CANCEL_REASONS)[number];

/** An RFC 9457 error from the API, with its stable `code`. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly problem: Problem,
  ) {
    super(`${status} ${problem.code}: ${problem.title}`);
    this.name = 'ApiError';
  }
  get code(): string {
    return this.problem.code;
  }
}

export interface ApiOptions {
  /** e.g. https://api.tolbazar.com/api/v1 */
  baseUrl: string;
  /** BCP 47 tag sent as Accept-Language (ps-AF, fa-AF, en). */
  locale: string;
  /** Sanctum bearer token. Server-side only: the browser never holds it (BFF, ADR-11). */
  token?: string | null;
  /** Guest cart token (X-Cart-Token). */
  cartToken?: string | null;
  fetch?: typeof fetch;
  /** Extra fetch options, e.g. Next.js `{ next: { revalidate: 60 } }`. */
  init?: RequestInit & Record<string, unknown>;
}

/** Request core shared by the customer and admin clients: JSON in and out, RFC 9457 errors as ApiError. */
export function createCaller(opts: ApiOptions) {
  const doFetch = opts.fetch ?? fetch;
  const base = opts.baseUrl.replace(/\/$/, '');

  async function call<T>(method: string, url: string, body?: unknown, extraHeaders: Record<string, string> = {}): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json', 'Accept-Language': opts.locale, ...extraHeaders };
    const form = body instanceof FormData;
    if (body !== undefined && !form) headers['Content-Type'] = 'application/json';
    if (opts.token) headers.Authorization = `Bearer ${opts.token}`;
    if (opts.cartToken) headers['X-Cart-Token'] = opts.cartToken;
    const res = await doFetch(`${base}${url}`, {
      ...opts.init,
      method,
      headers,
      body: body === undefined ? undefined : form ? body : JSON.stringify(body),
    });
    if (res.status === 204) return undefined as T;
    const json = (await res.json().catch(() => null)) as unknown;
    if (!res.ok) {
      const p = json as Partial<Problem> | null;
      throw new ApiError(res.status, {
        type: p?.type ?? 'about:blank',
        title: p?.title ?? res.statusText,
        status: res.status,
        code: p?.code ?? `HTTP_${res.status}`,
        ...p,
      } as Problem);
    }
    return json as T;
  }

  /** Raw text (e.g. CSV) with the same headers and error handling. */
  async function text(url: string): Promise<{ body: string; type: string | null; disposition: string | null }> {
    const headers: Record<string, string> = { Accept: 'text/csv, application/json', 'Accept-Language': opts.locale };
    if (opts.token) headers.Authorization = `Bearer ${opts.token}`;
    const res = await doFetch(`${base}${url}`, { ...opts.init, method: 'GET', headers });
    if (!res.ok) {
      const p = (await res.json().catch(() => null)) as Partial<Problem> | null;
      throw new ApiError(res.status, { type: 'about:blank', title: res.statusText, status: res.status, code: p?.code ?? `HTTP_${res.status}`, ...p } as Problem);
    }
    return { body: await res.text(), type: res.headers.get('content-type'), disposition: res.headers.get('content-disposition') };
  }

  /** A file (an uploaded document) as a stream, with the same headers and error handling. */
  async function file(url: string): Promise<{ body: ReadableStream<Uint8Array> | null; type: string | null; disposition: string | null; length: string | null }> {
    const headers: Record<string, string> = { Accept: '*/*', 'Accept-Language': opts.locale };
    if (opts.token) headers.Authorization = `Bearer ${opts.token}`;
    const res = await doFetch(`${base}${url}`, { ...opts.init, method: 'GET', headers });
    if (!res.ok) {
      const p = (await res.json().catch(() => null)) as Partial<Problem> | null;
      throw new ApiError(res.status, { type: 'about:blank', title: res.statusText, status: res.status, code: p?.code ?? `HTTP_${res.status}`, ...p } as Problem);
    }
    return { body: res.body, type: res.headers.get('content-type'), disposition: res.headers.get('content-disposition'), length: res.headers.get('content-length') };
  }

  return { call, text, file, qs };
}

/** Query string from an object: empty values are skipped, booleans become 1/0. */
export function qs(query: object = {}): string {
  const sp = new URLSearchParams();
  for (const [k, v] of Object.entries(query)) {
    if (v === undefined || v === null || v === '') continue;
    sp.set(k, typeof v === 'boolean' ? (v ? '1' : '0') : String(v));
  }
  const s = sp.toString();
  return s ? `?${s}` : '';
}

export function createApi(opts: ApiOptions) {
  const { call } = createCaller(opts);

  return {
    // Browse (public)
    categories: () => call<{ data: Category[] }>('GET', path('/categories')).then((r) => r.data),
    products: (query: ProductQuery = {}) => call<ListingPage>('GET', path('/products') + qs(query)),
    product: (uuid: string) => call<{ data: ProductDetail }>('GET', path('/products/{product}', uuid)).then((r) => r.data),
    /** Store phones for an enquiry-only product (real estate, vehicles); signed in. */
    productContact: (uuid: string) =>
      call<{ data: ProductContact }>('GET', path('/products/{product}/contact', uuid)).then((r) => r.data),
    store: (slug: string) => call<{ data: Store }>('GET', path('/stores/{slug}', slug)).then((r) => r.data),
    storeProducts: (slug: string, query: ProductQuery = {}) =>
      call<ListingPage>('GET', path('/stores/{slug}/products', slug) + qs(query)),

    // Cart (guest via cartToken, or customer via token)
    createCart: () => call<{ cart_token?: string; data: Cart }>('POST', path('/cart')),
    cart: () => call<{ data: Cart }>('GET', path('/cart')).then((r) => r.data),
    setCartItem: (offerUuid: string, qty: number) =>
      call<{ data: Cart }>('PUT', path('/cart/items/{offer}', offerUuid), { qty }).then((r) => r.data),
    removeCartItem: (offerUuid: string) =>
      call<{ data: Cart }>('DELETE', path('/cart/items/{offer}', offerUuid)).then((r) => r.data),
    clearCart: () => call<{ data: Cart }>('DELETE', path('/cart/items')).then((r) => r.data),
    mergeCart: (cartToken: string) =>
      call<{ data: Cart; merged_lines: number }>('POST', path('/cart/merge'), { cart_token: cartToken }),

    // Wishlist (customer)
    wishlist: () => call<{ data: WishlistItem[] }>('GET', path('/me/wishlist')).then((r) => r.data),
    saveToWishlist: (offerUuid: string) => call<void>('PUT', path('/me/wishlist/{offer}', offerUuid)),
    removeFromWishlist: (offerUuid: string) => call<void>('DELETE', path('/me/wishlist/{offer}', offerUuid)),

    // Addresses and provinces
    provinces: () => call<{ data: Province[] }>('GET', path('/geo/provinces')).then((r) => r.data),
    addresses: () => call<{ data: Address[] }>('GET', path('/me/addresses')).then((r) => r.data),
    createAddress: (input: NewAddress) => call<{ data: Address }>('POST', path('/me/addresses'), input).then((r) => r.data),

    // Checkout and orders (customer)
    quote: (input: QuoteInput) => call<{ data: Quote }>('POST', path('/checkout/quote'), input).then((r) => r.data),
    /** `idempotencyKey` must stay the same when retrying the same placement (16-64 of [A-Za-z0-9_-]). */
    placeOrder: (input: PlaceOrderInput, idempotencyKey: string) =>
      call<{ data: Order }>('POST', path('/orders'), input, { 'Idempotency-Key': idempotencyKey }).then((r) => r.data),
    orders: (query: { status?: string; cursor?: string; limit?: number } = {}) => call<OrderListPage>('GET', path('/orders') + qs(query)),
    order: (uuid: string) => call<{ data: Order }>('GET', path('/orders/{order}', uuid)).then((r) => r.data),
    cancelVendorOrder: (order: string, vendorOrder: string, reasonCode: CancelReason, reason?: string) =>
      call<{ data: Order }>('POST', path('/orders/{order}/vendor-orders/{vendorOrder}/cancel', order, vendorOrder), {
        reason_code: reasonCode,
        ...(reason ? { reason } : {}),
      }).then((r) => r.data),
    requestReturn: (order: string, vendorOrder: string, reason: string) =>
      call<{ data: Order }>('POST', path('/orders/{order}/vendor-orders/{vendorOrder}/return', order, vendorOrder), { reason }).then((r) => r.data),
    /** Delivery status, courier and the customer's delivery code (poll about every 15 s while on the way). */
    tracking: (order: string, vendorOrder: string) =>
      call<{ data: Tracking }>('GET', path('/orders/{order}/vendor-orders/{vendorOrder}/delivery', order, vendorOrder)).then((r) => r.data),

    // Auctions (public; a customer token adds `viewer`)
    auctions: (query: AuctionQuery = {}) => call<AuctionPage>('GET', path('/auctions') + qs(query)),
    auction: (uuid: string) => call<{ data: AuctionDetail }>('GET', path('/auctions/{auction}', uuid)).then((r) => r.data),
    auctionBids: (uuid: string) => call<{ data: AuctionBid[] }>('GET', path('/auctions/{auction}/bids', uuid)).then((r) => r.data),
    seller: (uuid: string) => call<{ data: SellerProfile }>('GET', path('/sellers/{seller}', uuid)).then((r) => r.data),

    // Auctions (customer)
    /** `idempotencyKey` must stay the same when retrying the same bid. */
    placeBid: (uuid: string, amount: number, idempotencyKey: string) =>
      call<{ data: BidPlaced }>('POST', path('/auctions/{auction}/bids', uuid), { amount }, { 'Idempotency-Key': idempotencyKey }).then((r) => r.data),
    myAuctionBids: () => call<{ data: MyAuctionBid[] }>('GET', path('/me/auction-bids')).then((r) => r.data),
    auctionWatchlist: () => call<{ data: AuctionSummary[] }>('GET', path('/me/watchlist/auctions')).then((r) => r.data),
    watchAuction: (uuid: string) => call<void>('PUT', path('/me/watchlist/auctions/{auction}', uuid)),
    unwatchAuction: (uuid: string) => call<void>('DELETE', path('/me/watchlist/auctions/{auction}', uuid)),
    sellerProfile: () => call<{ data: SellerProfile }>('GET', path('/me/seller-profile')).then((r) => r.data),
    saveSellerProfile: (input: { display_name: string; province: string; bio?: string | null }) =>
      call<{ data: SellerProfile }>('PUT', path('/me/seller-profile'), input).then((r) => r.data),
    myAuctions: (status?: string) => call<{ data: AuctionSummary[] }>('GET', path('/me/auctions') + qs({ status })).then((r) => r.data),
    myAuction: (uuid: string) => call<{ data: AuctionDetail }>('GET', path('/me/auctions/{auction}', uuid)).then((r) => r.data),
    createAuction: (input: AuctionInput) => call<{ data: AuctionDetail }>('POST', path('/me/auctions'), input).then((r) => r.data),
    updateAuction: (uuid: string, input: Partial<AuctionInput>) =>
      call<{ data: AuctionDetail }>('PATCH', path('/me/auctions/{auction}', uuid), input).then((r) => r.data),
    submitAuction: (uuid: string) => call<{ data: AuctionDetail }>('POST', path('/me/auctions/{auction}/submit', uuid)).then((r) => r.data),
    cancelAuction: (uuid: string, reason?: string) =>
      call<{ data: AuctionDetail }>('POST', path('/me/auctions/{auction}/cancel', uuid), reason ? { reason } : {}).then((r) => r.data),
    /** Multipart upload of one JPEG, PNG or WebP photo to a draft. */
    addAuctionImage: (uuid: string, image: Blob, filename = 'photo.jpg') => {
      const fd = new FormData();
      fd.append('image', image, filename);
      return call<{ data: AuctionImage }>('POST', path('/me/auctions/{auction}/images', uuid), fd).then((r) => r.data);
    },
    removeAuctionImage: (uuid: string, image: string) => call<void>('DELETE', path('/me/auctions/{auction}/images/{image}', uuid, image)),
    auctionTransactions: (role?: 'buyer' | 'seller') =>
      call<{ data: AuctionTransaction[] }>('GET', path('/me/auction-transactions') + qs({ role })).then((r) => r.data),
    auctionTransaction: (uuid: string) =>
      call<{ data: AuctionTransaction }>('GET', path('/me/auction-transactions/{transaction}', uuid)).then((r) => r.data),
    markHandedOver: (uuid: string, method: 'pickup' | 'seller_delivery') =>
      call<{ data: AuctionTransaction }>('POST', path('/me/auction-transactions/{transaction}/handed-over', uuid), { method }).then((r) => r.data),
    confirmReceived: (uuid: string) =>
      call<{ data: AuctionTransaction }>('POST', path('/me/auction-transactions/{transaction}/confirm-received', uuid)).then((r) => r.data),
    reportNoShow: (uuid: string) =>
      call<{ data: AuctionTransaction }>('POST', path('/me/auction-transactions/{transaction}/no-show', uuid)).then((r) => r.data),
    openDispute: (uuid: string, reason: DisputeReason, description: string) =>
      call<{ data: AuctionTransaction }>('POST', path('/me/auction-transactions/{transaction}/dispute', uuid), { reason, description }).then((r) => r.data),

    // Stars (loyalty points)
    starRewards: () => call<{ data: StarReward[] }>('GET', path('/stars/rewards')).then((r) => r.data),
    stars: () => call<{ data: StarsWallet }>('GET', path('/me/stars')).then((r) => r.data),
    starTransactions: (cursor?: string) => call<StarTransactionPage>('GET', path('/me/stars/transactions') + qs({ cursor })),
    /** `idempotencyKey` must stay the same when retrying the same redemption. */
    redeemReward: (reward: string, idempotencyKey: string) =>
      call<{ data: StarRedemption }>('POST', path('/me/stars/redemptions'), { reward }, { 'Idempotency-Key': idempotencyKey }).then((r) => r.data),
    coupons: (status: 'usable' | 'all' = 'all') => call<{ data: Coupon[] }>('GET', path('/me/coupons') + qs({ status })).then((r) => r.data),

    // Ratings (feedback on stores and drivers; not Stars)
    ratingOpportunities: () => call<{ data: RatingOpportunity[] }>('GET', path('/me/rating-opportunities')).then((r) => r.data),
    myRatings: (cursor?: string) => call<MyRatingPage>('GET', path('/me/ratings') + qs({ cursor })),
    rate: (input: RatingInput) => call<{ data: MyRating }>('POST', path('/ratings'), input).then((r) => r.data),
    editRating: (rating: string, input: Partial<Omit<RatingInput, 'vendor_order' | 'subject'>>) =>
      call<{ data: MyRating }>('PATCH', path('/ratings/{rating}', rating), input).then((r) => r.data),
    reportRating: (rating: string, reason: 'spam' | 'abusive' | 'personal_info' | 'fake' | 'other', note?: string) =>
      call<{ data: { reported: boolean } }>('POST', path('/ratings/{rating}/report', rating), { reason, note }).then((r) => r.data),
    storeRatings: (slug: string, cursor?: string) => call<StoreRatingPage>('GET', path('/stores/{slug}/ratings', slug) + qs({ cursor })),

    // Auth
    requestOtp: (phone: string) =>
      call<{ data: OtpRequested }>('POST', path('/auth/otp/request'), { phone }).then((r) => r.data),
    verifyOtp: (phone: string, code: string, device: { app: 'web_customer' | 'customer'; name?: string; platform?: 'web' | 'android' | 'ios' }) =>
      call<{ data: Session }>('POST', path('/auth/otp/verify'), { phone, code, device }).then((r) => r.data),
    me: () => call<{ data: User }>('GET', path('/me')).then((r) => r.data),
    logout: () => call<void>('POST', path('/auth/logout')),
  };
}

export type Api = ReturnType<typeof createApi>;
