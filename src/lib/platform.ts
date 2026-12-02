'use client';

import { createContext, useContext } from 'react';
import { API_URL } from '@/lib/api';
import type { Locale } from '@/lib/i18n/types';

export type PlatformContentItem = {
  title: string;
  body: string;
  image_path?: string;
  cta_label?: string;
  cta_url?: string;
};

export type PublicPlatformConfig = {
  platform_name: string;
  clinic_name: string;
  logo_path: string | null;
  favicon_path: string | null;
  colors: { primary: string; accent: string };
  theme: string;
  default_locale: Locale;
  enabled_locales: Locale[];
  contact: { phone: string; email: string; address: string };
  footer: { copyright_text: string; links: unknown[] };
  queue_display: { instructions: string; refresh_seconds: number };
  features: { public_booking: boolean; queue_display: boolean };
  content: Record<string, PlatformContentItem>;
};

export type PlatformContextValue = {
  config: PublicPlatformConfig | null;
  loading: boolean;
};

export const PlatformContext = createContext<PlatformContextValue>({ config: null, loading: true });

export function usePlatform(): PlatformContextValue {
  return useContext(PlatformContext);
}

let cached: { locale: Locale; expiresAt: number; config: PublicPlatformConfig } | null = null;

export async function fetchPlatformConfig(locale: Locale): Promise<PublicPlatformConfig> {
  const now = Date.now();

  if (cached !== null && cached.locale === locale && cached.expiresAt > now) {
    return cached.config;
  }

  const response = await fetch(`${API_URL}/public/platform?locale=${locale}`, { cache: 'no-store' });
  if (!response.ok) {
    throw new Error(`Platform config request failed with ${response.status}`);
  }

  const config = (await response.json()) as PublicPlatformConfig;
  cached = { locale, expiresAt: now + 60_000, config };

  return config;
}
