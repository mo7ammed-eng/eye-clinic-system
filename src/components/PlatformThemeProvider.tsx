'use client';

import { useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import { useI18n } from '@/lib/i18n/LocaleProvider';
import { fetchPlatformConfig, PlatformContext } from '@/lib/platform';
import type { PublicPlatformConfig } from '@/lib/platform';

export function PlatformThemeProvider({ children }: { children: ReactNode }) {
  const { locale } = useI18n();
  const [config, setConfig] = useState<PublicPlatformConfig | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    setLoading(true);

    fetchPlatformConfig(locale)
      .then((loaded) => {
        if (active) {
          setConfig(loaded);
          setLoading(false);
        }
      })
      .catch(() => {
        if (active) {
          setConfig(null);
          setLoading(false);
        }
      });

    return () => {
      active = false;
    };
  }, [locale]);

  useEffect(() => {
    if (config === null) {
      return;
    }

    const root = document.documentElement;
    root.style.setProperty('--primary', config.colors.primary);
    root.style.setProperty('--accent', config.colors.accent);
    root.dataset.theme = config.theme;
    document.title = config.platform_name;

    if (config.favicon_path) {
      let link = document.querySelector<HTMLLinkElement>('link[rel="icon"][data-platform-icon]');
      if (link === null) {
        link = document.createElement('link');
        link.rel = 'icon';
        link.dataset.platformIcon = 'true';
        document.head.appendChild(link);
      }
      link.href = config.favicon_path;
    }
  }, [config]);

  const value = useMemo(() => ({ config, loading }), [config, loading]);

  return <PlatformContext.Provider value={value}>{children}</PlatformContext.Provider>;
}
