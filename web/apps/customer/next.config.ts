import type { NextConfig } from 'next';

const api = new URL(process.env.API_URL ?? 'http://127.0.0.1:8000/api/v1');
const media = process.env.MEDIA_ORIGIN ?? api.origin;

// Strict CSP without inline-script hashes: Next injects inline bootstrap scripts, so
// 'unsafe-inline' is limited to scripts here and to nothing else.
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
  // Product photos are already resized to WebP/AVIF renditions by the API (ImageProcessor).
  images: { unoptimized: true },
  // The Tailwind stylesheet is ~6 KB compressed; inlining it saves the render-blocking
  // round trip, which is ~1 s on a 3G link (Lighthouse 3G check: scripts/lighthouse.mjs).
  // The production container is read-only (infra/compose/stack): regenerated pages and fetched data stay in
  // memory (Next's LRU, 50 MB) instead of failing to be written under .next/ on every revalidation.
  experimental: { inlineCss: true, isrFlushToDisk: false },
  // DEV/TEST ONLY: production serves /storage/media from Nginx on the site's origin
  // (infra/compose/edge). Locally, MEDIA_PROXY_TARGET=http://127.0.0.1:8000 reproduces that.
  async rewrites() {
    const target = process.env.MEDIA_PROXY_TARGET;
    return target ? [{ source: '/storage/media/:path*', destination: `${target}/storage/media/:path*` }] : [];
  },
  async headers() {
    return [
      {
        source: '/:path*',
        headers: [
          { key: 'Content-Security-Policy', value: csp },
          { key: 'X-Content-Type-Options', value: 'nosniff' },
          { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
          { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=(self)' },
          // Site isolation against Spectre-style leaks: no shared browsing context with other origins'
          // windows, and our responses are not embeddable by other sites. (COEP is not set: it would
          // block the media origin in development, where it differs from the site's.)
          { key: 'Cross-Origin-Opener-Policy', value: 'same-origin' },
          { key: 'Cross-Origin-Resource-Policy', value: 'same-origin' },
        ],
      },
      {
        source: '/fonts/:file*',
        headers: [{ key: 'Cache-Control', value: 'public, max-age=31536000, immutable' }],
      },
    ];
  },
};

export default config;
