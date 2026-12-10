import 'server-only';

/** Server-to-server API base URL (never exposed to the browser). */
export const API_URL = process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1';
export const IS_PROD = process.env.NODE_ENV === 'production';
/** Staff are signed out after this much inactivity (ADMIN_DASHBOARD.md §2.2), within the token's own 12 h life. */
export const IDLE_MINUTES = Number(process.env.ADMIN_IDLE_MINUTES ?? 30);
