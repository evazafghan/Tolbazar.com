import type { paths } from './schema.gen';
import type {
  Cart,
  Category,
  ListingPage,
  OtpRequested,
  Problem,
  ProductDetail,
  Session,
  Store,
  User,
  WishlistItem,
} from './schemas';

export type * from './schemas';
export type { paths };

/** Every route path the client calls must exist in the generated OpenAPI spec. */
type ApiPath = keyof paths;
type Fill<P extends string> = P extends `${infer A}{${string}}${infer B}` ? `${A}${string}${Fill<B>}` : P;
function path<P extends ApiPath>(template: P, ...params: string[]): Fill<P> {
  let i = 0;
  return template.replace(/\{[^}]+\}/g, () => encodeURIComponent(params[i++] ?? '')) as Fill<P>;
}

/** Mirrors the validator in Search\Http\Controllers\BrowseController::search (not in the spec). */
export interface ProductQuery {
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

export function createApi(opts: ApiOptions) {
  const doFetch = opts.fetch ?? fetch;
  const base = opts.baseUrl.replace(/\/$/, '');

  async function call<T>(method: string, url: string, body?: unknown, extra?: Record<string, unknown>): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json', 'Accept-Language': opts.locale };
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    if (opts.token) headers.Authorization = `Bearer ${opts.token}`;
    if (opts.cartToken) headers['X-Cart-Token'] = opts.cartToken;
    const res = await doFetch(`${base}${url}`, {
      ...opts.init,
      ...extra,
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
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

  const qs = (query: object = {}) => {
    const sp = new URLSearchParams();
    for (const [k, v] of Object.entries(query)) {
      if (v === undefined || v === null || v === '') continue;
      sp.set(k, typeof v === 'boolean' ? (v ? '1' : '0') : String(v));
    }
    const s = sp.toString();
    return s ? `?${s}` : '';
  };

  return {
    // Browse (public)
    categories: () => call<{ data: Category[] }>('GET', path('/categories')).then((r) => r.data),
    products: (query: ProductQuery = {}) => call<ListingPage>('GET', path('/products') + qs(query)),
    product: (uuid: string) => call<{ data: ProductDetail }>('GET', path('/products/{product}', uuid)).then((r) => r.data),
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
