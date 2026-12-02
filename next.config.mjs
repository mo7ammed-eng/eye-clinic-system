/** @type {import('next').NextConfig} */
const securityHeaders = [
  { key: 'X-Frame-Options', value: 'DENY' },
  { key: 'X-Content-Type-Options', value: 'nosniff' },
  { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
  { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=(), payment=()' },
  { key: 'Cross-Origin-Opener-Policy', value: 'same-origin' },
  { key: 'Cross-Origin-Resource-Policy', value: 'same-site' },
  {
    key: 'Content-Security-Policy',
    value: [
      "default-src 'self'",
      "base-uri 'self'",
      "frame-ancestors 'none'",
      "form-action 'self'",
      "img-src 'self' data: blob: https:",
      "font-src 'self' data: https:",
      "style-src 'self' 'unsafe-inline' https:",
      "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
      "connect-src 'self' http://127.0.0.1:8000 http://localhost:8000 https:",
      "object-src 'none'",
    ].join('; ')
  }
];

const ignoredWatchPattern = new RegExp(String.raw`[\\/](?:node_modules|\.next|\.playwright-mcp|test-results|playwright-report|api[\\/]storage[\\/]framework[\\/](?:cache|sessions)|api[\\/]storage[\\/]logs|api[\\/]database|System Volume Information|\$RECYCLE\.BIN)[\\/]`);

const nextConfig = {
  allowedDevOrigins: ['127.0.0.1'],
  webpack(config) {
    config.watchOptions = {
      ...config.watchOptions,
      ignored: ignoredWatchPattern,
    };
    return config;
  },
  async headers() {
    return [{ source: '/(.*)', headers: securityHeaders }];
  },
};
export default nextConfig;