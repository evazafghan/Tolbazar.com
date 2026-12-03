import 'server-only';

/** Server-to-server API base URL (never exposed to the browser). */
export const API_URL = process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1';
/** Catalogue pages are cached and refreshed at most this often (ISR). */
export const REVALIDATE_SECONDS = 60;
export const IS_PROD = process.env.NODE_ENV === 'production';
/** Public URL of this site (canonical links, metadata). */
export const SITE_URL = process.env.SITE_URL ?? 'http://localhost:3000';
/** Origin product images are served from (as in next.config's CSP). In production this is the site itself. */
export const MEDIA_ORIGIN = process.env.MEDIA_ORIGIN ?? new URL(API_URL).origin;
export const MEDIA_IS_CROSS_ORIGIN = new URL(MEDIA_ORIGIN).origin !== new URL(SITE_URL).origin;
