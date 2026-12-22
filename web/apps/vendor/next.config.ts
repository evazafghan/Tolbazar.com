import type { NextConfig } from 'next';

// Vendor site: no third-party origins, never framed, never indexed, never cached (VENDOR_WEB.md §4). Product photos
// come from TolBazar's own media origin (the API's in development; /storage/media on the site's origin in production).
const api = new URL(process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1');
const media = process.env.MEDIA_ORIGIN ?? api.origin;
const csp = [
  "default-src 'self'",
  `img-src 'self' data: ${media}`,
  "font-src 'self'",
  "style-src 'self' 'unsafe-inline'",
  `script-src 'self' 'unsafe-inline'${process.env.NODE_ENV === 'development' ? " 'unsafe-eval'" : ''}`,
  "connect-src 'self'",
  "frame-ancestors 'none'",
  "base-uri 'self'",
  "form-action 'self'",
  "object-src 'none'",
].join('; ');

const config: NextConfig = {
  output: 'standalone',
  poweredByHeader: false,
  reactStrictMode: true,
  transpilePackages: ['@tolbazar/ui', '@tolbazar/i18n', '@tolbazar/api-client', '@tolbazar/tokens'],
  images: { unoptimized: true },
  // Verification documents (max 10 MB, checked again by the API) are posted through a server action.
  // The production container is read-only (infra/compose/stack): regenerated pages and fetched data stay in
  // memory (Next's LRU, 50 MB) instead of failing to be written under .next/ on every revalidation.
  experimental: { inlineCss: true, isrFlushToDisk: false, serverActions: { bodySizeLimit: '11mb' } },
  async headers() {
    return [
      {
        source: '/:path*',
        headers: [
          { key: 'Content-Security-Policy', value: csp },
          { key: 'X-Content-Type-Options', value: 'nosniff' },
          { key: 'Referrer-Policy', value: 'no-referrer' },
          { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
          // Site isolation against Spectre-style leaks: no shared browsing context with other origins'
          // windows, and our responses are not embeddable by other sites. (COEP is not set: it would
          // block the media origin in development, where it differs from the site's.)
          { key: 'Cross-Origin-Opener-Policy', value: 'same-origin' },
          { key: 'Cross-Origin-Resource-Policy', value: 'same-origin' },
          { key: 'X-Robots-Tag', value: 'noindex, nofollow' },
        ],
      },
      { source: '/fonts/:file*', headers: [{ key: 'Cache-Control', value: 'public, max-age=31536000, immutable' }] },
    ];
  },
};

export default config;
