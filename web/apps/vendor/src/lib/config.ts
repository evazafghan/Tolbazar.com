import 'server-only';

/** Server-to-server API base URL (never exposed to the browser). */
export const API_URL = process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1';
export const IS_PROD = process.env.NODE_ENV === 'production';
/** Signed out after this much inactivity (SECURITY_POLICY.md: 12 h for vendor web), within the token's own 7-day life. */
export const IDLE_MINUTES = Number(process.env.VENDOR_IDLE_MINUTES ?? 720);
