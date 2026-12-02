'use client';

import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import { t } from './index';
import type { Direction, Locale, TranslationKey, TranslationVars } from './types';

type I18nContextValue = {
  locale: Locale;
  dir: Direction;
  t: (key: TranslationKey, vars?: TranslationVars) => string;
  setLocale: (locale: Locale) => Promise<void>;
};

const I18nContext = createContext<I18nContextValue | null>(null);

export function LocaleProvider({ initialLocale = 'en', children }: { initialLocale?: Locale; children: ReactNode }) {
  const [locale, setLocaleState] = useState<Locale>(initialLocale);
  const dir: Direction = locale === 'ar' ? 'rtl' : 'ltr';

  useEffect(() => {
    document.documentElement.lang = locale;
    document.documentElement.dir = dir;
  }, [locale, dir]);

  const setLocale = useCallback(async (nextLocale: Locale): Promise<void> => {
    try {
      await fetch('/api/locale', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ locale: nextLocale }),
      });
    } finally {
      setLocaleState(nextLocale);
      window.location.reload();
    }
  }, []);

  const value = useMemo<I18nContextValue>(() => ({
    locale,
    dir,
    t: (key, vars) => t(locale, key, vars),
    setLocale,
  }), [locale, dir, setLocale]);

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n(): I18nContextValue {
  const context = useContext(I18nContext);

  if (context === null) {
    throw new Error('useI18n must be used inside LocaleProvider.');
  }

  return context;
}
