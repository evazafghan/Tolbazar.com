import type { NextConfig } from 'next';

// Staff-only site: no third-party origins at all, never framed, never indexed, never cached.
const csp = [
  "default-src 'self'",
  "img-src 'self' data:",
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
  // The production container is read-only (infra/compose/stack): regenerated pages and fetched data stay in
  // memory (Next's LRU, 50 MB) instead of failing to be written under .next/ on every revalidation.
  experimental: { inlineCss: true, isrFlushToDisk: false },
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
