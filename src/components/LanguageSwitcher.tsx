'use client';

import { useI18n } from '@/lib/i18n/LocaleProvider';

export function LanguageSwitcher({ compact = false }: { compact?: boolean }) {
  const { locale, setLocale, t } = useI18n();

  return (
    <div className={compact ? 'lang-switch compact' : 'lang-switch'} aria-label={t('common.language')}>
      <button
        type="button"
        className={locale === 'ar' ? 'lang-button active' : 'lang-button'}
        aria-pressed={locale === 'ar'}
        onClick={() => void setLocale('ar')}
      >
        {t('common.arabic')}
      </button>
      <button
        type="button"
        className={locale === 'en' ? 'lang-button active' : 'lang-button'}
        aria-pressed={locale === 'en'}
        onClick={() => void setLocale('en')}
      >
        {t('common.english')}
      </button>
    </div>
  );
}
